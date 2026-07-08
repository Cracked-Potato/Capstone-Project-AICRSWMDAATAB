<?php
session_start();
if(!isset($_SESSION['teacher_id'])){ echo json_encode(['success'=>false,'msg'=>'Not logged in']); exit; }
include 'db.php';
$teacher_id=$_SESSION['teacher_id'];
$action=$_POST['action']??$_GET['action']??'';

if($action==='fetch_students'){
    $session_id = $conn->real_escape_string($_GET['session_id'] ?? '');
    if(!$session_id){ echo json_encode([]); exit; }

    // Only students who do NOT have a log yet in this session
    $sql = "SELECT student_id, name, student_no 
            FROM students 
            WHERE student_id NOT IN (SELECT student_id FROM attendance_logs WHERE session_id='$session_id') 
            ORDER BY name ASC";

    $res = $conn->query($sql);
    $students = [];
    while($r = $res->fetch_assoc()) $students[] = $r;
    echo json_encode($students);
    exit;
}
$session_id=$conn->real_escape_string($_POST['session_id']??'');
$student_id=$conn->real_escape_string($_POST['student_id']??'');
$status=$conn->real_escape_string($_POST['status']??'Absent');
$in_time=$conn->real_escape_string($_POST['in_time']??null);
$out_time=$conn->real_escape_string($_POST['out_time']??null);

if(!$session_id || !$student_id){ echo json_encode(['success'=>false,'msg'=>'Missing session or student']); exit; }

if($action==='add'){
    $conn->query("INSERT INTO attendance_logs (session_id,student_id,status,in_time,out_time)
                  VALUES ('$session_id','$student_id','$status',".($in_time?"'$in_time'":"NULL").",".($out_time?"'$out_time'":"NULL").")");
    echo json_encode(['success'=>true,'msg'=>'Attendance added']); exit;
}

if($action==='edit'){
    $conn->query("UPDATE attendance_logs SET status='$status',in_time=".($in_time?"'$in_time'":"NULL").",out_time=".($out_time?"'$out_time'":"NULL")." 
                  WHERE session_id='$session_id' AND student_id='$student_id'");
    echo json_encode(['success'=>true,'msg'=>'Attendance updated']); exit;
}

if($action==='remove'){
    $conn->query("DELETE FROM attendance_logs WHERE session_id='$session_id' AND student_id='$student_id'");
    echo json_encode(['success'=>true,'msg'=>'Attendance removed']); exit;
}

echo json_encode(['success'=>false,'msg'=>'Invalid action']);
?>
