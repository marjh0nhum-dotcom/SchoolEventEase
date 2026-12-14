<?php
require_once __DIR__ . '/config/app.php';
$pageTitle='Home';
$stmt=$pdo->query("SELECT * FROM events WHERE status='published' AND event_date >= CURDATE() ORDER BY event_date ASC LIMIT 3");
$events=$stmt->fetchAll();
require __DIR__.'/includes/header.php';
?>
<section class="hero">
  <span class="tag">YOUR SCHOOL · YOUR COMMUNITY</span>
  <h1>Make every school event a moment to remember.</h1>
  <p>One simple place to discover activities, reserve your spot, and stay connected with everything happening across your campus.</p>
  <a class="btn" href="events.php">Explore upcoming events <span aria-hidden="true">→</span></a>
</section>
<section class="weather-panel" aria-labelledby="weather-heading">
  <div><h2 id="weather-heading">Event-day weather forecast</h2>
  <p class="muted">Open an event's details to check the forecast for its saved venue and scheduled date. Forecasts are shown when reliable data is available.</p>
  <p class="weather-credit"><a href="https://open-meteo.com/" target="_blank" rel="noopener noreferrer">Weather data by Open-Meteo</a></p></div>
  <small class="muted">Weather information is not an official safety alert. Check PAGASA and local advisories before making event safety decisions.</small>
</section>
<div class="section-head">
  <div><h2>Coming up at your school</h2><div class="muted">Find your next opportunity to learn, connect, and participate.</div></div>
  <a href="events.php">Browse all events →</a>
</div>
<div class="grid">
<?php if(!$events): ?><div class="card empty">There are no upcoming events yet. Please check again soon.</div><?php endif; ?>
<?php foreach($events as $event): ?>
  <article class="card">
    <span class="tag"><?= e($event['category']) ?></span>
    <h3><?= e($event['title']) ?></h3>
    <p class="muted">📅 <?= e(date('F j, Y',strtotime($event['event_date']))) ?> · <?= e(date('g:i A',strtotime($event['event_time']))) ?></p>
    <p><?= e(mb_strimwidth($event['description'],0,120,'…')) ?></p>
    <a class="btn btn-small" href="event.php?id=<?= (int)$event['id'] ?>">View event details</a>
  </article>
<?php endforeach; ?>
</div>
<?php require __DIR__.'/includes/footer.php'; ?>
