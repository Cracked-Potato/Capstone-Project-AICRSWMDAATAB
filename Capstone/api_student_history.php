<?php
session_start();
if (!isset($_SESSION['teacher_id'])) {
    echo json_encode([]);
    exit;
}
include 'db.php';

$teacher_id = $_SESSION['teacher_id'];

$student = $conn->real_escape_string($_GET['student'] ?? '');
$year    = $conn->real_escape_string($_GET['year'] ?? date('Y'));

if (!$student) {
    echo json_encode([]);
    exit;
}

$sql = "
SELECT 
    s.name,
    s.student_no,
    cs.start_time,
    al.in_time,
    al.out_time
FROM attendance_logs al
JOIN students s ON s.student_id = al.student_id
JOIN class_sessions cs ON cs.session_id = al.session_id
WHERE 
    cs.teacher_id = '$teacher_id'
    AND YEAR(cs.start_time) = '$year'
    AND (
        s.name LIKE '%$student%'
        OR s.student_no LIKE '%$student%'
    )
ORDER BY cs.start_time ASC
";

$res = $conn->query($sql);

$data = [];
while ($row = $res->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode($data);
