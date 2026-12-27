<?php
require_once __DIR__.'/../includes/functions.php';require_admin();
$eventCount=(int)$pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();$bookingCount=(int)$pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();$studentCount=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();$revenue=(float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM bookings WHERE status='confirmed'")->fetchColumn();
$pageTitle='Admin dashboard';require __DIR__.'/../includes/header.php';
?>
<div class="content-container"><div class="page-heading"><span class="eyebrow">THE CONTROL ROOM</span><h1>Admin dashboard ✦</h1><p>Keep the campus calendar blooming.</p></div>
<div class="row g-3 mb-4"><?php foreach([['Events',$eventCount,'bi-calendar-heart'],['Bookings',$bookingCount,'bi-ticket-perforated'],['Students',$studentCount,'bi-people'],['Booking revenue',number_format($revenue,2).' LKR','bi-cash-coin']] as $s): ?><div class="col-6 col-xl-3"><div class="admin-stat"><i class="bi <?=$s[2]?> text-primary fs-4"></i><strong><?=e($s[1])?></strong><span><?=$s[0]?></span></div></div><?php endforeach; ?></div>
<div class="d-flex gap-2 flex-wrap mb-4"><a class="btn btn-primary" href="events.php">Manage events <i class="bi bi-arrow-right"></i></a><a class="btn btn-soft" href="bookings.php">View all bookings</a></div>
<div class="content-card"><h4 class="fw-bold">Quick tip ✨</h4><p class="muted mb-0">Add upcoming events with accurate seat limits. The booking system automatically checks availability before confirming a student's reservation.</p></div></div>
<?php require __DIR__.'/../includes/footer.php'; ?>
