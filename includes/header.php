<?php
require_once __DIR__ . '/functions.php';
$pageTitle  = $pageTitle  ?? 'Home';
$activePage = $activePage ?? '';
$bodyClass  = $bodyClass  ?? '';
$b = base();
$u = current_user();
$flash = get_flash();

/** One nav link; marks the current page for screen readers. */
function nav_link(string $href, string $label, string $key, string $active, string $basePath = ''): string
{
    $cur = $key === $active ? ' aria-current="page" class="active"' : '';
    return '<a href="' . e($basePath . $href) . '"' . $cur . '>' . e($label) . '</a>';
}

$links = ['home' => ['index.php', 'Home']];
$messageUnread = 0;
$notificationUnread = 0;
if ($u) {
    $messageUnread = message_unread_count((int) $u['id']);
    $notificationUnread = notification_unread_count((int) $u['id']);
    $links += [
        'dashboard'  => ['dashboard.php', 'Dashboard'],
        'courses'    => ['courses.php', 'Learning academy'],
        'events'     => ['events.php', 'Events'],
        'resources'  => ['resources.php', 'Resources'],
        'forum'      => ['forum.php', 'Community'],
        'mentorship' => ['mentorship.php', 'Mentors'],
        'members'    => ['members.php', 'Members'],
        'messages'   => ['messages.php', 'Private messages' . ($messageUnread ? ' (' . $messageUnread . ')' : '')],
        'notifications' => ['notifications.php', 'Notifications' . ($notificationUnread ? ' (' . $notificationUnread . ')' : '')],
    ];
    if ($u['role'] === 'mentor') {
        $links['mentor_content'] = ['mentor_content.php', 'Mentor workspace'];
    }
    if ($u['role'] === 'admin' && has_permission('admin.access')) {
        $links['admin'] = ['admin/index.php', is_platform_owner() ? 'Main administration' : 'Administration'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?= e(APP_NAME) ?>: a learning, mentorship and technology community for girls and women in Sierra Leone.">
  <meta name="theme-color" content="#f7941e">
  <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
  <link rel="icon" type="image/png" href="<?= e($b) ?>assets/img/django-girls-logo.png">
  <link rel="stylesheet" href="<?= e($b) ?>assets/css/style.css?v=20261128-topgap2">
  <script src="<?= e($b) ?>assets/js/app.js" defer></script>
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header">
  <div class="header-inner">
    <button class="nav-toggle" data-drawer-toggle aria-expanded="false" aria-controls="main-nav" aria-label="Open navigation">
      <span></span><span></span><span></span>
    </button>
    <a href="<?= e($b) ?>index.php" class="logo-link" aria-label="<?= e(APP_NAME) ?> home">
      <img src="<?= e($b) ?>assets/img/django-girls-logo.png" alt="Django Girls logo" class="logo">
      <span class="brand-copy"><strong>Django Girls Freetown</strong><small>Learn · Build · Share</small></span>
    </a>
    <div class="header-actions">
      <?php if ($u): ?>
        <a class="header-icon-link" href="<?= e($b) ?>messages.php" aria-label="Private messages, <?= $messageUnread ?> unread">
          <span aria-hidden="true">✉</span><?php if ($messageUnread): ?><b><?= min($messageUnread, 99) ?></b><?php endif; ?>
        </a>
        <a class="header-icon-link" href="<?= e($b) ?>notifications.php" aria-label="Notifications, <?= $notificationUnread ?> unread">
          <span aria-hidden="true">♢</span><?php if ($notificationUnread): ?><b><?= min($notificationUnread, 99) ?></b><?php endif; ?>
        </a>
        <a href="<?= e($b) ?>profile.php" class="nav-profile" title="My profile"><?= avatar($u, 'xs') ?><span><?= e($u['first_name']) ?></span></a>
        <form action="<?= e($b) ?>logout.php" method="post" class="inline-form">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-small btn-outline">Log out</button>
        </form>
      <?php else: ?>
        <?= nav_link('login.php', 'Log in', 'login', $activePage, $b) ?>
        <a href="<?= e($b) ?>signup.php" class="btn btn-small">Join the community</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<div class="drawer-backdrop" data-drawer-close hidden></div>
<nav id="main-nav" class="main-nav" aria-label="Main navigation" data-drawer>
  <div class="drawer-heading">
    <div><strong>Explore the platform</strong><small>Learn, connect and grow together</small></div>
    <button type="button" class="drawer-close" data-drawer-close aria-label="Close navigation">×</button>
  </div>
  <?php foreach ($links as $key => [$href, $label]): ?>
    <?= nav_link($href, $label, $key, $activePage, $b) ?>
  <?php endforeach; ?>
  <?php if ($u): ?>
    <a href="<?= e($b) ?>profile.php"<?= $activePage === 'profile' ? ' class="active" aria-current="page"' : '' ?>>My profile and settings</a>
  <?php endif; ?>
  <div class="drawer-note"><span class="drawer-mark">D</span><p>Every girl deserves the chance to build with technology.</p></div>
</nav>
<main id="main" class="<?= $bodyClass === 'home' ? 'main-wide' : 'container' ?>">
<?php if ($flash): ?>
  <div class="alert alert-<?= e($flash['type']) ?> flash" role="alert"><?= e($flash['message']) ?></div>
<?php endif; ?>
