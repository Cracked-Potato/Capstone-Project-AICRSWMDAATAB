<?php
session_start();
include 'db.php';

header('Content-Type: application/json');

$teacher_id = $_GET['teacher_id'] ?? $_SESSION['teacher_id'] ?? null;

if (!$teacher_id) {
    echo json_encode(["error" => "teacher_id required"]);
    exit;
}

$student = $_GET['student'] ?? '';
$year = $_GET['year'] ?? date('Y');

if (!$student) {
    echo json_encode([]);
    exit;
}

/* Resolve student safely */
$stmt = $conn->prepare("
    SELECT student_id, name, student_no
    FROM students
    WHERE name LIKE CONCAT('%', ?, '%')
       OR student_no LIKE CONCAT('%', ?, '%')
    LIMIT 1
");
$stmt->bind_param("ss", $student, $student);
$stmt->execute();
$stu = $stmt->get_result()->fetch_assoc();

if (!$stu) {
    echo json_encode([]);
    exit;
}

$student_id = $stu['student_id'];

/* Get distinct sessions for the year */
$stmt = $conn->prepare("
    SELECT DISTINCT
        cs.session_id,
        cs.start_time,
        cs.behavior_score,
        cs.behavior_state
    FROM class_sessions cs
    JOIN attendance_logs al ON al.session_id = cs.session_id
    WHERE al.student_id = ?
      AND YEAR(cs.start_time) = ?
      AND cs.teacher_id = ?
");
$stmt->bind_param("isi", $student_id, $year, $teacher_id);
$stmt->execute();
$sessions = $stmt->get_result();

$total = 0;
$present = $late = $absent = $cutting = 0;

$behavior_sum = 0;
$behavior_count = 0;
$behavior_dist = [
    "calm" => 0,
    "chaotic" => 0,
    "noisy" => 0
];

while ($s = $sessions->fetch_assoc()) {
    $total++;

    /* Get student log for this session */
    $log_stmt = $conn->prepare("
        SELECT in_time, out_time
        FROM attendance_logs
        WHERE student_id = ?
          AND session_id = ?
        LIMIT 1
    ");
    $log_stmt->bind_param("ii", $student_id, $s['session_id']);
    $log_stmt->execute();
    $log = $log_stmt->get_result()->fetch_assoc();

    if (!$log || !$log['in_time']) {
        $absent++;
    }
    elseif ($log['in_time'] && $log['out_time']) {
        $present++;
    }
    else {
        $diff = (strtotime($log['in_time']) - strtotime($s['start_time'])) / 60;

        if ($diff > 15) {
            $late++;
        } else {
            $cutting++;
        }
    }

    /* Behavior aggregation */
    if ($s['behavior_score'] !== null) {
        $behavior_sum += (int)$s['behavior_score'];
        $behavior_count++;
    }

    if (!empty($s['behavior_state'])) {
        $state = strtolower($s['behavior_state']);
        if (isset($behavior_dist[$state])) {
            $behavior_dist[$state]++;
        }
    }
}

$attendance_rate = $total
    ? round((($present + $late) / $total) * 100, 2)
    : 0;

$avg_behavior = $behavior_count
    ? round($behavior_sum / $behavior_count)
    : 0;

echo json_encode([
    "student_id" => $student_id,
    "student_name" => $stu['name'],
    "student_no" => $stu['student_no'],
    "total_sessions" => $total,
    "present" => $present,
    "late" => $late,
    "cutting" => $cutting,
    "absent" => $absent,
    "attendance_rate" => $attendance_rate,
    "avg_behavior_score" => $avg_behavior,
    "behavior_distribution" => $behavior_dist
]);
