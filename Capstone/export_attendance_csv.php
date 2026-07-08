<?php
require 'db.php';

$session_id = $_GET['session_id'] ?? null;
$include_ai = $_GET['include_ai'] ?? 1;

if (!$session_id) die('No session selected');

header("Content-Type: text/csv");
header("Content-Disposition: attachment; filename=attendance_session_$session_id.csv");

$out = fopen("php://output", "w");

/* ===== HEADER ===== */
fputcsv($out, [
    'Date',
    'Student No',
    'Name',
    'Block',
    'IN Time',
    'OUT Time',
    'Status'
]);

/* ===== DATA ===== */
$q = $conn->prepare("
    SELECT 
        cs.start_time,
        s.student_no,
        s.name,
        s.block,
        a.in_time,
        a.out_time,
        a.status
    FROM attendance_logs a
    JOIN students s ON a.student_id = s.student_id
    JOIN class_sessions cs ON a.session_id = cs.session_id
    WHERE a.session_id = ?
    ORDER BY s.name
");

$q->bind_param("i", $session_id);
$q->execute();
$res = $q->get_result();

while ($r = $res->fetch_assoc()) {
    fputcsv($out, [
        date('Y-m-d', strtotime($r['start_time'])),
        $r['student_no'],
        $r['name'],
        $r['block'],
        $r['in_time'],
        $r['out_time'],
        $r['status']
    ]);
}

/* ================= AI INSIGHT ================= */
if ($include_ai) {
    $ai = $conn->prepare("
        SELECT insight_text
        FROM ai_insights
        WHERE insight_type = 'session'
          AND session_id = ?
        ORDER BY created_at DESC
        LIMIT 1
    ");
    $ai->bind_param("i", $session_id);
    $ai->execute();
    $aiRes = $ai->get_result()->fetch_assoc();

    if ($aiRes) {
        fputcsv($out, []);
        fputcsv($out, ['AI INSIGHT']);
        fputcsv($out, [preg_replace("/\r?\n/", ' ', $aiRes['insight_text'])]);
    }
}

fclose($out);
