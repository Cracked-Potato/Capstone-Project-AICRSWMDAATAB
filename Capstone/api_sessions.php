<?php
session_start();
include 'db.php';

if (!isset($_SESSION['teacher_id'])) {
    echo json_encode([]);
    exit;
}

$teacher_id = $conn->real_escape_string($_SESSION['teacher_id']);

$where = "WHERE cs.teacher_id = '$teacher_id'";

/* WEEK FILTER (ISO-safe) */
if (!empty($_GET['week'])) {
    [$year, $week] = explode('-W', $_GET['week']);
    $dt = new DateTime();
    $dt->setISODate((int)$year, (int)$week);
    $start = $dt->format('Y-m-d');
    $end   = $dt->modify('+6 days')->format('Y-m-d');

    $where .= " AND DATE(cs.start_time) BETWEEN '$start' AND '$end'";
}

/* DATE FILTER */
if (!empty($_GET['date'])) {
    $date = $conn->real_escape_string($_GET['date']);
    $where .= " AND DATE(cs.start_time) = '$date'";
}

/* BLOCK FILTER (students table + teacher ownership) */
if (!empty($_GET['block'])) {
    $block = $conn->real_escape_string($_GET['block']);
    $where .= " AND cs.session_id IN (
        SELECT DISTINCT al.session_id
        FROM attendance_logs al
        JOIN students s ON s.student_id = al.student_id
        JOIN class_sessions cs2 ON cs2.session_id = al.session_id
        WHERE s.block = '$block'
          AND cs2.teacher_id = '$teacher_id'
    )";
}

$sql = " SELECT cs.session_id, cs.start_time, cs.end_time, cs.behavior_state FROM class_sessions cs $where ORDER BY cs.start_time DESC ";
$res = $conn->query($sql);

$sessions = [];
while ($row = $res->fetch_assoc()) {
    $sessions[] = $row;
}

echo json_encode($sessions);
