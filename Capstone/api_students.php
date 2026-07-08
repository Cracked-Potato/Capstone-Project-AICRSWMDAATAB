<?php
include 'db.php';

$res = $conn->query("
    SELECT student_id, name, student_no, block
    FROM students
    ORDER BY name
");

$rows = [];
while($r = $res->fetch_assoc()){
    $rows[] = $r;
}

echo json_encode($rows);
