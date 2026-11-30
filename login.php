<?php
require_once __DIR__ . '/includes/functions.php';
redirect_if_logged_in();

$pageTitle  = 'Log in';
$activePage = 'login';
$error = '';
$email = '';

if (post_guard()) {
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        // One message for "no user" and "wrong password" so attackers learn nothing
        if ($user && password_verify($password, $user['password_hash'])) {
            if ($user['status'] !== 'active') {
                $error = 'This account has been suspended. Please contact an administrator.';
            } else {
                session_regenerate_id(true);                 // stop session fixation
                $_SESSION['user_id']        = (int) $user['id'];
                $_SESSION['previous_login'] = $user['last_login'];

                if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                    db()->prepare('UPDATE users SET password_hash = :h WHERE id = :id')
                        ->execute([':h' => password_hash($password, PASSWORD_DEFAULT), ':id' => $user['id']]);
                }
                db()->prepare('UPDATE users SET last_login = NOW() WHERE id = :id')->execute([':id' => $user['id']]);
                redirect($user['role'] === 'admin' ? 'admin/index.php' : 'dashboard.php');
            }
        } else {
            $error = 'Incorrect email or password.';
        }
    }
}
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <aside class="auth-side">
    <h2>Welcome back</h2>
    <p>Log in to see your dashboard, upcoming events, learning progress and your mentors.</p>
    <ul class="ticks">
      <li>Personalised dashboard</li>
      <li>Events for your interests</li>
      <li>Secure sign-in</li>
    </ul>
  </aside>

  <section class="auth-card">
    <h1>Log in</h1>
    <p class="muted">Enter the email and password you registered with.</p>
    <?php if ($error !== ''): ?>
      <div class="alert alert-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="field">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="<?= e($email) ?>" autocomplete="email" inputmode="email" required autofocus>
      </div>
      <div class="field">
        <label for="password">Password</label>
        <div class="input-group">
          <input id="password" type="password" name="password" autocomplete="current-password" required>
          <button type="button" class="pw-toggle" data-toggle-password="password" aria-pressed="false">Show</button>
        </div>
      </div>
      <button type="submit" class="btn btn-block btn-lg">Log in</button>
    </form>
    <p class="muted center">New here? <a href="signup.php">Create an account</a></p>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
