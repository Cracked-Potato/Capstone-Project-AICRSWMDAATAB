<?php
session_start();
include 'db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['teacher_id'])) {
    echo json_encode(null);
    exit;
}

$type = $_GET['type'] ?? null;
$session_id = $_GET['session_id'] ?? null;

if ($type !== 'session' || !$session_id) {
    echo json_encode(null);
    exit;
}

$stmt = $conn->prepare("
    SELECT insight_text, insight_numbers
    FROM ai_insights
    WHERE insight_type = 'session'
      AND session_id = ?
    ORDER BY created_at DESC
    LIMIT 1
");

$stmt->bind_param("i", $session_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();

if (!$res) {
    echo json_encode(null);
    exit;
}

echo json_encode([
    "ai_summary" => $res['insight_text'],
    "numbers" => json_decode($res['insight_numbers'], true)
]);
