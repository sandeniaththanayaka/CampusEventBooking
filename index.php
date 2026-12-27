<?php
require_once __DIR__ . '/includes/functions.php';
$events = get_events($pdo, true);
$pageTitle = 'Discover campus events';
require __DIR__ . '/includes/header.php';
?>
<section class="hero-section">
  <div class="hero-copy">
    <span class="eyebrow"><i class="bi bi-stars"></i> YOUR CAMPUS, YOUR MOMENTS</span>
    <h1>Make room for<br><span class="gradient-text">good memories.</span></h1>
    <p>Find your next favourite campus event, meet new people and save your seat in a few clicks.</p>
    <div class="hero-actions">
      <a class="btn btn-primary btn-lg" href="#events">Explore events <i class="bi bi-arrow-up-right"></i></a>
      <a class="btn btn-soft btn-lg" href="register.php">Join the community</a>
    </div>
    <div class="hero-note"><span class="avatar-stack"><b>✦</b><b>♡</b><b>☻</b></span><small>Little moments. Big memories.</small></div>
  </div>
  <div class="hero-art">
    <div class="art-orbit orbit-one"></div><div class="art-orbit orbit-two"></div>
    <div class="hero-ticket"><span class="ticket-icon">✿</span><small>NEXT UP</small><strong>Something<br>exciting!</strong><span class="ticket-line"></span><span class="ticket-bottom">YOUR CAMPUS • YOUR STORY</span></div>
    <span class="float-chip chip-one">✦ Good vibes</span><span class="float-chip chip-two">♡ Save your seat</span>
    <span class="sparkle sparkle-one">✧</span><span class="sparkle sparkle-two">✳</span>
  </div>
</section>
<section class="stats-strip">
  <div><strong><?= count($events) ?>+</strong><span>Upcoming events</span></div>
  <div><strong>01</strong><span>Campus community</span></div>
  <div><strong>∞</strong><span>Memories to make</span></div>
</section>
<section class="section-block" id="events">
  <div class="section-heading"><div><span class="eyebrow">FIND YOUR MOMENT</span><h2>Events you'll love <span>♡</span></h2><p>From workshops to fun days, there's something for everyone.</p></div><a href="events.php" class="text-link">View all events <i class="bi bi-arrow-right"></i></a></div>
  <div class="row g-4">
    <?php if (!$events): ?>
      <div class="col-12"><div class="empty-state"><div class="empty-icon">✿</div><h3>New adventures are on the way!</h3><p>There are no upcoming events just yet. Check back soon.</p></div></div>
    <?php else: foreach (array_slice($events,0,3) as $event): ?>
      <div class="col-md-6 col-xl-4"><?php render_event_card($event); ?></div>
    <?php endforeach; endif; ?>
  </div>
</section>
<section class="join-banner"><div><span class="eyebrow">DON'T MISS THE FUN</span><h2>Your next campus story starts here.</h2><p>Create an account and keep all your bookings in one happy place.</p></div><a href="register.php" class="btn btn-light btn-lg">Create free account <i class="bi bi-heart-fill"></i></a></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
