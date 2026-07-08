<?php
if (!isset($conn) || !isset($session_id)) return;

/* GET SESSION */
$sq = $conn->query("
    SELECT start_time, end_time
    FROM class_sessions
    WHERE session_id='$session_id'
");
$session = $sq->fetch_assoc();
if (!$session) return;

$start_time = strtotime($session['start_time']);
$end_time   = strtotime($session['end_time']);
$now        = time();

/* ONLY finalize AFTER session ends */
if (!$end_time || $now <= $end_time) return;

/* FINALIZE ONLY EMPTY STATUSES */
$res = $conn->query("
    SELECT log_id, in_time, out_time
    FROM attendance_logs
    WHERE session_id='$session_id'
    AND (status IS NULL OR status = '')
");

while ($r = $res->fetch_assoc()) {

    if (!$r['in_time']) {
        $status = 'absent';
    }
    elseif ($r['in_time'] && !$r['out_time']) {
        $status = 'cutting';
    }
    else {
        $in = strtotime($r['in_time']);
        $diff = ($in - $start_time) / 60;
        $status = ($diff > 15) ? 'late' : 'present';
    }

    $conn->query("
        UPDATE attendance_logs
        SET status='$status'
        WHERE log_id={$r['log_id']}
    ");
}
