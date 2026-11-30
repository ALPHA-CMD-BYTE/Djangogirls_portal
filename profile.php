<?php
require_once __DIR__ . '/includes/functions.php';
require_login();

$user = current_user();
$uid  = (int) $user['id'];
$errors = [];

if (post_guard()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'details') {
        $first = trim($_POST['first_name'] ?? '');
        $last  = trim($_POST['last_name'] ?? '');
        $track = $_POST['track'] ?? '';
        $bio   = trim($_POST['bio'] ?? '');
        $loc   = trim($_POST['location'] ?? '');
        $interests = clean_interests($_POST['interests'] ?? []);

        if ($first === '' || mb_strlen($first) > 50) { $errors['first_name'] = 'First name is required (max 50 characters).'; }
        if ($last === ''  || mb_strlen($last) > 50)  { $errors['last_name']  = 'Last name is required (max 50 characters).'; }
        if (!in_array($track, TRACKS, true))         { $errors['track']      = 'Please choose a track.'; }
        if (mb_strlen($bio) > 500)                   { $errors['bio']        = 'Bio must be 500 characters or fewer.'; }
        if (mb_strlen($loc) > 80)                    { $errors['location']   = 'Location must be 80 characters or fewer.'; }

        if (!$errors) {
            db()->prepare('UPDATE users SET first_name = :f, last_name = :l, track = :t, bio = :b, location = :loc WHERE id = :id')
                ->execute([':f' => $first, ':l' => $last, ':t' => $track, ':b' => $bio !== '' ? $bio : null,
                           ':loc' => $loc !== '' ? $loc : null, ':id' => $uid]);
            set_user_interests($uid, $interests);
            set_flash('success', 'Your profile has been updated.');
            redirect('profile.php');
        }
        $user = array_merge($user, ['first_name' => $first, 'last_name' => $last, 'track' => $track, 'bio' => $bio, 'location' => $loc]);

    } elseif ($action === 'picture') {
        [$file, $err] = save_avatar($_FILES['picture'] ?? [], $uid);
        if ($err !== null) {
            $errors['picture'] = $err;
        } elseif ($file === null) {
            $errors['picture'] = 'Please choose an image first.';
        } else {
            delete_avatar($user['profile_picture']);
            db()->prepare('UPDATE users SET profile_picture = :p WHERE id = :id')->execute([':p' => $file, ':id' => $uid]);
            set_flash('success', 'Profile picture updated.');
            redirect('profile.php');
        }

    } elseif ($action === 'remove_picture') {
        delete_avatar($user['profile_picture']);
        db()->prepare('UPDATE users SET profile_picture = NULL WHERE id = :id')->execute([':id' => $uid]);
        set_flash('info', 'Profile picture removed.');
        redirect('profile.php');

    } elseif ($action === 'password') {
        $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = :id');
        $stmt->execute([':id' => $uid]);
        $hash = $stmt->fetchColumn();
        $current = $_POST['current'] ?? '';
        $new = $_POST['new'] ?? '';
        if (!password_verify($current, $hash)) {
            $errors['current'] = 'Your current password is incorrect.';
        } elseif (password_error($new) !== '') {
            $errors['new'] = password_error($new);
        } elseif ($new !== ($_POST['confirm'] ?? '')) {
            $errors['confirm'] = 'The new passwords do not match.';
        } else {
            db()->prepare('UPDATE users SET password_hash = :h WHERE id = :id')
                ->execute([':h' => password_hash($new, PASSWORD_DEFAULT), ':id' => $uid]);
            session_regenerate_id(true);
            set_flash('success', 'Password changed.');
            redirect('profile.php');
        }
    }
}

$interests = user_interests($uid);
$stats = db()->prepare(
    "SELECT (SELECT COUNT(*) FROM event_registrations WHERE user_id = :a AND status = 'attended') AS attended,
            (SELECT COUNT(*) FROM resource_progress WHERE user_id = :b) AS completed,
            (SELECT COUNT(*) FROM forum_topics WHERE user_id = :c) + (SELECT COUNT(*) FROM forum_replies WHERE user_id = :d) AS posts"
);
$stats->execute([':a' => $uid, ':b' => $uid, ':c' => $uid, ':d' => $uid]);
$stats = $stats->fetch();

