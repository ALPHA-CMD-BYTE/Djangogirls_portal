</main>
<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-brand">
      <strong><?= e(APP_NAME) ?></strong>
      <p>Helping women in Sierra Leone learn to code, one workshop at a time.</p>
    </div>
    <ul class="footer-links">
      <li><a href="<?= e(base()) ?>index.php">Home</a></li>
      <?php if (is_logged_in()): ?>
        <li><a href="<?= e(base()) ?>events.php">Events</a></li>
        <li><a href="<?= e(base()) ?>resources.php">Resources</a></li>
        <li><a href="<?= e(base()) ?>forum.php">Community</a></li>
      <?php else: ?>
        <li><a href="<?= e(base()) ?>login.php">Log in</a></li>
        <li><a href="<?= e(base()) ?>signup.php">Sign up</a></li>
      <?php endif; ?>
    </ul>
  </div>
  <p class="student-line">
    <?= e(STU_FIRST_NAME) ?> <?= e(STU_LAST_NAME) ?>,
    <?= e(STU_PROGRAM) ?>, <?= e(STU_SEMESTER) ?>,
    <?= e(STU_ID) ?>, <?= e(STU_YEAR) ?>
  </p>
</footer>
</body>
</html>
