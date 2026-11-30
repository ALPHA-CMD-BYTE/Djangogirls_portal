<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
require_verified_account();
$me = current_user();
if ($me['role'] !== 'mentor') { set_flash('error', 'This workspace is available to mentors.'); redirect('dashboard.php'); }
if (!platform_schema_ready()) { set_flash('error', 'Please apply the platform upgrade database migration first.'); redirect('dashboard.php'); }
$uid = (int) $me['id'];
$error = '';

if (post_guard()) {
    $action = $_POST['action'] ?? '';
    if ($action === 'submit_resource') {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $body = trim($_POST['body'] ?? '');
        $url = trim($_POST['url'] ?? '');
        $category = $_POST['category'] ?? 'tutorial';
        $track = $_POST['track'] ?? 'General';
        $filePath = null;
        if (mb_strlen($title) < 4 || mb_strlen($title) > 150 || mb_strlen($description) < 8 || mb_strlen($description) > 255) {
            $error = 'Add a title (4–150 characters) and a clear description (8–255 characters).';
        } elseif (!isset(RESOURCE_CATEGORIES[$category]) || !in_array($track, TRACK_CHOICES, true)) {
            $error = 'Choose a valid resource category and learning track.';
        } elseif ($url !== '' && !filter_var($url, FILTER_VALIDATE_URL)) {
            $error = 'The resource link must be a valid URL.';
        } else {
            if (!empty($_FILES['resource_file']['name'])) {
                $file = $_FILES['resource_file'];
                $allowed = [
                    'application/pdf' => 'pdf',
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp',
                ];
                if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || (int) $file['size'] > 10 * 1024 * 1024) {
                    $error = 'The file upload failed or is larger than 10 MB.';
                } else {
                    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
                    if (!isset($allowed[$mime])) {
                        $error = 'For security, only PDF, JPG, PNG and WEBP files are accepted.';
                    } else {
                        $dir = __DIR__ . '/assets/uploads/learning/';
                        if (!is_dir($dir)) mkdir($dir, 0755, true);
                        $filePath = 'lr_' . bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
                        if (!move_uploaded_file($file['tmp_name'], $dir . $filePath)) {
                            $filePath = null;
                            $error = 'The file could not be saved. Please try again.';
                        }
                    }
                }
            }
            if ($error === '') {
                db()->prepare(
                    "INSERT INTO resources (title, description, body, url, category, track, created_by, moderation_status, file_path)
                     VALUES (:title, :description, :body, :url, :category, :track, :uid, 'pending', :file)"
                )->execute([
                    ':title' => $title, ':description' => $description, ':body' => $body ?: null,
                    ':url' => $url ?: null, ':category' => $category, ':track' => $track, ':uid' => $uid, ':file' => $filePath,
                ]);
                $resourceId = (int) db()->lastInsertId();
                audit_log('mentor.resource_submitted', 'resource', $resourceId, null, ['title' => $title]);
                $admins = db()->query("SELECT id FROM users WHERE role='admin' AND status='active'")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($admins as $adminId) if ((int) $adminId !== $uid && has_permission('content.review', (int) $adminId)) {
                    notify_user((int) $adminId, 'content_review', 'Resource awaiting approval', full_name($me) . ' submitted "' . $title . '".', 'admin/reviews.php', $uid);
                }
                set_flash('success', 'Your learning resource has been submitted and is awaiting administrator approval.');
                redirect('mentor_content.php');
            }
        }
    } elseif ($action === 'submit_event') {
        $title = trim($_POST['event_title'] ?? '');
        $description = trim($_POST['event_description'] ?? '');
        $type = $_POST['event_type'] ?? 'workshop';
        $track = $_POST['event_track'] ?? 'General';
        $date = $_POST['event_date'] ?? '';
        $time = $_POST['start_time'] ?? '';
        $venue = trim($_POST['venue'] ?? '');
        $capacity = max(0, (int) ($_POST['capacity'] ?? 0));
        if (mb_strlen($title) < 4 || mb_strlen($title) > 120 || mb_strlen($description) < 10 || !isset(EVENT_TYPES[$type]) || !in_array($track, TRACK_CHOICES, true) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}$/', $time) || $venue === '') {
            $error = 'Complete the event title, description, event type, learning track, date, time and venue.';
        } elseif ($date < date('Y-m-d')) {
            $error = 'Choose a future event date.';
        } else {
            db()->prepare(
                "INSERT INTO events (title, description, event_type, track, event_date, start_time, venue, capacity, created_by, moderation_status)
                 VALUES (:t, :d, :type, :track, :date, :time, :venue, :capacity, :uid, 'pending')"
            )->execute([':t' => $title, ':d' => $description, ':type' => $type, ':track' => $track, ':date' => $date, ':time' => $time . ':00', ':venue' => $venue, ':capacity' => $capacity, ':uid' => $uid]);
            $eventId = (int) db()->lastInsertId();
            audit_log('mentor.event_submitted', 'event', $eventId, null, ['title' => $title]);
            $admins = db()->query("SELECT id FROM users WHERE role='admin' AND status='active'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($admins as $adminId) if ((int) $adminId !== $uid && has_permission('content.review', (int) $adminId)) {
                notify_user((int) $adminId, 'content_review', 'Event awaiting approval', full_name($me) . ' submitted "' . $title . '".', 'admin/reviews.php', $uid);
            }
            set_flash('success', 'Your event has been submitted for approval.');
            redirect('mentor_content.php');
        }
    } elseif ($action === 'submit_announcement') {
        $title = trim($_POST['announcement_title'] ?? '');
        $body = trim($_POST['announcement_body'] ?? '');
        if (mb_strlen($title) < 4 || mb_strlen($title) > 150 || mb_strlen($body) < 10 || mb_strlen($body) > 8000) {
            $error = 'Announcements need a title (4–150 characters) and a message (10–8,000 characters).';
        } else {
            db()->prepare("INSERT INTO announcements (title, body, created_by, moderation_status) VALUES (:t, :b, :u, 'pending')")
                ->execute([':t' => $title, ':b' => $body, ':u' => $uid]);
            $announcementId = (int) db()->lastInsertId();
            audit_log('mentor.announcement_submitted', 'announcement', $announcementId, null, ['title' => $title]);
            $admins = db()->query("SELECT id FROM users WHERE role='admin' AND status='active'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($admins as $adminId) if ((int) $adminId !== $uid && has_permission('content.review', (int) $adminId)) {
                notify_user((int) $adminId, 'content_review', 'Announcement awaiting approval', full_name($me) . ' submitted "' . $title . '".', 'admin/reviews.php', $uid);
            }
            set_flash('success', 'Your announcement has been submitted for approval.');
            redirect('mentor_content.php');
        }
    }
}

