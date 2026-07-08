<?php
session_start();
include 'db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['teacher_id'])) {
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

$teacher_id = $_SESSION['teacher_id'];
$session_id = $_POST['session_id'] ?? null;

if (!$session_id) {
    echo json_encode(["error" => "session_id required"]);
    exit;
}

/* Verify session ownership */
$check = $conn->prepare("
    SELECT start_time 
    FROM class_sessions 
    WHERE session_id = ? AND teacher_id = ?
");
$check->bind_param("ii", $session_id, $teacher_id);
$check->execute();
$session = $check->get_result()->fetch_assoc();

if (!$session) {
    echo json_encode(["error" => "Invalid session"]);
    exit;
}

$start_time = strtotime($session['start_time']);

/* Fetch logs */
$stmt = $conn->prepare("
    SELECT log_id, in_time, out_time
    FROM attendance_logs
    WHERE session_id = ?
");
$stmt->bind_param("i", $session_id);
$stmt->execute();
$logs = $stmt->get_result();

$summary = [
    "present" => 0,
    "late" => 0,
    "cutting" => 0,
    "absent" => 0
];

while ($log = $logs->fetch_assoc()) {
    $status = "absent";

    if ($log['in_time']) {
        $diff = (strtotime($log['in_time']) - $start_time) / 60;

        if ($log['out_time']) {
            $status = ($diff > 15) ? "late" : "present";
        } else {
            $status = "cutting";
        }
    }

    $summary[$status]++;

    $upd = $conn->prepare("
        UPDATE attendance_logs
        SET status = ?
        WHERE log_id = ?
    ");
    $upd->bind_param("si", $status, $log['log_id']);
    $upd->execute();
}

echo json_encode([
    "success" => true,
    "summary" => $summary
]);
