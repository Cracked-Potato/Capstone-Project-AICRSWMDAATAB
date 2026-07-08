<?php
session_start();
include 'db.php';

header('Content-Type: application/json');

if (!isset($_GET['session_id'])) {
    echo json_encode([
        "success" => false,
        "error" => "Missing session_id"
    ]);
    exit;
}

$session_id = intval($_GET['session_id']);

$q = $conn->query("
    SELECT end_time, behavior_score, behavior_state
    FROM class_sessions
    WHERE session_id = $session_id
    LIMIT 1
");

if (!$q || $q->num_rows === 0) {
    echo json_encode([
        "success" => false,
        "error" => "Session not found"
    ]);
    exit;
}

$row = $q->fetch_assoc();

echo json_encode([
    "success" => true,
    "ended" => !empty($row['end_time']),
    "finalized" => !is_null($row['behavior_state']),
    "behavior_state" => $row['behavior_state'],
    "behavior_score" => $row['behavior_score']
]);
exit;
