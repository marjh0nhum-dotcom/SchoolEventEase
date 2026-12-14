<?php require_once __DIR__.'/config/app.php'; $pageTitle='Events';
$events=$pdo->query("SELECT * FROM events WHERE status='published' ORDER BY event_date ASC")->fetchAll(); require __DIR__.'/includes/header.php'; ?>
<h1>School Events</h1><p class="muted">Browse school activities and open an event to see details and register.</p><div class="grid">
<?php if(!$events): ?><div class="card empty">There are no published events yet.</div><?php endif; ?>
<?php foreach($events as $event): ?><article class="card"><span class="tag"><?= e($event['category']) ?></span><h3><?= e($event['title']) ?></h3><p class="muted">📅 <?= e(date('F j, Y',strtotime($event['event_date']))) ?> at <?= e(date('g:i A',strtotime($event['event_time']))) ?></p><p><?= e(mb_strimwidth($event['description'],0,150,'…')) ?></p><a class="btn btn-small" href="event.php?id=<?= (int)$event['id'] ?>">View event</a></article><?php endforeach; ?></div>
<?php require __DIR__.'/includes/footer.php'; ?>
