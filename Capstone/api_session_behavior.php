<?php
include 'db.php';
$session_id=$_GET['session_id'];

$q=$conn->query("SELECT behavior_state FROM class_sessions WHERE session_id='$session_id'");
$row=$q->fetch_assoc();

echo json_encode($row);
