<?php
require_once __DIR__ . '/includes/functions.php';
redirect_if_logged_in();

$pageTitle  = 'Sign up';
$activePage = 'signup';
$errors = [];
$old = ['first_name' => '', 'last_name' => '', 'email' => '', 'track' => '', 'interests' => [], 'age_group' => '18_or_over', 'guardian_contact' => ''];

if (post_guard()) {
    $old = [
        'first_name' => trim($_POST['first_name'] ?? ''),
        'last_name'  => trim($_POST['last_name'] ?? ''),
        'email'      => strtolower(trim($_POST['email'] ?? '')),
        'track'      => $_POST['track'] ?? '',
        'interests'  => clean_interests($_POST['interests'] ?? []),
        'age_group'  => $_POST['age_group'] ?? '',
        'guardian_contact' => trim($_POST['guardian_contact'] ?? ''),
    ];
    $input = $old + [
        'password' => $_POST['password'] ?? '',
        'confirm'  => $_POST['confirm'] ?? '',
    ];
    $errors = validate_signup($input);
    if (($_POST['eligibility_declaration'] ?? '') !== 'yes') {
        $errors['eligibility_declaration'] = 'Please confirm that you are a girl or woman to join this community.';
    }
    if (!in_array($old['age_group'], ['under_18','18_or_over','prefer_not_say'], true)) {
        $errors['age_group'] = 'Choose an age group or prefer not to say.';
    }
    $guardianConsent = ($_POST['guardian_consent'] ?? '') === 'yes';
    if ($old['age_group'] === 'under_18' && !$guardianConsent) {
        $errors['guardian_consent'] = 'Parent or guardian consent is required for participants under 18.';
    }
    if ($old['age_group'] === 'under_18' && mb_strlen($old['guardian_contact']) < 5) {
        $errors['guardian_contact'] = 'Provide a parent or guardian contact for safeguarding follow-up.';
    }

    if (!$errors && email_exists($old['email'])) {
        $errors['email'] = 'An account with this email already exists.';
    }

    if (!$errors) {
        $hash = password_hash($input['password'], PASSWORD_DEFAULT);   // bcrypt
        $pdo = db();
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            "INSERT INTO users (first_name, last_name, email, password_hash, role, track, verification_status, age_group, guardian_consent, guardian_contact, eligibility_declared_at)
             VALUES (:f, :l, :e, :p, 'member', :t, 'pending', :age_group, :guardian_consent, :guardian_contact, UTC_TIMESTAMP())"
        );
        $stmt->execute([
            ':f' => $old['first_name'], ':l' => $old['last_name'],
            ':e' => $old['email'],      ':p' => $hash, ':t' => $old['track'],
            ':age_group' => $old['age_group'], ':guardian_consent' => $guardianConsent ? 1 : 0,
            ':guardian_contact' => $old['age_group'] === 'under_18' ? $old['guardian_contact'] : null,
        ]);
        set_user_interests((int) $pdo->lastInsertId(), $old['interests']);
        $pdo->commit();
        set_flash('success', 'Account created. Your eligibility declaration is awaiting administrator review. If you indicated that you are under 18, the safeguarding consent details are stored for authorised review.');
        redirect('login.php');
    }
}
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <aside class="auth-side">
    <h2>Join the community</h2>
    <p>Create a free account to join events, follow learning resources, meet mentors and track your progress.</p>
    <ul class="ticks">
      <li>Beginner friendly</li>
      <li>Volunteer mentors</li>
      <li>Free workshops</li>
    </ul>
  </aside>

  <section class="auth-card">
    <h1>Create your account</h1>
    <p class="muted">It takes less than a minute.</p>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="row">
        <div class="field">
          <label for="first_name">First name</label>
          <input id="first_name" name="first_name" value="<?= e($old['first_name']) ?>" autocomplete="given-name" required>
          <?php field_error($errors, 'first_name'); ?>
        </div>
        <div class="field">
          <label for="last_name">Last name</label>
          <input id="last_name" name="last_name" value="<?= e($old['last_name']) ?>" autocomplete="family-name" required>
          <?php field_error($errors, 'last_name'); ?>
        </div>
      </div>

      <div class="field">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="<?= e($old['email']) ?>" autocomplete="email" inputmode="email" required>
        <?php field_error($errors, 'email'); ?>
      </div>

      <div class="field">
        <label for="track">Main learning track</label>
        <select id="track" name="track" required>
          <option value="">Choose a track</option>
          <?php foreach (TRACKS as $t): ?>
            <option value="<?= e($t) ?>" <?= $old['track'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
          <?php endforeach; ?>
        </select>
        <?php field_error($errors, 'track'); ?>
      </div>

      <fieldset class="field fieldset">
        <legend>Other interests (optional)</legend>
        <div class="check-grid">
          <?php foreach (TRACKS as $t): ?>
            <label><input type="checkbox" name="interests[]" value="<?= e($t) ?>" <?= in_array($t, $old['interests'], true) ? 'checked' : '' ?>> <?= e($t) ?></label>
          <?php endforeach; ?>
        </div>
      </fieldset>

      <div class="field">
        <label><input type="checkbox" name="eligibility_declaration" value="yes" required <?= ($_POST['eligibility_declaration'] ?? '') === 'yes' ? 'checked' : '' ?>> I confirm that I am a girl or woman and agree to the community guidelines.</label>
        <small class="hint">There is no age ceiling. This declaration is not an age-based rejection rule.</small>
        <?php field_error($errors, 'eligibility_declaration'); ?>
      </div>

      <div class="field"><label for="age_group">Age group (for safeguarding only)</label><select id="age_group" name="age_group" required><option value="18_or_over" <?= $old['age_group'] === '18_or_over' ? 'selected' : '' ?>>18 or over</option><option value="under_18" <?= $old['age_group'] === 'under_18' ? 'selected' : '' ?>>Under 18</option><option value="prefer_not_say" <?= $old['age_group'] === 'prefer_not_say' ? 'selected' : '' ?>>Prefer not to say</option></select><small class="hint">No exact date of birth is collected. Choosing “Under 18” does not prevent registration.</small><?php field_error($errors, 'age_group'); ?></div>
      <div class="field"><label for="guardian_contact">Parent or guardian contact (for under-18 participants)</label><input id="guardian_contact" name="guardian_contact" value="<?= e($old['guardian_contact']) ?>" maxlength="160" placeholder="Email address or phone number"><small class="hint">Used only for safeguarding and consent follow-up when applicable.</small><?php field_error($errors, 'guardian_contact'); ?></div>
      <div class="field"><label><input type="checkbox" name="guardian_consent" value="yes" <?= ($_POST['guardian_consent'] ?? '') === 'yes' ? 'checked' : '' ?>> A parent or guardian has reviewed this registration and consents to participation (required for under-18 participants).</label><?php field_error($errors, 'guardian_consent'); ?></div>

      <div class="field">
        <label for="password">Password</label>
        <div class="input-group">
          <input id="password" type="password" name="password" autocomplete="new-password" required>
          <button type="button" class="pw-toggle" data-toggle-password="password" aria-pressed="false">Show</button>
        </div>
        <div id="strength" class="strength" data-level="0" aria-live="polite">
          <span class="bar"></span><span class="bar"></span><span class="bar"></span><span class="bar"></span>
          <span class="strength-label"></span>
        </div>
        <small class="hint">At least 8 characters with letters and numbers.</small>
        <?php field_error($errors, 'password'); ?>
      </div>

      <div class="field">
        <label for="confirm">Confirm password</label>
        <div class="input-group">
          <input id="confirm" type="password" name="confirm" autocomplete="new-password" required>
          <button type="button" class="pw-toggle" data-toggle-password="confirm" aria-pressed="false">Show</button>
        </div>
        <?php field_error($errors, 'confirm'); ?>
      </div>

      <button type="submit" class="btn btn-block btn-lg">Sign up</button>
    </form>
    <p class="muted center">Already registered? <a href="login.php">Log in</a></p>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