$pageTitle  = 'My profile';
$activePage = 'profile';
require __DIR__ . '/includes/header.php';
?>
<section class="profile-head">
  <?= avatar($user, 'lg') ?>
  <div>
    <h1><?= e(full_name($user)) ?></h1>
    <p style="margin:0"><?= e(role_label($user['role'])) ?> · <?= e($user['track']) ?><?= $user['location'] ? ' · ' . e($user['location']) : '' ?></p>
    <p style="margin:6px 0 0"><a href="member.php?id=<?= $uid ?>" style="color:var(--ink)">View my public profile</a></p>
  </div>
</section>

<div class="two-col">
  <div>
    <section class="card">
      <h2>Profile picture</h2>
      <form method="post" enctype="multipart/form-data" class="stack">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="picture">
        <div class="field">
          <label for="picture">Choose an image (JPG, PNG or WEBP, max 2 MB)</label>
          <input id="picture" type="file" name="picture" accept="image/jpeg,image/png,image/webp">
          <?php field_error($errors, 'picture'); ?>
        </div>
        <button type="submit" class="btn btn-small">Upload picture</button>
      </form>
      <?php if ($user['profile_picture']): ?>
        <form method="post" style="margin-top:10px">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="remove_picture">
          <button type="submit" class="btn btn-small btn-danger">Remove picture</button>
        </form>
      <?php endif; ?>
    </section>

    <section class="card">
      <h2>Your activity</h2>
      <dl>
        <dt>Joined</dt><dd><?= e(date('d M Y', strtotime($user['created_at']))) ?></dd>
        <dt>Events</dt><dd><?= (int) $stats['attended'] ?> attended</dd>
        <dt>Resources</dt><dd><?= (int) $stats['completed'] ?> completed</dd>
        <dt>Forum</dt><dd><?= (int) $stats['posts'] ?> posts</dd>
        <dt>Email</dt><dd><?= e($user['email']) ?></dd>
      </dl>
    </section>

    <section class="card">
      <h2>Change password</h2>
      <form method="post" class="stack" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <div class="field"><label for="current">Current password</label>
          <input id="current" type="password" name="current" autocomplete="current-password" required>
          <?php field_error($errors, 'current'); ?></div>
        <div class="field"><label for="new">New password</label>
          <input id="new" type="password" name="new" autocomplete="new-password" required>
          <small class="hint">At least 8 characters with letters and numbers.</small>
          <?php field_error($errors, 'new'); ?></div>
        <div class="field"><label for="confirm">Confirm new password</label>
          <input id="confirm" type="password" name="confirm" autocomplete="new-password" required>
          <?php field_error($errors, 'confirm'); ?></div>
        <button type="submit" class="btn btn-small">Change password</button>
      </form>
    </section>
  </div>

  <section class="card">
    <h2>Edit details</h2>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="details">
      <div class="row">
        <div class="field"><label for="first_name">First name</label>
          <input id="first_name" name="first_name" value="<?= e($user['first_name']) ?>" required>
          <?php field_error($errors, 'first_name'); ?></div>
        <div class="field"><label for="last_name">Last name</label>
          <input id="last_name" name="last_name" value="<?= e($user['last_name']) ?>" required>
          <?php field_error($errors, 'last_name'); ?></div>
      </div>
      <div class="field"><label for="location">Location</label>
        <input id="location" name="location" value="<?= e($user['location'] ?? '') ?>" placeholder="e.g. Freetown">
        <?php field_error($errors, 'location'); ?></div>
      <div class="field"><label for="track">Main track</label>
        <select id="track" name="track">
          <?php foreach (TRACKS as $t): ?>
            <option value="<?= e($t) ?>" <?= $user['track'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
          <?php endforeach; ?>
        </select>
        <?php field_error($errors, 'track'); ?></div>
      <fieldset class="field fieldset">
        <legend>Other interests</legend>
        <div class="check-grid">
          <?php foreach (TRACKS as $t): ?>
            <label><input type="checkbox" name="interests[]" value="<?= e($t) ?>" <?= in_array($t, $_POST['interests'] ?? $interests, true) ? 'checked' : '' ?>> <?= e($t) ?></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <div class="field"><label for="bio">About you</label>
        <textarea id="bio" name="bio" maxlength="500" placeholder="Tell the community a little about yourself"><?= e($user['bio'] ?? '') ?></textarea>
        <?php field_error($errors, 'bio'); ?></div>
      <button type="submit" class="btn">Save changes</button>
    </form>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
