<?php
/** Add-on platform services. Kept separate so the original portal helpers remain easy to maintain. */

function platform_schema_ready(): bool
{
    static $ready = null;
    if ($ready === null) {
        try {
            $ready = (bool) db()->query("SHOW TABLES LIKE 'permissions'")->fetchColumn();
        } catch (Throwable $e) {
            $ready = false;
        }
    }
    return $ready;
}

function is_platform_owner(?int $userId = null): bool
{
    $uid = $userId ?? (int) (current_user()['id'] ?? 0);
    if ($uid < 1 || !platform_schema_ready()) {
        return false;
    }
    try {
        $stmt = db()->prepare('SELECT is_platform_owner FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $uid]);
        return (bool) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function has_permission(string $permission, ?int $userId = null): bool
{
    $actor = current_user();
    $uid = $userId ?? (int) ($actor['id'] ?? 0);
    if ($uid < 1) return false;
    if (is_platform_owner($uid)) return true;

    // Explicit user IDs are used for admin notification routing; verify the target is
    // an active administrator before reading their delegated permissions.
    if ($userId !== null) {
        $target = db()->prepare("SELECT role, status FROM users WHERE id = :id LIMIT 1");
        $target->execute([':id' => $uid]);
        $targetRow = $target->fetch();
        if (!$targetRow || $targetRow['role'] !== 'admin' || $targetRow['status'] !== 'active') return false;
    } elseif (!$actor || $actor['role'] !== 'admin') {
        return false;
    }

    if (!platform_schema_ready()) {
        // Before migration, preserve access for the original admin role only.
        return $userId !== null || ($actor && $actor['role'] === 'admin');
    }
    try {
        $override = db()->prepare('SELECT allowed FROM user_permission_overrides WHERE user_id = :u AND permission_key = :p LIMIT 1');
        $override->execute([':u' => $uid, ':p' => $permission]);
        $value = $override->fetchColumn();
        if ($value !== false) return (bool) $value;
        $stmt = db()->prepare(
            'SELECT 1 FROM user_admin_roles ur
             JOIN admin_role_permissions arp ON arp.role_id = ur.role_id
             WHERE ur.user_id = :u AND arp.permission_key = :p LIMIT 1'
        );
        $stmt->execute([':u' => $uid, ':p' => $permission]);
        return (bool) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function require_permission(string $permission): void
{
    require_login();
    if (!is_admin() || !has_permission($permission)) {
        set_flash('error', 'Your administrator account does not have permission to access that section.');
        redirect(base() . 'dashboard.php');
    }
}

function require_admin(): void
{
    require_permission('admin.access');
}

/** Member and mentor actions stay read-only until the eligibility declaration is approved. */
function require_verified_account(): void
{
    require_login();
    $user = current_user();
    if ($user && $user['role'] !== 'admin' && platform_schema_ready() && ($user['verification_status'] ?? 'pending') !== 'approved') {
        set_flash('error', 'Your eligibility declaration must be approved before you can use this action. You can still view your dashboard and verification status.');
        redirect(base() . 'dashboard.php');
    }
}

function owner_only(): void
{
    require_login();
    if (!is_platform_owner()) {
        set_flash('error', 'Only the Main Administrator can perform this action.');
        redirect(base() . 'dashboard.php');
    }
}

function audit_log(string $action, string $targetType, ?int $targetId = null, $before = null, $after = null): void
{
    if (!platform_schema_ready()) {
        return;
    }
    try {
        $uid = (int) (current_user()['id'] ?? 0);
        $stmt = db()->prepare(
            'INSERT INTO audit_logs (actor_id, action_key, target_type, target_id, before_data, after_data, ip_address)
             VALUES (:actor, :action, :type, :target, :before_data, :after_data, :ip)'
        );
        $stmt->execute([
            ':actor' => $uid ?: null,
            ':action' => $action,
            ':type' => $targetType,
            ':target' => $targetId,
            ':before_data' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ':after_data' => $after === null ? null : json_encode($after, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Throwable $e) {
        error_log('Django Girls audit log error: ' . $e->getMessage());
    }
}

function notify_user(int $recipientId, string $type, string $title, string $body, ?string $url = null, ?int $actorId = null): void
{
    if ($recipientId < 1 || !platform_schema_ready()) {
        return;
    }
    $stmt = db()->prepare(
        'INSERT INTO notifications (recipient_id, actor_id, notification_type, title, body, target_url)
         VALUES (:recipient, :actor, :type, :title, :body, :url)'
    );
    $stmt->execute([
        ':recipient' => $recipientId,
        ':actor' => $actorId,
        ':type' => $type,
        ':title' => mb_substr($title, 0, 160),
        ':body' => mb_substr($body, 0, 500),
        ':url' => $url,
    ]);
}

function notification_unread_count(int $userId): int
{
    if (!platform_schema_ready()) return 0;
    $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE recipient_id = :u AND is_read = 0');
    $stmt->execute([':u' => $userId]);
    return (int) $stmt->fetchColumn();
}

function message_unread_count(int $userId): int
{
    if (!platform_schema_ready()) return 0;
    $stmt = db()->prepare(
        'SELECT COUNT(*) FROM messages m
         JOIN conversation_participants cp ON cp.conversation_id = m.conversation_id AND cp.user_id = :participant_user
         WHERE m.sender_id <> :sender_user AND (cp.last_read_at IS NULL OR m.created_at > cp.last_read_at)'
    );
    $stmt->execute([':participant_user' => $userId, ':sender_user' => $userId]);
    return (int) $stmt->fetchColumn();
}

function can_start_conversation(int $fromId, int $toId): bool
{
    if ($fromId < 1 || $toId < 1 || $fromId === $toId) return false;
    $stmt = db()->prepare("SELECT id, role, status, verification_status FROM users WHERE id IN (:a, :b)");
    $stmt->execute([':a' => $fromId, ':b' => $toId]);
    $users = [];
    foreach ($stmt->fetchAll() as $row) $users[(int) $row['id']] = $row;
    if (count($users) !== 2 || $users[$fromId]['status'] !== 'active' || $users[$toId]['status'] !== 'active') return false;
    if ($users[$fromId]['role'] !== 'admin' && $users[$fromId]['verification_status'] !== 'approved') return false;
    if ($users[$fromId]['role'] === 'admin') return true;
    if ($users[$toId]['role'] !== 'admin' && $users[$toId]['verification_status'] !== 'approved') return false;
    if ($users[$fromId]['role'] === 'member' && $users[$toId]['role'] === 'member') return true;
    if ($users[$fromId]['role'] === 'mentor' && $users[$toId]['role'] === 'mentor') return true;
    if (in_array($users[$fromId]['role'], ['member', 'mentor'], true)
        && in_array($users[$toId]['role'], ['member', 'mentor'], true)) {
        return true;
    }
    return false;
}

function get_or_create_conversation(int $firstId, int $secondId): int
{
    $low = min($firstId, $secondId);
    $high = max($firstId, $secondId);
    $pairKey = hash('sha256', $low . ':' . $high);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT id FROM conversations WHERE pair_key = :k FOR UPDATE');
        $stmt->execute([':k' => $pairKey]);
        $id = (int) ($stmt->fetchColumn() ?: 0);
        if (!$id) {
            $pdo->prepare('INSERT INTO conversations (pair_key, last_message_at) VALUES (:k, UTC_TIMESTAMP())')->execute([':k' => $pairKey]);
            $id = (int) $pdo->lastInsertId();
            $ins = $pdo->prepare('INSERT INTO conversation_participants (conversation_id, user_id) VALUES (:c, :u)');
            $ins->execute([':c' => $id, ':u' => $low]);
            $ins->execute([':c' => $id, ':u' => $high]);
        }
        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        // Recover from a concurrent first-contact request that won the unique pair key.
        $stmt = $pdo->prepare('SELECT id FROM conversations WHERE pair_key = :k');
        $stmt->execute([':k' => $pairKey]);
        $id = (int) $stmt->fetchColumn();
        if ($id) return $id;
        throw $e;
    }
}

function user_is_conversation_participant(int $conversationId, int $userId): bool
{
    $stmt = db()->prepare('SELECT 1 FROM conversation_participants WHERE conversation_id = :c AND user_id = :u LIMIT 1');
    $stmt->execute([':c' => $conversationId, ':u' => $userId]);
    return (bool) $stmt->fetchColumn();
}

function is_course_enrolled(int $userId, int $courseId): bool
{
    $stmt = db()->prepare("SELECT 1 FROM course_enrolments WHERE user_id = :u AND course_id = :c AND status IN ('paid','completed') LIMIT 1");
    $stmt->execute([':u' => $userId, ':c' => $courseId]);
    return (bool) $stmt->fetchColumn();
}

function can_access_course(int $userId, array $course): bool
{
    $statuses = $course['access_type'] === 'free' ? "('enrolled','paid','completed')" : "('paid','completed')";
    $stmt = db()->prepare("SELECT 1 FROM course_enrolments WHERE user_id = :u AND course_id = :c AND status IN {$statuses} LIMIT 1");
    $stmt->execute([':u' => $userId, ':c' => (int) $course['id']]);
    return (bool) $stmt->fetchColumn();
}

function issue_course_certificate(int $userId, int $courseId): ?string
{
    $pdo = db();
    $course = $pdo->prepare("SELECT c.* FROM courses c WHERE c.id = :id AND c.status = 'published' AND c.certificate_enabled = 1");
    $course->execute([':id' => $courseId]);
    $c = $course->fetch();
    if (!$c) return null;
    $enrol = $pdo->prepare("SELECT id FROM course_enrolments WHERE user_id = :u AND course_id = :c AND status IN ('enrolled','paid','completed')");
    $enrol->execute([':u' => $userId, ':c' => $courseId]);
    if (!$enrol->fetchColumn()) return null;
    $total = $pdo->prepare('SELECT COUNT(*) FROM course_lessons l JOIN course_modules m ON m.id = l.module_id WHERE m.course_id = :c');
    $total->execute([':c' => $courseId]);
    $lessonCount = (int) $total->fetchColumn();
    $done = $pdo->prepare('SELECT COUNT(*) FROM course_lesson_progress p JOIN course_lessons l ON l.id = p.lesson_id JOIN course_modules m ON m.id = l.module_id WHERE p.user_id = :u AND m.course_id = :c');
    $done->execute([':u' => $userId, ':c' => $courseId]);
    $doneCount = (int) $done->fetchColumn();
    if ($lessonCount === 0 || $doneCount < $lessonCount) return null;
    $assessment = $pdo->prepare('SELECT id FROM course_assessments WHERE course_id = :c AND is_final = 1');
    $assessment->execute([':c' => $courseId]);
    $assessmentIds = $assessment->fetchAll(PDO::FETCH_COLUMN);
    foreach ($assessmentIds as $assessmentId) {
        $pass = $pdo->prepare('SELECT 1 FROM assessment_attempts WHERE user_id = :u AND assessment_id = :a AND passed = 1 ORDER BY submitted_at DESC LIMIT 1');
        $pass->execute([':u' => $userId, ':a' => $assessmentId]);
        if (!$pass->fetchColumn()) return null;
    }
    $existing = $pdo->prepare('SELECT certificate_code FROM certificates WHERE user_id = :u AND course_id = :c');
    $existing->execute([':u' => $userId, ':c' => $courseId]);
    $code = $existing->fetchColumn();
    if ($code) return (string) $code;
    $code = 'DGF-' . strtoupper(bin2hex(random_bytes(6)));
    $pdo->prepare('INSERT INTO certificates (certificate_code, user_id, course_id) VALUES (:code, :u, :c)')
        ->execute([':code' => $code, ':u' => $userId, ':c' => $courseId]);
    $pdo->prepare("UPDATE course_enrolments SET status = 'completed', completed_at = UTC_TIMESTAMP() WHERE user_id = :u AND course_id = :c")
        ->execute([':u' => $userId, ':c' => $courseId]);
    notify_user($userId, 'certificate', 'Your course certificate is ready', 'You completed ' . $c['title'] . '. Your certificate can now be viewed and printed.', 'certificate.php?code=' . urlencode($code));
    return $code;
}

function local_datetime(?string $utc): string
{
    if (!$utc) return 'Not available';
    try {
        $date = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
        return $date->setTimezone(new DateTimeZone('Africa/Freetown'))->format('d M Y, H:i');
    } catch (Throwable $e) {
        return e($utc);
    }
}
