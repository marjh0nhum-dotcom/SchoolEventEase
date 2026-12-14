<?php
require_once __DIR__.'/../config/app.php'; require_login();
mark_expired_registrations_absent();
if ($_SESSION['user']['role'] !== 'student') { header('Location: ../admin/dashboard.php'); exit; }
$pageTitle='Student Dashboard';
$stmt=$pdo->prepare("SELECT e.*,r.id AS registration_id,r.time_in_at,r.time_out_at,r.status AS registration_status FROM registrations r JOIN events e ON e.id=r.event_id WHERE r.user_id=? ORDER BY e.event_date DESC");
$stmt->execute([$_SESSION['user']['id']]); $registrations=$stmt->fetchAll();
$generated=$_SESSION['student_attendance_code']??null; unset($_SESSION['student_attendance_code']);
require __DIR__.'/../includes/header.php'; ?>
<h1>Hello, <?= e($_SESSION['user']['name']) ?>!</h1><p class="muted">Here is your school event activity.</p>
<div class="stats"><div class="stat"><strong><?= count($registrations) ?></strong><span class="muted">Your registrations</span></div><div class="stat"><strong><?= count(array_filter($registrations,fn($r)=>$r['registration_status']==='attended')) ?></strong><span class="muted">Events attended</span></div></div>
<?php if($generated): ?><div class="panel" style="margin:18px 0;border:2px solid #16845b"><h2>Your personal <?= e(str_replace('_',' ',$generated['kind'])) ?> code</h2><div style="font-size:36px;font-weight:850;letter-spacing:8px;text-align:center;padding:12px"><?= e($generated['code']) ?></div><p class="muted">Event: <?= e($generated['event']) ?><br>Verification opens: <?= e($generated['valid_from']) ?><br>Expires: <?= e($generated['expires']) ?></p><p><strong>Show this code to the event administrator.</strong> The administrator must verify your identity and enter the code in the admin attendance page.</p></div><?php endif; ?>
<div class="section-head"><h2>My registered events</h2><a class="btn btn-small" href="../events.php">Browse events</a></div>
<div class="table-wrap"><table><thead><tr><th>Event</th><th>Date</th><th>Venue</th><th>Time in / out</th><th>Generate personal code</th><th>Status</th></tr></thead><tbody>
<?php foreach($registrations as $r): $start=strtotime($r['event_date'].' '.$r['event_time']); $end=strtotime($r['event_date'].' '.$r['event_end_time']); $now=time(); ?>
<tr><td><?= e($r['title']) ?></td><td><?= e(date('M j, Y',strtotime($r['event_date']))) ?></td><td><?= e($r['venue']) ?></td><td><?= $r['time_in_at']?e(date('g:i A',strtotime($r['time_in_at']))):'—' ?> / <?= $r['time_out_at']?e(date('g:i A',strtotime($r['time_out_at']))):'—' ?></td><td>
<?php if(!$r['time_in_at'] && $now >= $start-1800 && $now < $start+1200): ?><form method="post" action="attendance.php"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="event_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="kind" value="time_in"><button class="btn btn-small" data-confirm="Generate your personal time-in code?">Generate Time-In Code</button></form>
<?php elseif($r['time_in_at'] && !$r['time_out_at'] && $now >= $end-1800 && $now < $end+1200): ?><form method="post" action="attendance.php"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="event_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="kind" value="time_out"><button class="btn btn-small" data-confirm="Generate your personal time-out code?">Generate Time-Out Code</button></form>
<?php elseif($r['time_in_at'] && $r['time_out_at']): ?><span class="muted">Completed</span>
<?php else: ?><span class="muted">Available 30 minutes before the scheduled window</span><?php endif; ?>
</td><td><?= e(ucfirst($r['registration_status'])) ?></td></tr>
<?php endforeach; ?><?php if(!$registrations): ?><tr><td colspan="6" class="empty">You have not registered for any events yet.</td></tr><?php endif; ?></tbody></table></div>
<?php require __DIR__.'/../includes/footer.php'; ?>
