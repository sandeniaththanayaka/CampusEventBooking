<?php
if (!isset($pageTitle)) $pageTitle='Campus events';
$flash=get_flash();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | <?= APP_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg site-nav">
 <div class="container"><a class="navbar-brand" href="index.php"><span class="brand-mark">✿</span> campus<span>bloom</span></a>
 <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"><span class="navbar-toggler-icon"></span></button>
 <div class="collapse navbar-collapse" id="mainNav"><ul class="navbar-nav mx-auto">
 <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li><li class="nav-item"><a class="nav-link" href="events.php">Explore events</a></li>
 <?php if(is_logged_in()): ?><li class="nav-item"><a class="nav-link" href="my_bookings.php">My bookings</a></li><?php if(is_admin()): ?><li class="nav-item"><a class="nav-link" href="admin/dashboard.php">Admin</a></li><?php endif; ?><?php endif; ?>
 </ul><div class="nav-actions"><?php if(is_logged_in()): ?><span class="welcome-user">
    Hi, <?= e(current_user()['full_name'] ?? 'Student') ?> ♡
</span>
<a class="btn btn-soft btn-sm" href="logout.php">Log out</a><?php else: ?><a class="nav-login" href="login.php">Log in</a><a class="btn btn-primary btn-sm" href="register.php">Get started <i class="bi bi-arrow-up-right"></i></a><?php endif; ?></div></div>
 </div>
</nav>
<main class="page-wrap">
<?php if($flash): ?><div class="container pt-3"><div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert"><?= e($flash['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div></div><?php endif; ?>
