<?php
// includes/functions.php - reusable user-defined functions
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/data.php';

// ---------- Basics ----------
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        // All new DATETIME values are stored as UTC; presentation uses Africa/Freetown.
        $pdo->exec("SET time_zone = '+00:00'");
    }
    return $pdo;
}

/** Escape output to prevent XSS. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Path prefix to the project root ('' for root pages, '../' for pages in /admin). */
function base(): string
{
    return $GLOBALS['base'] ?? '';
}

function redirect(string $url)
{
    header('Location: ' . $url);
    exit;
}

/** The URL of the page being viewed (used to redirect back after a POST). */
function self_url(): string
{
    $uri = strtok($_SERVER['REQUEST_URI'] ?? '', '#');
    return $uri ? $uri : 'index.php';
}

/** Text with line breaks, safely escaped. */
function nl(string $text): string
{
    return nl2br(e($text));
}

// ---------- Flash messages ----------
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

// ---------- CSRF ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

/** True when the page received a valid POST. A POST with a bad token is bounced back. */
function post_guard(): bool
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return false;
    }
    if (!verify_csrf()) {
        set_flash('error', 'Your session expired. Please try again.');
        redirect(self_url());
    }
    return true;
}

// ---------- Users and roles ----------
/** The logged-in user's row, or null. Suspended users are logged out automatically. */
function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (isset($_SESSION['user_id'])) {
            $stmt = db()->prepare(
                'SELECT id, first_name, last_name, email, role, status, verification_status, verification_note, track, bio, location, profile_picture, created_at
                 FROM users WHERE id = :id'
            );
            $stmt->execute([':id' => $_SESSION['user_id']]);
            $row = $stmt->fetch();
            if ($row && $row['status'] === 'active') {
                $user = $row;
            } else {
                unset($_SESSION['user_id']);
            }
        }
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'admin';
}

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('error', 'Please log in to continue.');
        redirect(base() . 'login.php');
    }
}


function redirect_if_logged_in(): void
{
    if (is_logged_in()) {
        redirect(is_admin() ? 'admin/index.php' : 'dashboard.php');
    }
}

function full_name(array $u): string
{
    return $u['first_name'] . ' ' . $u['last_name'];
}

function initials(string $first, string $last): string
{
    return strtoupper(mb_substr($first, 0, 1) . mb_substr($last, 0, 1));
}

/** Profile picture, or an initials circle when there is none. */
function avatar(array $u, string $size = ''): string
{
    $cls = 'avatar' . ($size !== '' ? ' avatar-' . $size : '');
    if (!empty($u['profile_picture'])) {
        return '<img class="' . $cls . '" src="' . e(base() . UPLOAD_URL . $u['profile_picture'])
             . '" alt="Profile picture of ' . e(full_name($u)) . '">';
    }
    return '<span class="' . $cls . '" aria-hidden="true">' . e(initials($u['first_name'], $u['last_name'])) . '</span>';
}

function role_label(string $role): string
{
    return ROLES[$role] ?? ucfirst($role);
}

