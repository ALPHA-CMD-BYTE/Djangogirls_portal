<?php
// config.php - central settings (constants, arrays, session)

define('APP_NAME', 'Django Girls Freetown');
date_default_timezone_set('Africa/Freetown');
define('DB_HOST', 'localhost');
define('DB_NAME', 'djangogirls_portal');
define('DB_USER', 'root');      // XAMPP default
define('DB_PASS', '');          // XAMPP default (empty)

// Footer details - EDIT THESE (group members can be listed in STU_FIRST_NAME)
define('STU_FIRST_NAME', 'Osman');
define('STU_LAST_NAME',  'Sheriff');
define('STU_PROGRAM',    'BSc Hons in Information Technology');
define('STU_SEMESTER',   'Semester 5');
define('STU_ID',         '905005490');
define('STU_YEAR',       '2026');

// Profile pictures
define('UPLOAD_DIR', __DIR__ . '/assets/uploads/avatars/');
define('UPLOAD_URL', 'assets/uploads/avatars/');
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024);   // 2 MB

const TRACKS = ['Web Development', 'Mobile Development', 'Data and AI', 'UI/UX Design'];
const TRACK_CHOICES = ['Web Development', 'Mobile Development', 'Data and AI', 'UI/UX Design', 'General'];
const EVENT_TYPES = ['workshop' => 'Workshop', 'event' => 'Event', 'training' => 'Training session'];
const RESOURCE_CATEGORIES = ['tutorial' => 'Tutorial', 'guide' => 'Guide', 'article' => 'Article', 'video' => 'Video', 'tool' => 'Tool'];
const FORUM_CATEGORIES = ['General', 'Web Development', 'Mobile Development', 'Data and AI', 'UI/UX Design', 'Career and Mentorship', 'Help and Support'];
const ROLES = ['member' => 'Member', 'mentor' => 'Mentor', 'admin' => 'Administrator'];

ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
$secureCookie = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $secureCookie,
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