$resources = db()->prepare('SELECT id, title, moderation_status, moderation_note, created_at FROM resources WHERE created_by = :u ORDER BY created_at DESC LIMIT 30');
$resources->execute([':u' => $uid]);
$events = db()->prepare('SELECT id, title, moderation_status, moderation_note, event_date, created_at FROM events WHERE created_by = :u ORDER BY created_at DESC LIMIT 30');
$events->execute([':u' => $uid]);
$announcements = db()->prepare('SELECT id, title, moderation_status, moderation_note, created_at FROM announcements WHERE created_by = :u ORDER BY created_at DESC LIMIT 30');
$announcements->execute([':u' => $uid]);

$pageTitle = 'Mentor workspace';
$activePage = 'mentor_content';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div><h1>Mentor workspace</h1><p class="muted">Share useful resources, propose events and publish community announcements. All submissions are reviewed before members can see them.</p></div><span class="badge badge-warn">Approval required</span></div>
<?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<div class="grid grid-3">
  <section class="card"><h2>Submit a learning resource</h2><form method="post" enctype="multipart/form-data" class="stack">
    <?= csrf_field() ?><input type="hidden" name="action" value="submit_resource">
    <div class="field"><label for="title">Resource title</label><input id="title" name="title" maxlength="150" required></div>
    <div class="field"><label for="description">Short description</label><input id="description" name="description" maxlength="255" required></div>
    <div class="field"><label for="category">Type</label><select id="category" name="category"><?php foreach (RESOURCE_CATEGORIES as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="track">Learning track</label><select id="track" name="track"><?php foreach (TRACK_CHOICES as $t): ?><option value="<?= e($t) ?>"><?= e($t) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="body">Learning notes (optional)</label><textarea id="body" name="body" maxlength="20000"></textarea></div>
    <div class="field"><label for="url">External link (optional)</label><input id="url" name="url" type="url" placeholder="https://"></div>
    <div class="field"><label for="resource_file">Attach PDF or image (max 10 MB)</label><input id="resource_file" name="resource_file" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp"></div>
    <button class="btn" type="submit">Submit for approval</button>
  </form></section>
  <section class="card"><h2>Propose an event</h2><form method="post" class="stack">
    <?= csrf_field() ?><input type="hidden" name="action" value="submit_event">
    <div class="field"><label for="event_title">Event title</label><input id="event_title" name="event_title" maxlength="120" required></div>
    <div class="field"><label for="event_description">Description</label><textarea id="event_description" name="event_description" required></textarea></div>
    <div class="field"><label for="event_type">Event type</label><select name="event_type" id="event_type"><?php foreach (EVENT_TYPES as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="event_track">Track</label><select name="event_track" id="event_track"><?php foreach (TRACK_CHOICES as $t): ?><option value="<?= e($t) ?>"><?= e($t) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="event_date">Date</label><input type="date" name="event_date" id="event_date" min="<?= e(date('Y-m-d')) ?>" required></div>
    <div class="field"><label for="start_time">Start time</label><input type="time" name="start_time" id="start_time" required></div>
    <div class="field"><label for="venue">Venue / meeting link</label><input name="venue" id="venue" maxlength="120" required></div>
    <div class="field"><label for="capacity">Capacity (0 = no limit)</label><input type="number" min="0" name="capacity" id="capacity" value="0"></div>
    <button class="btn" type="submit">Submit event</button>
  </form></section>
  <section class="card"><h2>Share an announcement</h2><form method="post" class="stack">
    <?= csrf_field() ?><input type="hidden" name="action" value="submit_announcement">
    <div class="field"><label for="announcement_title">Announcement title</label><input id="announcement_title" name="announcement_title" maxlength="150" required></div>
    <div class="field"><label for="announcement_body">Announcement</label><textarea id="announcement_body" name="announcement_body" maxlength="8000" required></textarea></div>
    <button class="btn" type="submit">Submit announcement</button>
  </form></section>
</div>
<section class="card"><h2>My submissions</h2>
  <h3 class="sub">Learning resources</h3><div class="table-wrap"><table class="table"><thead><tr><th>Title</th><th>Status</th><th>Submitted</th><th>Review note</th></tr></thead><tbody><?php foreach ($resources as $r): ?><tr><td><?= e($r['title']) ?></td><td><span class="badge <?= $r['moderation_status']==='approved'?'badge-ok':($r['moderation_status']==='rejected'?'badge-bad':'badge-warn') ?>"><?= e(ucfirst($r['moderation_status'])) ?></span></td><td><?= e(local_datetime($r['created_at'])) ?></td><td><?= e($r['moderation_note'] ?: '—') ?></td></tr><?php endforeach; if (!$resources->rowCount()): ?><tr><td colspan="4">No resources submitted yet.</td></tr><?php endif; ?></tbody></table></div>
  <h3 class="sub">Events</h3><div class="table-wrap"><table class="table"><thead><tr><th>Title</th><th>Date</th><th>Status</th><th>Review note</th></tr></thead><tbody><?php foreach ($events as $ev): ?><tr><td><?= e($ev['title']) ?></td><td><?= e(short_date($ev['event_date'])) ?></td><td><span class="badge <?= $ev['moderation_status']==='approved'?'badge-ok':($ev['moderation_status']==='rejected'?'badge-bad':'badge-warn') ?>"><?= e(ucfirst($ev['moderation_status'])) ?></span></td><td><?= e($ev['moderation_note'] ?: '—') ?></td></tr><?php endforeach; if (!$events->rowCount()): ?><tr><td colspan="4">No events submitted yet.</td></tr><?php endif; ?></tbody></table></div>
  <h3 class="sub">Announcements</h3><div class="table-wrap"><table class="table"><thead><tr><th>Title</th><th>Status</th><th>Submitted</th><th>Review note</th></tr></thead><tbody><?php foreach ($announcements as $a): ?><tr><td><?= e($a['title']) ?></td><td><span class="badge <?= $a['moderation_status']==='approved'?'badge-ok':($a['moderation_status']==='rejected'?'badge-bad':'badge-warn') ?>"><?= e(ucfirst($a['moderation_status'])) ?></span></td><td><?= e(local_datetime($a['created_at'])) ?></td><td><?= e($a['moderation_note'] ?: '—') ?></td></tr><?php endforeach; if (!$announcements->rowCount()): ?><tr><td colspan="4">No announcements submitted yet.</td></tr><?php endif; ?></tbody></table></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
