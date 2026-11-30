<?php
$pageTitle  = 'Home';
$activePage = 'home';
$bodyClass  = 'home';
require __DIR__ . '/includes/header.php';

// Live numbers and events from the database (the page still loads if MySQL is off)
try {
    $stats  = site_stats();
    $events = fetch_events(['view' => 'upcoming'], 0, 3);
    $announcements = db()->query("SELECT a.title, a.body, a.created_at FROM announcements a WHERE a.moderation_status='approved' ORDER BY a.created_at DESC LIMIT 3")->fetchAll();
} catch (PDOException $ex) {
    $stats = [];
    $events = [];
    $announcements = [];
}
?>
<section class="hero hero-photo">
  <div class="hero-photo-bg" role="img" aria-label="Women learning digital skills together with a mentor"></div>
  <div class="hero-shade"></div>
  <div class="section-inner hero-grid hero-grid-photo">
    <div class="hero-text hero-text-photo">
      <p class="eyebrow">Learn · Build · Share · Freetown</p>
      <h1>Her ideas. <span>Her skills. Her future.</span></h1>
      <p class="lead">A welcoming community where girls and women learn technology, find mentors, share ideas and build the confidence to shape their futures.</p>
      <div class="hero-actions">
        <?php if (is_logged_in()): ?>
          <a class="btn btn-lg" href="dashboard.php">Go to your dashboard</a>
        <?php else: ?>
          <a class="btn btn-lg" href="signup.php">Join the community</a>
          <a class="btn btn-lg btn-outline hero-outline" href="courses.php">Explore learning</a>
        <?php endif; ?>
      </div>
      <p class="hero-note">A space to learn at your pace, connect with mentors and grow together.</p>
    </div>
  </div>
  <div class="hero-quick section-inner">
    <a href="courses.php"><span class="quick-icon">01</span><span><strong>Explore courses</strong><small>Free and advanced learning</small></span><b aria-hidden="true">→</b></a>
    <a href="mentorship.php"><span class="quick-icon">02</span><span><strong>Find a mentor</strong><small>Guidance for your next step</small></span><b aria-hidden="true">→</b></a>
    <a href="forum.php"><span class="quick-icon">03</span><span><strong>Join the community</strong><small>Share, ask and collaborate</small></span><b aria-hidden="true">→</b></a>
  </div>
</section>

<section class="section featured-paths">
  <div class="section-inner">
    <p class="eyebrow center">Discover what you can become</p>
    <h2 class="section-title">Find your next learning adventure</h2>
    <p class="section-sub">Start with the skills that interest you. Build confidence one step at a time.</p>
    <div class="grid grid-3 path-cards">
      <a class="path-card" href="courses.php">
        <img src="assets/img/learning-path-1.webp" alt="Learners exploring digital skills together" loading="lazy">
        <span class="path-card-body"><small>START HERE</small><strong>Digital foundations</strong><span>Build confidence with essential computer and online skills.</span><b>Explore courses <i aria-hidden="true">→</i></b></span>
      </a>
      <a class="path-card" href="courses.php">
        <img src="assets/img/learning-path-2.webp" alt="A mentor helping a learner develop creative skills" loading="lazy">
        <span class="path-card-body"><small>CREATE & DESIGN</small><strong>Creative skills</strong><span>Explore graphic design, digital creativity and visual storytelling.</span><b>Explore courses <i aria-hidden="true">→</i></b></span>
      </a>
      <a class="path-card" href="courses.php">
        <img src="assets/img/learning-path-3.webp" alt="Women collaborating on laptops and technology projects" loading="lazy">
        <span class="path-card-body"><small>BUILD THE FUTURE</small><strong>Coding & technology</strong><span>Take your first steps into programming, web development and more.</span><b>Explore courses <i aria-hidden="true">→</i></b></span>
      </a>
    </div>
  </div>
