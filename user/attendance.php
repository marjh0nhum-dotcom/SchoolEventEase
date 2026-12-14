<?php
require_once __DIR__.'/../config/app.php';
require_login();
if ($_SESSION['user']['role'] !== 'student') { header('Location: ../admin/dashboard.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: dashboard.php'); exit; }
verify_csrf();
$eventId = (int)($_POST['event_id'] ?? 0);
$kind = $_POST['kind'] ?? '';
if (!in_array($kind, ['time_in', 'time_out'], true)) {
    flash('Choose a valid attendance action.', 'error'); header('Location: dashboard.php'); exit;
}
$q = $pdo->prepare('SELECT r.id AS registration_id, r.time_in_at, r.time_out_at, e.title, e.event_date, e.event_time, e.event_end_time FROM registrations r JOIN events e ON e.id=r.event_id WHERE r.user_id=? AND r.event_id=?');
$q->execute([$_SESSION['user']['id'], $eventId]);
$reg = $q->fetch();
if (!$reg) { flash('You must register for this event before generating an attendance code.', 'error'); header('Location: dashboard.php'); exit; }
$start = strtotime($reg['event_date'].' '.$reg['event_time']);
$end = strtotime($reg['event_date'].' '.$reg['event_end_time']);
$now = time();
$windowStart = $kind === 'time_in' ? $start : $end;
$windowEnd = $windowStart + 1200;
if ($now < $windowStart - 1800) {
    flash('You can generate this code starting 30 minutes before its attendance window.', 'error');
} elseif ($now >= $windowEnd) {
    flash('The 20-minute attendance window has expired. Please contact the event administrator.', 'error');
} elseif ($kind === 'time_in' && $reg['time_in_at']) {
    flash('Your time-in has already been recorded.', 'error');
} elseif ($kind === 'time_out' && !$reg['time_in_at']) {
    flash('You must complete time-in before generating a time-out code.', 'error');
} elseif ($kind === 'time_out' && $reg['time_out_at']) {
    flash('Your time-out has already been recorded.', 'error');
} else {
    // Only one unused code per student, event and attendance action is kept active.
    $pdo->prepare('DELETE FROM attendance_codes WHERE registration_id=? AND action=? AND used_at IS NULL')->execute([$reg['registration_id'], $kind]);
    $code = str_pad((string)random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
    $hash = hash('sha256', $code);
    $insert = $pdo->prepare('INSERT INTO attendance_codes (registration_id,event_id,student_id,action,code_hash,valid_from,expires_at) VALUES (?,?,?,?,?,?,?)');
    $insert->execute([$reg['registration_id'], $eventId, $_SESSION['user']['id'], $kind, $hash, date('Y-m-d H:i:s', $windowStart), date('Y-m-d H:i:s', $windowEnd)]);
    $_SESSION['student_attendance_code'] = ['code'=>$code, 'kind'=>$kind, 'event'=>$reg['title'], 'valid_from'=>date('M j, Y g:i A', $windowStart), 'expires'=>date('M j, Y g:i A', $windowEnd)];
    flash('Your personal attendance code has been generated. Show it to the event administrator for verification.');
}
header('Location: dashboard.php'); exit;
