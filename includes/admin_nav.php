<?php
// Tabs are filtered by backend permissions, not merely by the current role label.
$adminActive = $adminActive ?? '';
$tabs = [
    'overview'  => ['index.php', 'Overview', 'admin.access'],
    'users'     => ['users.php', 'Users', 'users.manage'],
    'events'    => ['events.php', 'Events', 'events.manage'],
    'resources' => ['resources.php', 'Resources', 'resources.manage'],
    'forum'     => ['forum.php', 'Community', 'community.moderate'],
    'reviews'   => ['reviews.php', 'Content approvals', 'content.review'],
    'mentorship' => ['mentorship.php', 'Mentorship', 'mentorship.manage'],
    'courses'   => ['courses.php', 'Courses', 'courses.manage'],
    'payments'  => ['payments.php', 'Payments', 'payments.manage'],
    'certificates' => ['certificates.php', 'Certificates', 'certificates.manage'],
    'verifications' => ['verifications.php', 'Verifications', 'verifications.review'],
    'reports'   => ['reports.php', 'Reports', 'reports.view'],
    'audit'     => ['audit.php', 'Audit log', 'audit.view'],
    'announcements' => ['announcements.php', 'Announcements', 'notifications.manage'],
];
?>
<nav class="admin-tabs" aria-label="Administration sections">
  <?php foreach ($tabs as $key => [$href, $label, $permission]): ?>
    <?php if (has_permission($permission)): ?>
      <a href="<?= e($href) ?>"<?= $key === $adminActive ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endif; ?>
  <?php endforeach; ?>
  <?php if (is_platform_owner()): ?><a href="administrator_management.php"<?= $adminActive === 'administrators' ? ' class="active" aria-current="page"' : '' ?>>Administrator management</a><?php endif; ?>
</nav>
