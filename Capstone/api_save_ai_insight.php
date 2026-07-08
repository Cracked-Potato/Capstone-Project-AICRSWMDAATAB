<?php
session_start();
include 'db.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

$type = $_POST['type'] ?? null;
$session_id = $_POST['session_id'] ?? null;
$student_id = $_POST['student_id'] ?? null;
$text = $_POST['insight_text'] ?? null;
$numbers = $_POST['insight_numbers'] ?? null;

if (!$type || !$text) {
    echo "Missing required fields";
    exit;
}

$stmt = $conn->prepare("
    INSERT INTO ai_insights
        (insight_type, session_id, student_id, insight_text, insight_numbers)
    VALUES (?, ?, ?, ?, ?)
");

$stmt->bind_param(
    "siiss",
    $type,
    $session_id,
    $student_id,
    $text,
    $numbers
);

if ($stmt->execute()) {
    echo "AI insight saved";
} else {
    echo "DB error: " . $stmt->error;
}
