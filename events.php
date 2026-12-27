<?php
require_once __DIR__.'/includes/functions.php';
$events=get_events($pdo,true);
$categories=$pdo->query("SELECT DISTINCT category FROM events ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
$pageTitle='Explore events'; require __DIR__.'/includes/header.php';
?>
<div class="content-container" ng-app="campusBloomApp" ng-controller="EventSearchController">
 <div class="page-heading"><span class="eyebrow">A LITTLE SOMETHING FOR EVERYONE</span><h1>Explore campus events <span style="color:#e58ab0">♡</span></h1><p>Search, discover and find a moment worth showing up for.</p></div>
 <div class="d-flex flex-wrap gap-3 mb-4"><input class="form-control search-box" ng-model="searchText" placeholder="Search events, venues..."><select class="form-select" style="max-width:220px" ng-model="category"><option>All</option><?php foreach($categories as $c): ?><option><?=e($c)?></option><?php endforeach; ?></select></div>
 <div class="row g-4">
 <?php foreach($events as $event): ?>
 <div class="col-md-6 col-xl-4" ng-show="matches(<?=e(json_encode(['title'=>$event['title'],'description'=>$event['description'],'venue'=>$event['venue'],'category'=>$event['category']],JSON_HEX_APOS|JSON_HEX_QUOT))?>)">
 <?php render_event_card($event); ?>
 </div><?php endforeach; ?>
 <?php if(!$events): ?><div class="col-12"><div class="empty-state"><div class="empty-icon">✿</div><h3>No events yet</h3><p>Our event calendar is getting ready. Please check again soon.</p></div></div><?php endif; ?>
 </div>
</div>
<?php require __DIR__.'/includes/footer.php'; ?>
