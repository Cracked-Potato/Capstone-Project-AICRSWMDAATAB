
<?php
 session_start();
include 'db.php';

$teacher_id = $_GET['teacher_id'] ?? $_SESSION['teacher_id'] ?? null;

if (!$teacher_id) {
    echo json_encode(["error" => "teacher_id required"]);
    exit;
}

$session_id = $_GET['session_id'] ?? '';

if (!$session_id) {
    echo json_encode([]);
    exit;
}

/* Get session start time */
$session_q = $conn->query("
    SELECT start_time, behavior_score, behavior_state
    FROM class_sessions
    WHERE session_id='$session_id'
    AND teacher_id='$teacher_id'
");

$session = $session_q->fetch_assoc();
if (!$session) {
    echo json_encode([]);
    exit;
}

$start_time = $session['start_time'];

/* Get attendance logs */
$res = $conn->query("
    SELECT in_time, out_time
    FROM attendance_logs
    WHERE session_id='$session_id'
");

$total = 0;
$present = $late = $absent = $cutting = 0;

while ($r = $res->fetch_assoc()) {
    $total++;

    if ($r['out_time']) {
        $present++;
    } elseif ($r['in_time']) {
        $in = strtotime($r['in_time']);
        $start = strtotime($start_time);
        $diff = ($in - $start) / 60;

        if ($diff > 15) {
            $late++;
        } else {
            $cutting++;
        }
    } else {
        $absent++;
    }
}

$attendance_rate = $total
    ? round((($present + $late) / $total) * 100, 2)
    : 0;

echo json_encode([
    "total_students"  => $total,
    "present"         => $present,
    "late"            => $late,
    "absent"          => $absent,
    "cutting"         => $cutting,
    "attendance_rate" => $attendance_rate,
    "behavior_score"  => (int)$session['behavior_score'],
    "behavior_state"  => $session['behavior_state']
]);
