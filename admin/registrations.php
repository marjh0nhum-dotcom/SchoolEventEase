<?php
require_once __DIR__.'/../config/app.php'; require_admin(); mark_expired_registrations_absent();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'verify_code') {
        $code = trim($_POST['code'] ?? '');
        if (!preg_match('/^\d{8}$/', $code)) { flash('Enter a valid 8-digit student code.', 'error'); }
        else {
            $q = $pdo->prepare('SELECT ac.id AS code_id, ac.action, ac.valid_from, ac.expires_at, ac.used_at, r.id AS registration_id, r.time_in_at, r.time_out_at, u.name AS student_name, u.email, e.title AS event_title FROM attendance_codes ac JOIN registrations r ON r.id=ac.registration_id JOIN users u ON u.id=ac.student_id JOIN events e ON e.id=ac.event_id WHERE ac.code_hash=? LIMIT 1');
            $q->execute([hash('sha256', $code)]); $match = $q->fetch(); $now = time();
            if (!$match) { flash('Code not found. Ask the student to generate a new code.', 'error'); }
            elseif ($match['used_at']) { flash('This code has already been used.', 'error'); }
            elseif (strtotime($match['valid_from']) > $now || strtotime($match['expires_at']) <= $now) { flash('This code is not currently valid or has expired.', 'error'); }
            elseif ($match['action'] === 'time_in' && $match['time_in_at']) { flash('This student already has a recorded time-in.', 'error'); }
            elseif ($match['action'] === 'time_out' && !$match['time_in_at']) { flash('The student must time in before time-out can be verified.', 'error'); }
            elseif ($match['action'] === 'time_out' && $match['time_out_at']) { flash('This student already has a recorded time-out.', 'error'); }
            else {
                $pdo->beginTransaction();
                try {
                    $stamp = date('Y-m-d H:i:s');
                    if ($match['action'] === 'time_in') { $u=$pdo->prepare("UPDATE registrations SET time_in_at=?, status='attended' WHERE id=? AND time_in_at IS NULL"); $u->execute([$stamp,$match['registration_id']]); }
                    else { $u=$pdo->prepare('UPDATE registrations SET time_out_at=? WHERE id=? AND time_out_at IS NULL'); $u->execute([$stamp,$match['registration_id']]); }
                    if ($u->rowCount() !== 1) { throw new RuntimeException('Attendance was already recorded.'); }
                    $mark=$pdo->prepare('UPDATE attendance_codes SET used_at=?, verified_by=? WHERE id=? AND used_at IS NULL'); $mark->execute([$stamp,$_SESSION['user']['id'],$match['code_id']]);
                    if ($mark->rowCount() !== 1) { throw new RuntimeException('This code was already used.'); }
                    $pdo->commit(); flash(ucwords(str_replace('_',' ',$match['action'])).' verified for '.$match['student_name'].' — '.$match['event_title'].'.');
                } catch (Throwable $e) { $pdo->rollBack(); flash('Could not verify code: '.$e->getMessage(), 'error'); }
            }
        }
        header('Location: registrations.php'); exit;
    }
}
$rows=$pdo->query('SELECT r.id,r.status,r.time_in_at,r.time_out_at,u.name,u.email,e.title,e.event_date,e.event_time,e.event_end_time FROM registrations r JOIN users u ON u.id=r.user_id JOIN events e ON e.id=r.event_id ORDER BY e.event_date DESC,u.name')->fetchAll();
$pageTitle='Registrations & Attendance'; require __DIR__.'/../includes/header.php'; ?>
<h1>Registrations & Attendance</h1><p class="muted">Verify each student's personal 8-digit code after checking their identity. A successful time-in verification automatically marks the student Attended. Students without a verified time-in are automatically marked Absent after the 20-minute time-in window closes.</p>
<div class="panel" style="margin:20px 0"><h2>Verify a student's code</h2><form method="post" class="actions"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="verify_code"><input name="code" inputmode="numeric" pattern="[0-9]{8}" maxlength="8" minlength="8" placeholder="Enter student's 8-digit code" required><button class="btn" data-confirm="Verify this student's attendance code?">Verify Code</button></form></div>
<div class="table-wrap"><table><thead><tr><th>Student</th><th>Email</th><th>Event</th><th>Date</th><th>Time in</th><th>Time out</th><th>Status</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= e($r['email']) ?></td><td><?= e($r['title']) ?></td><td><?= e(date('M j, Y',strtotime($r['event_date']))) ?></td><td><?= $r['time_in_at']?e(date('g:i A',strtotime($r['time_in_at']))):'—' ?></td><td><?= $r['time_out_at']?e(date('g:i A',strtotime($r['time_out_at']))):'—' ?></td><td><strong><?= e(ucfirst($r['status'])) ?></strong></td></tr><?php endforeach; ?><?php if(!$rows): ?><tr><td colspan="7" class="empty">No registrations yet.</td></tr><?php endif; ?></tbody></table></div>
<?php require __DIR__.'/../includes/footer.php'; ?>
