<?php
require 'db.php';

$student = $_GET['student'] ?? null;
$year = $_GET['year'] ?? date('Y');
$include_ai = $_GET['include_ai'] ?? 1;

if (!$student) die('No student selected');

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=student_$student.xls");

/* ===== HEADER ===== */
echo "Student Name\tStudent No\tBlock\tDate\tIN\tOUT\tStatus\n";

/* ===== DATA ===== */
$q = $conn->prepare("
    SELECT 
        s.name,
        s.student_no,
        s.block,
        cs.start_time,
        a.in_time,
        a.out_time,
        a.status
    FROM attendance_logs a
    JOIN class_sessions cs ON a.session_id = cs.session_id
    JOIN students s ON a.student_id = s.student_id
    WHERE s.student_no = ?
      AND YEAR(cs.start_time) = ?
    ORDER BY cs.start_time
");

$q->bind_param("si", $student, $year);
$q->execute();
$res = $q->get_result();

while ($r = $res->fetch_assoc()) {
    $date = date('Y-m-d', strtotime($r['start_time']));

    echo
        "{$r['name']}\t" .
        "{$r['student_no']}\t" .
        "{$r['block']}\t" .
        "$date\t" .
        "{$r['in_time']}\t" .
        "{$r['out_time']}\t" .
        "{$r['status']}\n";
}

/* ================= AI INSIGHT ================= */
if ($include_ai) {
    $ai = $conn->prepare("
        SELECT insight_text
        FROM ai_insights
        WHERE insight_type = 'student'
          AND student_id = (
              SELECT student_id FROM students WHERE student_no = ?
          )
        ORDER BY created_at DESC
        LIMIT 1
    ");

    $ai->bind_param("s", $student);
    $ai->execute();
    $aiRes = $ai->get_result()->fetch_assoc();

    if ($aiRes) {
        echo "\nAI INSIGHT\n";
        echo preg_replace("/\r?\n/", "\n", $aiRes['insight_text']);
    }
}