/** The user's main track plus any extra interests (no duplicates). */
function user_tracks(int $uid): array
{
    $stmt = db()->prepare(
        'SELECT track FROM users WHERE id = :a UNION SELECT interest FROM user_interests WHERE user_id = :b'
    );
    $stmt->execute([':a' => $uid, ':b' => $uid]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function user_interests(int $uid): array
{
    $stmt = db()->prepare('SELECT interest FROM user_interests WHERE user_id = :id ORDER BY interest');
    $stmt->execute([':id' => $uid]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function set_user_interests(int $uid, array $interests): void
{
    db()->prepare('DELETE FROM user_interests WHERE user_id = :id')->execute([':id' => $uid]);
    $ins = db()->prepare('INSERT IGNORE INTO user_interests (user_id, interest) VALUES (:id, :i)');
    foreach ($interests as $i) {
        $ins->execute([':id' => $uid, ':i' => $i]);
    }
}

function clean_interests($raw): array
{
    return array_values(array_intersect(TRACKS, is_array($raw) ? $raw : []));
}

// ---------- Validation ----------
function validate_signup(array $in): array
{
    $errors = [];
    if (trim($in['first_name']) === '' || mb_strlen($in['first_name']) > 50) {
        $errors['first_name'] = 'First name is required (max 50 characters).';
    }
    if (trim($in['last_name']) === '' || mb_strlen($in['last_name']) > 50) {
        $errors['last_name'] = 'Last name is required (max 50 characters).';
    }
    if (!filter_var($in['email'], FILTER_VALIDATE_EMAIL) || strlen($in['email']) > 120) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if (!in_array($in['track'], TRACKS, true)) {
        $errors['track'] = 'Please choose a track.';
    }
    $pwError = password_error($in['password']);
    if ($pwError !== '') {
        $errors['password'] = $pwError;
    }
    if ($in['password'] !== $in['confirm']) {
        $errors['confirm'] = 'Passwords do not match.';
    }
    return $errors;
}

function password_error(string $pw): string
{
    if (strlen($pw) < 8 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/[0-9]/', $pw)) {
        return 'Password must be 8+ characters with letters and numbers.';
    }
    return '';
}

function email_exists(string $email, int $exceptId = 0): bool
{
    $stmt = db()->prepare('SELECT 1 FROM users WHERE email = :email AND id <> :id LIMIT 1');
    $stmt->execute([':email' => $email, ':id' => $exceptId]);
    return (bool) $stmt->fetchColumn();
}

// ---------- Profile pictures ----------
/** Validate and store an uploaded picture. Returns [filename|null, error|null]. */
function save_avatar(array $file, int $uid): array
{
    $code = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($code === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if ($code !== UPLOAD_ERR_OK) {
        return [null, 'The upload failed. Please try again with a smaller image.'];
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        return [null, 'The image must be 2 MB or smaller.'];
    }
    $info = @getimagesize($file['tmp_name']);
    $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if ($info === false || !isset($allowed[$info[2]])) {
        return [null, 'Please upload a JPG, PNG or WEBP image.'];
    }
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }
    $name = 'u' . $uid . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        return [null, 'The image could not be saved on the server.'];
    }
    return [$name, null];
}

function delete_avatar(?string $name): void
{
    if ($name && preg_match('/^[A-Za-z0-9_.]+$/', $name) && is_file(UPLOAD_DIR . $name)) {
        @unlink(UPLOAD_DIR . $name);
    }
}

// ---------- Dates ----------
function time_greeting(): string
{
    $hour = (int) date('G');
    if ($hour < 12) {
        return 'Good morning';
    } elseif ($hour < 18) {
        return 'Good afternoon';
    }
    return 'Good evening';
}

function short_date(string $ymd): string
{
    return date('D j M Y', strtotime($ymd));
}

function fmt_time(string $hms): string
{
    return date('H:i', strtotime($hms));
}

function fmt_datetime(?string $dt): string
{
    return $dt ? local_datetime($dt) : 'Never';
}

function time_ago(string $dt): string
{
    try {
        $created = new DateTimeImmutable($dt, new DateTimeZone('UTC'));
        $diff = max(0, time() - $created->getTimestamp());
    } catch (Throwable $e) {
        return e($dt);
    }
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return (int) floor($diff / 60) . ' min ago';
    if ($diff < 86400) return (int) floor($diff / 3600) . ' h ago';
    if ($diff < 86400 * 30) return (int) floor($diff / 86400) . ' d ago';
    return $created->setTimezone(new DateTimeZone('Africa/Freetown'))->format('d M Y');
}

// ---------- Events ----------
/** Events with registered-count and the viewer's own registration status. */
function fetch_events(array $f, int $uid, int $limit = 100): array
{
    $where = ['1=1'];
    $params = [':uid' => $uid];
    $view = $f['view'] ?? 'upcoming';

    $where[] = "e.moderation_status = 'approved'";
    if ($view === 'upcoming') {
        $where[] = 'e.event_date >= CURDATE()';
    } elseif ($view === 'past') {
        $where[] = 'e.event_date < CURDATE()';
    } elseif ($view === 'mine') {
        $where[] = 'my.status IS NOT NULL';
    }
    if (!empty($f['id'])) {
        $where[] = 'e.id = :eid';
        $params[':eid'] = (int) $f['id'];
    }
    if (!empty($f['type']) && isset(EVENT_TYPES[$f['type']])) {
        $where[] = 'e.event_type = :type';
        $params[':type'] = $f['type'];
    }
    if (!empty($f['track']) && in_array($f['track'], TRACK_CHOICES, true)) {
        $where[] = 'e.track = :track';
        $params[':track'] = $f['track'];
    }
    if (!empty($f['tracks']) && is_array($f['tracks'])) {   // personalised: any of these tracks (or General)
        $marks = [];
        foreach (array_values($f['tracks']) as $i => $t) {
            $marks[] = ':t' . $i;
            $params[':t' . $i] = $t;
        }
        $where[] = "(e.track IN (" . implode(',', $marks) . ") OR e.track = 'General')";
    }
    if (!empty($f['q'])) {
        $where[] = '(e.title LIKE :q1 OR e.description LIKE :q2)';
        $params[':q1'] = '%' . $f['q'] . '%';
        $params[':q2'] = '%' . $f['q'] . '%';
    }
    if (!empty($f['not_registered'])) {
        $where[] = "(my.status IS NULL OR my.status = 'cancelled')";
    }

    $order = ($view === 'past' || $view === 'mine') ? 'DESC' : 'ASC';
    $sql = "SELECT e.*,
                   (SELECT COUNT(*) FROM event_registrations c WHERE c.event_id = e.id AND c.status <> 'cancelled') AS registered,
                   my.status AS my_status
            FROM events e
            LEFT JOIN event_registrations my ON my.event_id = e.id AND my.user_id = :uid
            WHERE " . implode(' AND ', $where) . "
            ORDER BY e.event_date $order, e.start_time
            LIMIT " . (int) $limit;
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Handle register / cancel buttons posted from any events page. */
function process_event_post(): void
{
    if (!post_guard()) {
        return;
    }
    if (function_exists('require_verified_account')) require_verified_account();
    $uid = (int) current_user()['id'];
    $eid = (int) ($_POST['event_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    $stmt = db()->prepare(
        "SELECT e.*, (SELECT COUNT(*) FROM event_registrations c WHERE c.event_id = e.id AND c.status <> 'cancelled') AS registered
         FROM events e WHERE e.id = :id AND e.moderation_status = 'approved'"
    );
    $stmt->execute([':id' => $eid]);
    $ev = $stmt->fetch();

    if (!$ev) {
        set_flash('error', 'That event could not be found.');
    } elseif ($action === 'register') {
        $chk = db()->prepare('SELECT status FROM event_registrations WHERE event_id = :e AND user_id = :u');
        $chk->execute([':e' => $eid, ':u' => $uid]);
        $existing = $chk->fetchColumn();

        if ($ev['event_date'] < date('Y-m-d')) {
            set_flash('error', 'This event has already taken place.');
        } elseif ($existing && $existing !== 'cancelled') {
            set_flash('info', 'You are already registered for this event.');
        } elseif ((int) $ev['capacity'] > 0 && (int) $ev['registered'] >= (int) $ev['capacity']) {
            set_flash('error', 'Sorry, this event is full.');
        } else {
            db()->prepare(
                "INSERT INTO event_registrations (event_id, user_id, status) VALUES (:e, :u, 'registered')
                 ON DUPLICATE KEY UPDATE status = 'registered', registered_at = NOW()"
            )->execute([':e' => $eid, ':u' => $uid]);
            set_flash('success', 'You are registered for "' . $ev['title'] . '".');
        }
    } elseif ($action === 'cancel') {
        db()->prepare(
            "UPDATE event_registrations SET status = 'cancelled' WHERE event_id = :e AND user_id = :u AND status = 'registered'"
        )->execute([':e' => $eid, ':u' => $uid]);
        set_flash('success', 'Your registration was cancelled.');
    }
    redirect(self_url());
}

// ---------- Resources and training progress ----------
/** Mark / unmark a resource as completed (posted from resource pages). */
function process_resource_post(): void
{
    if (!post_guard()) {
        return;
    }
    if (function_exists('require_verified_account')) require_verified_account();
    $uid = (int) current_user()['id'];
    $rid = (int) ($_POST['resource_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    $chk = db()->prepare("SELECT 1 FROM resources WHERE id = :id AND moderation_status = 'approved'");
    $chk->execute([':id' => $rid]);
    if ($chk->fetchColumn()) {
        if ($action === 'complete') {
            db()->prepare('INSERT IGNORE INTO resource_progress (user_id, resource_id) VALUES (:u, :r)')
                ->execute([':u' => $uid, ':r' => $rid]);
            set_flash('success', 'Nice work! Marked as completed.');
        } elseif ($action === 'uncomplete') {
            db()->prepare('DELETE FROM resource_progress WHERE user_id = :u AND resource_id = :r')
                ->execute([':u' => $uid, ':r' => $rid]);
            set_flash('info', 'Marked as not completed.');
        }
    }
    redirect(self_url());
}

/** Per-track completion numbers for the progress bars. */
function track_progress(int $uid, array $tracks): array
{
    $stmt = db()->prepare(
        'SELECT COUNT(*) AS total, SUM(rp.user_id IS NOT NULL) AS done
         FROM resources r
         LEFT JOIN resource_progress rp ON rp.resource_id = r.id AND rp.user_id = :u
         WHERE r.track = :t AND r.moderation_status = \'approved\''
    );
    $out = [];
    foreach ($tracks as $t) {
        $stmt->execute([':u' => $uid, ':t' => $t]);
        $row = $stmt->fetch();
        $total = (int) $row['total'];
        $done = (int) $row['done'];
        $out[] = ['track' => $t, 'total' => $total, 'done' => $done,
                  'pct' => $total > 0 ? (int) round($done / $total * 100) : 0];
    }
    return $out;
}

function overall_progress(array $progress): int
{
    $total = 0;
    $done = 0;
    foreach ($progress as $p) {
        $total += $p['total'];
        $done += $p['done'];
    }
    return $total > 0 ? (int) round($done / $total * 100) : 0;
}

/** Public stats shown on the Home page. */
function site_stats(): array
{
    $one = fn(string $sql) => (int) db()->query($sql)->fetchColumn();
    return [
        [$one("SELECT COUNT(*) FROM users WHERE status = 'active'"), 'Members'],
        [$one("SELECT COUNT(*) FROM users WHERE role = 'mentor'"), 'Mentors'],
        [$one("SELECT COUNT(*) FROM events WHERE moderation_status='approved'"), 'Events and workshops'],
        [$one("SELECT COUNT(*) FROM resources WHERE moderation_status='approved'"), 'Learning resources'],
    ];
}

require_once __DIR__ . '/partials.php';
require_once __DIR__ . '/platform.php';