</section>
<section class="section home-intro reveal-on-scroll">
  <div class="section-inner intro-grid">
    <div><p class="eyebrow">A place to grow with confidence</p><h2 class="section-title" style="text-align:left">Learn together. Find your people. Build your future.</h2><p class="lead">From your first digital skills lesson to a professional project, the community brings learning, mentoring and practical opportunities into one welcoming space.</p><a class="link-more" href="signup.php">Become part of the community &rarr;</a></div>
    <div class="intro-points"><article><span>01</span><div><strong>Learn at your pace</strong><p>Start with beginner-friendly resources and structured courses.</p></div></article><article><span>02</span><div><strong>Get support from mentors</strong><p>Connect with women who can guide your learning journey.</p></div></article><article><span>03</span><div><strong>Share what you build</strong><p>Join discussions, events and a community that celebrates progress.</p></div></article></div>
  </div>
</section>

<?php if ($announcements): ?>
<section class="section alt"><div class="section-inner"><h2 class="section-title">Community updates</h2><div class="grid grid-3"><?php foreach ($announcements as $a): ?><article class="card"><span class="tag">Announcement</span><h3 style="margin-top:12px"><?= e($a['title']) ?></h3><p><?= e(mb_strimwidth($a['body'], 0, 190, '…')) ?></p><small class="muted"><?= e(local_datetime($a['created_at'])) ?></small></article><?php endforeach; ?></div></div></section>
<?php endif; ?>

<?php if ($stats): ?>
<section class="stats-strip" aria-label="Community numbers">
  <div class="section-inner stats-grid">
    <?php foreach ($stats as [$number, $label]): ?>
      <div class="stat"><strong><?= (int) $number ?></strong><span><?= e($label) ?></span></div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="section reveal-on-scroll" id="tracks">
  <div class="section-inner">
    <h2 class="section-title">Choose your learning track</h2>
    <p class="section-sub">Four tracks, one welcoming community.</p>
    <div class="grid grid-4">
      <?php foreach (TRACK_INFO as $name => $info): ?>
        <article class="card track-card">
          <span class="track-icon" aria-hidden="true"><?= $info['icon'] ?></span>
          <h3><?= e($name) ?></h3>
          <p><?= e($info['text']) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section alt reveal-on-scroll" id="how">
  <div class="section-inner">
    <h2 class="section-title">How it works</h2>
    <div class="grid grid-3">
      <?php foreach (STEPS as $i => [$title, $text]): ?>
        <article class="step">
          <span class="step-no"><?= $i + 1 ?></span>
          <h3><?= e($title) ?></h3>
          <p><?= e($text) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section reveal-on-scroll" id="workshops">
  <div class="section-inner">
    <h2 class="section-title">Upcoming events and workshops</h2>
    <p class="section-sub">Log in to register and track your participation.</p>
    <?php if ($events): ?>
      <ul class="workshop-list">
        <?php foreach ($events as $ev) { render_event_card($ev, false); } ?>
      </ul>
    <?php else: ?>
      <p class="muted center">New events will be announced soon.</p>
    <?php endif; ?>
  </div>
</section>

<section class="section alt reveal-on-scroll" id="stories">
  <div class="section-inner">
    <h2 class="section-title">What members say</h2>
    <div class="grid grid-3">
      <?php foreach (TESTIMONIALS as [$quote, $who]): ?>
        <figure class="card quote">
          <blockquote><?= e($quote) ?></blockquote>
          <figcaption><?= e($who) ?></figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section" id="faq">
  <div class="section-inner narrow">
    <h2 class="section-title">Frequently asked questions</h2>
    <?php foreach (FAQS as [$q, $a]): ?>
      <details class="faq"><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details>
    <?php endforeach; ?>
  </div>
</section>

<?php if (!is_logged_in()): ?>
<section class="cta">
  <div class="section-inner">
    <h2>Ready to write your first line of code?</h2>
    <a class="btn btn-lg btn-light" href="signup.php">Create your free account</a>
  </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
