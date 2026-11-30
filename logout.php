<?php
require_once __DIR__ . '/includes/functions.php';

// Only a POST with a valid CSRF token can log user(s) out
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $_SESSION = [];                                      // clear data
    if (ini_get('session.use_cookies')) {                // remove the session cookie
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();                                   // destroy the server session

    session_start();                                     // new session just for the message
    set_flash('success', 'You have been logged out securely.');
    redirect('login.php');
}
redirect(is_logged_in() ? 'dashboard.php' : 'index.php');
