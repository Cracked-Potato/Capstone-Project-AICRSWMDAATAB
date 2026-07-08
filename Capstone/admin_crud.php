<?php
session_start();
include 'db.php';

/* ADMIN ACCESS ONLY */
if (!isset($_SESSION['teacher_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

/* =========================
   DELETE / DEACTIVATE TEACHER
   ========================= */
if (isset($_POST['delete_teacher'])) {

    $teacher_id = (int)$_POST['teacher_id'];

    // Check if teacher has sessions
    $check = $conn->query("
        SELECT COUNT(*) AS total 
        FROM class_sessions 
        WHERE teacher_id = $teacher_id
    ");

    $row = $check->fetch_assoc();

    if ($row['total'] > 0) {
        // Soft delete (deactivate)
        $conn->query("
            UPDATE teachers 
            SET is_active = 0 
            WHERE teacher_id = $teacher_id
        ");
    } else {
        // Hard delete (safe)
        $conn->query("
            DELETE FROM teachers 
            WHERE teacher_id = $teacher_id
        ");
    }

    header("Location: admin_panel.php");
    exit;
}

/* =========================
   DEACTIVATE TEACHER (MANUAL)
   ========================= */
if (isset($_POST['deactivate_teacher'])) {

    $id = (int)$_POST['teacher_id'];

    $conn->query("
        UPDATE teachers 
        SET is_active = 0 
        WHERE teacher_id = $id
    ");

    header("Location: admin_panel.php");
    exit;
}

/* =========================
   ACTIVATE TEACHER
   ========================= */
if (isset($_POST['activate_teacher'])) {

    $id = (int)$_POST['teacher_id'];

    $conn->query("
        UPDATE teachers 
        SET is_active = 1 
        WHERE teacher_id = $id
    ");

    header("Location: admin_panel.php");
    exit;
}

/* =========================
   CREATE STUDENT
   ========================= */
if (isset($_POST['add_student'])) {

    $no   = $conn->real_escape_string($_POST['student_no']);
    $name = $conn->real_escape_string($_POST['name']);
    $rfid = $conn->real_escape_string($_POST['rfid_uid']);

    $conn->query("
        INSERT INTO students (student_no, name, rfid_uid)
        VALUES ('$no', '$name', '$rfid')
    ");

    header("Location: admin_panel.php");
    exit;
}

/* =========================
   DELETE STUDENT
   ========================= */
if (isset($_POST['delete_student'])) {

    $id = (int)$_POST['student_id'];

    $conn->query("
        DELETE FROM students 
        WHERE student_id = $id
    ");

    header("Location: admin_panel.php");
    exit;
}
//edit handling
if (isset($_POST['save_teacher'])) {

    $id       = (int)($_POST['teacher_id'] ?? 0);
    $name     = $conn->real_escape_string($_POST['name']);
    $username = $conn->real_escape_string($_POST['username']);
    $role     = $conn->real_escape_string($_POST['role']);
    $rfid     = $conn->real_escape_string($_POST['rfid_uid'] ?? '');

    if ($id > 0) {
        // UPDATE teacher
        if (!empty($_POST['password'])) {
            $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);

            $conn->query("
                UPDATE teachers 
                SET name='$name',
                    username='$username',
                    rfid_uid='$rfid',
                    role='$role',
                    password='$hash'
                WHERE teacher_id=$id
            ");
        } else {
            $conn->query("
                UPDATE teachers 
                SET name='$name',
                    username='$username',
                    rfid_uid='$rfid',
                    role='$role'
                WHERE teacher_id=$id
            ");
        }
    } else {
        // CREATE teacher
        $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);

        $conn->query("
            INSERT INTO teachers (name, username, password, rfid_uid, role)
            VALUES ('$name', '$username', '$hash', '$rfid', '$role')
        ");
    }

    header("Location: admin_panel.php");
    exit;
}


if (isset($_POST['save_student'])) {

    $id    = (int)($_POST['student_id'] ?? 0);
    $no    = $conn->real_escape_string($_POST['student_no']);
    $name  = $conn->real_escape_string($_POST['name']);
    $rfid  = $conn->real_escape_string($_POST['rfid_uid']);
    $block = $conn->real_escape_string($_POST['block']);

    if ($id) {
        $conn->query("
            UPDATE students 
            SET student_no='$no',
                name='$name',
                rfid_uid='$rfid',
                block='$block'
            WHERE student_id=$id
        ");
    } else {
        $conn->query("
            INSERT INTO students (student_no, name, rfid_uid, block)
            VALUES ('$no','$name','$rfid','$block')
        ");
    }

    header("Location: admin_panel.php");
    exit;
}



/* FALLBACK */
header("Location: admin_panel.php");
exit;
