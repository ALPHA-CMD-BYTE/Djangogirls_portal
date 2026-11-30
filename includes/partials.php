<?php
// includes/partials.php - small pieces of HTML reused on several pages

/** One event row. $actions = show register / cancel buttons. */
function render_event_card(array $e, bool $actions = true): void
{
    $cap = (int) $e['capacity'];
    $reg = (int) ($e['registered'] ?? 0);
    $full = $cap > 0 && $reg >= $cap;
    $past = $e['event_date'] < date('Y-m-d');
    $my = $e['my_status'] ?? null;
    $seats = $cap > 0 ? max(0, $cap - $reg) . ' of ' . $cap . ' seats left' : 'Open to all';
    ?>
    <li class="workshop">
      <div class="date-badge">
        <span><?= e(date('M', strtotime($e['event_date']))) ?></span>
        <strong><?= e(date('j', strtotime($e['event_date']))) ?></strong>
      </div>
      <div class="workshop-body">
        <h3><a href="<?= e(base()) ?>event.php?id=<?= (int) $e['id'] ?>"><?= e($e['title']) ?></a></h3>
        <p><?= e(short_date($e['event_date'])) ?> · <?= e(fmt_time($e['start_time'])) ?> · <?= e($e['venue']) ?></p>
        <p class="meta">
          <span class="tag"><?= e(EVENT_TYPES[$e['event_type']] ?? $e['event_type']) ?></span>
          <span class="tag tag-soft"><?= e($e['track']) ?></span>
          <?php if (!$past): ?><span class="muted small"><?= e($seats) ?></span><?php endif; ?>
        </p>
      </div>
      <?php if ($actions && is_logged_in()): ?>
        <div class="workshop-action">
          <?php if ($my === 'attended'): ?>
            <span class="badge badge-ok">Attended</span>
          <?php elseif ($past && $my === 'registered'): ?>
            <span class="badge">Took place</span>
          <?php elseif ($past): ?>
            <span class="badge">Past event</span>
          <?php elseif ($my === 'registered'): ?>
            <span class="badge badge-ok">Registered</span>
            <form method="post" class="inline-form">
              <?= csrf_field() ?>
              <input type="hidden" name="event_id" value="<?= (int) $e['id'] ?>">
              <input type="hidden" name="action" value="cancel">
              <button type="submit" class="btn btn-small btn-outline">Cancel</button>
            </form>
          <?php elseif ($full): ?>
            <span class="badge badge-bad">Full</span>
          <?php else: ?>
            <form method="post" class="inline-form">
              <?= csrf_field() ?>
              <input type="hidden" name="event_id" value="<?= (int) $e['id'] ?>">
              <input type="hidden" name="action" value="register">
              <button type="submit" class="btn btn-small">Register</button>
            </form>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </li>
    <?php
}

/** One resource card; $done = completed by the viewer. */
function render_resource_card(array $r, bool $done = false): void
{
    ?>
    <article class="card resource-card">
      <div class="meta">
        <span class="tag"><?= e(RESOURCE_CATEGORIES[$r['category']] ?? $r['category']) ?></span>
        <span class="tag tag-soft"><?= e($r['track']) ?></span>
        <?php if ($done): ?><span class="badge badge-ok">Completed</span><?php endif; ?>
      </div>
      <h3><a href="<?= e(base()) ?>resource.php?id=<?= (int) $r['id'] ?>"><?= e($r['title']) ?></a></h3>
      <p class="muted"><?= e($r['description']) ?></p>
      <a class="link-more" href="<?= e(base()) ?>resource.php?id=<?= (int) $r['id'] ?>">
        <?= $done ? 'Review' : 'Open' ?> &rarr;
      </a>
    </article>
    <?php
}

/** Print an inline error under a form field. */
function field_error(array $errors, string $key): void
{
    if (isset($errors[$key])) {
        echo '<small class="error" role="alert">' . e($errors[$key]) . '</small>';
    }
}

/** Horizontal bar used in progress and analytics charts. */
function render_bar(string $label, int $value, int $max, string $suffix = ''): void
{
    $pct = $max > 0 ? (int) round($value / $max * 100) : 0;
    ?>
    <div class="bar-row">
      <span class="bar-label"><?= e($label) ?></span>
      <span class="bar-track"><span class="bar-fill" style="width: <?= $pct ?>%"></span></span>
      <span class="bar-value"><?= (int) $value ?><?= e($suffix) ?></span>
    </div>
    <?php
}
