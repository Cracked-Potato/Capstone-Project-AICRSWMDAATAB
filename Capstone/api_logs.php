<?php
session_start();
if (!isset($_SESSION['teacher_id'])) {
    echo json_encode([]);
    exit;
}

include 'db.php';

$teacher_id = $_SESSION['teacher_id'];
$session_id = $conn->real_escape_string($_GET['session_id'] ?? '');

if (!$session_id) {
    echo json_encode([]);
    exit;
}

/* Optional block filter */
$block_filter = '';
if (!empty($_GET['block'])) {
    $block = $conn->real_escape_string($_GET['block']);
    $block_filter = " AND s.block = '$block'";
}

/* MAIN QUERY */
$sql = "
SELECT 
    s.student_id,
    s.name,
    s.student_no,
    s.block,
    al.in_time,
    al.out_time,
    cs.start_time
FROM attendance_logs al
INNER JOIN students s 
    ON al.student_id = s.student_id
INNER JOIN class_sessions cs 
    ON al.session_id = cs.session_id
WHERE 
    al.session_id = '$session_id'
    " . ($_SESSION['role'] === 'admin' ? "" : "AND cs.teacher_id = '$teacher_id'") . "
    $block_filter
ORDER BY s.name ASC
";

$result = $conn->query($sql);

$data = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {

        /* ===== STATUS LOGIC (SINGLE SOURCE OF TRUTH) ===== */
        $status = 'Absent';

        if (!empty($row['out_time'])) {
            $status = 'Present';
        }
        elseif (!empty($row['in_time'])) {
            $status = 'Cutting';

            $sessionStart = strtotime($row['start_time']);
            $inTime = strtotime(
                date('Y-m-d', $sessionStart) . ' ' . $row['in_time']
            );

            // 15-minute grace period
            if ((($inTime - $sessionStart) / 60) > 15) {
                $status = 'Late';
            }
        }

        $row['final_status'] = $status;
        $data[] = $row;
    }
}

echo json_encode($data);
