<?php
session_start();
include 'db.php';

/* ADMIN ACCESS ONLY */
if (!isset($_SESSION['teacher_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}
$query = $_GET;
unset($query['session_id']);
$base_query = http_build_query($query);
$qs = $base_query ? $base_query . '&' : '';
/* DASHBOARD STATS */
$stats = $conn->query("
    SELECT
        (SELECT COUNT(*) FROM teachers) AS total_teachers,
        (SELECT COUNT(*) FROM teachers WHERE is_active = 1) AS active_teachers,
        (SELECT COUNT(*) FROM students) AS total_students
")->fetch_assoc();

/* FETCH DATA */
$teachers = $conn->query("
    SELECT
        t.teacher_id,
        t.name,
        t.username,
        t.rfid_uid,
        t.role,
        t.is_active,
        COUNT(cs.session_id) AS session_count
    FROM teachers t
    LEFT JOIN class_sessions cs ON t.teacher_id = cs.teacher_id
    GROUP BY t.teacher_id
    ORDER BY t.name
");


$students = $conn->query("
    SELECT student_id, student_no, name, rfid_uid, block
    FROM students
    ORDER BY block, name
");

$where = [];
/* TEACHER FILTER LIST (FOR SESSIONS TAB) */
$teacher_search = $_GET['teacher'] ?? '';

if (!empty($teacher_search)) {
    $tname = $conn->real_escape_string($teacher_search);
    $where[] = "t.name LIKE '%$tname%'";
}




if (!empty($_GET['from']) && !empty($_GET['to'])) {
    $from = $conn->real_escape_string($_GET['from']);
    $to   = $conn->real_escape_string($_GET['to']);
    $where[] = "DATE(cs.start_time) BETWEEN '$from' AND '$to'";
}


$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';


$sessions = $conn->query("
    SELECT
        cs.session_id,
        cs.start_time,
        cs.end_time,
        cs.behavior_state,
        DATE(cs.start_time) AS session_date,
        t.name AS teacher_name
    FROM class_sessions cs
    JOIN teachers t ON cs.teacher_id = t.teacher_id
   $where_sql
    ORDER BY cs.start_time DESC
");

$selected_session_id = isset($_GET['session_id'])
    ? (int)$_GET['session_id']
    : null;

$attendance = null;

if ($selected_session_id) {
    $attendance = $conn->query("
        SELECT
            s.student_no,
            s.name,
            al.in_time,
            al.out_time,
            al.status
        FROM attendance_logs al
        JOIN students s ON al.student_id = s.student_id
        WHERE al.session_id = $selected_session_id
        ORDER BY s.name
    ");
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Control Panel</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    background: linear-gradient(135deg, #0a0f1e 0%, #1a1f2e 100%);
    color: #e5e7eb;
    min-height: 100vh;
    line-height: 1.6;
}

.header {
    padding: 24px 40px;
    background: rgba(17, 24, 39, 0.95);
    backdrop-filter: blur(10px);
    border-bottom: 1px solid #374151;
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: sticky;
    top: 0;
    z-index: 100;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.3);
}

.header h1 {
    font-size: 24px;
    font-weight: 700;
    background: linear-gradient(135deg, #60a5fa 0%, #a78bfa 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    letter-spacing: -0.5px;
}

.logout {
    color: #f87171;
    text-decoration: none;
    font-weight: 600;
    padding: 10px 20px;
    border-radius: 8px;
    transition: all 0.2s;
    font-size: 14px;
}

.logout:hover {
    background: rgba(248, 113, 113, 0.1);
    transform: translateY(-1px);
}

.content {
    padding: 0 40px 40px;
    max-width: 1600px;
    margin: 0 auto;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 20px;
    margin: 30px 0;
}

.stat-card {
    background: linear-gradient(135deg, #111827 0%, #1f2937 100%);
    border-radius: 16px;
    padding: 28px;
    border: 1px solid #374151;
    transition: all 0.3s;
    position: relative;
    overflow: hidden;
}

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, #60a5fa, #a78bfa);
    opacity: 0;
    transition: opacity 0.3s;
}

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 24px rgba(0, 0, 0, 0.4);
    border-color: #4b5563;
}

.stat-card:hover::before {
    opacity: 1;
}

.stat-card h4 {
    color: #9ca3af;
    font-size: 13px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 12px;
}

.stat-card h2 {
    font-size: 36px;
    font-weight: 700;
    color: #ffffff;
    letter-spacing: -1px;
}

.tabs {
    display: flex;
    gap: 8px;
    padding: 0 40px;
    margin-bottom: 30px;
    border-bottom: 2px solid #374151;
}

.tab {
    padding: 14px 24px;
    background: transparent;
    border: none;
    cursor: pointer;
    font-weight: 600;
    font-size: 14px;
    color: #9ca3af;
    border-radius: 8px 8px 0 0;
    transition: all 0.2s;
    position: relative;
}

.tab::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    right: 0;
    height: 2px;
    background: linear-gradient(90deg, #60a5fa, #a78bfa);
    transform: scaleX(0);
    transition: transform 0.3s;
}

.tab:hover {
    color: #e5e7eb;
    background: rgba(55, 65, 81, 0.3);
}

.tab.active {
    color: #ffffff;
    background: rgba(96, 165, 250, 0.1);
}

.tab.active::after {
    transform: scaleX(1);
}

.card {
    background: #111827;
    border-radius: 16px;
    padding: 28px;
    margin-top: 20px;
    border: 1px solid #374151;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.2);
}

.card h3 {
    font-size: 22px;
    font-weight: 700;
    margin-bottom: 24px;
    color: #ffffff;
}

.card h4 {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 16px;
    color: #e5e7eb;
}

.top-actions {
    display: flex;
    gap: 12px;
    align-items: center;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.search {
    padding: 10px 16px;
    border-radius: 10px;
    border: 1px solid #374151;
    background: #1f2937;
    color: #e5e7eb;
    font-size: 14px;
    font-family: 'Inter', sans-serif;
    transition: all 0.2s;
    min-width: 220px;
}

.search:focus {
    outline: none;
    border-color: #60a5fa;
    box-shadow: 0 0 0 3px rgba(96, 165, 250, 0.1);
}

.search::placeholder {
    color: #6b7280;
}

.add-btn {
    background: linear-gradient(135deg, #60a5fa 0%, #a78bfa 100%);
    color: white;
    font-weight: 600;
    padding: 10px 20px;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    font-size: 14px;
    transition: all 0.2s;
    box-shadow: 0 2px 4px rgba(96, 165, 250, 0.3);
}

.add-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(96, 165, 250, 0.4);
}

.action-btn {
    background: #374151;
    color: #e5e7eb;
    font-weight: 500;
    padding: 8px 14px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 13px;
    transition: all 0.2s;
    font-family: 'Inter', sans-serif;
}

.action-btn:hover {
    background: #4b5563;
    transform: translateY(-1px);
}

.danger {
    background: #991b1b;
    color: #fff;
    font-weight: 500;
    padding: 8px 14px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 13px;
    transition: all 0.2s;
}

.danger:hover {
    background: #b91c1c;
    transform: translateY(-1px);
}

table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 14px;
}

thead tr {
    background: #1f2937;
}

th {
    padding: 14px 16px;
    text-align: left;
    color: #60a5fa;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 12px;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #374151;
}

th:first-child {
    border-radius: 10px 0 0 0;
}

th:last-child {
    border-radius: 0 10px 0 0;
}

td {
    padding: 14px 16px;
    border-bottom: 1px solid #374151;
    color: #d1d5db;
}

tbody tr {
    transition: all 0.2s;
}

tbody tr:hover {
    background: rgba(55, 65, 81, 0.3);
}

tbody tr:last-child td:first-child {
    border-radius: 0 0 0 10px;
}

tbody tr:last-child td:last-child {
    border-radius: 0 0 10px 0;
}

.status-active {
    color: #34d399;
    font-weight: 600;
}

.status-off {
    color: #f87171;
    font-weight: 600;
}

.hidden {
    display: none;
}

.modal {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.75);
    backdrop-filter: blur(4px);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 1000;
    animation: fadeIn 0.2s;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.modal.show {
    display: flex;
}

.modal-content {
    background: linear-gradient(135deg, #111827 0%, #1f2937 100%);
    padding: 32px;
    border-radius: 20px;
    width: 420px;
    max-width: 90%;
    border: 1px solid #374151;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
    animation: slideUp 0.3s;
}

@keyframes slideUp {
    from {
        transform: translateY(20px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.modal-content h3 {
    margin: 0 0 24px 0;
    font-size: 22px;
    font-weight: 700;
    color: #ffffff;
}

.modal-content input,
.modal-content select {
    width: 100%;
    padding: 12px 16px;
    margin-bottom: 14px;
    border-radius: 10px;
    border: 1px solid #374151;
    background: #1f2937;
    color: #e5e7eb;
    font-size: 14px;
    font-family: 'Inter', sans-serif;
    transition: all 0.2s;
}

.modal-content input:focus,
.modal-content select:focus {
    outline: none;
    border-color: #60a5fa;
    box-shadow: 0 0 0 3px rgba(96, 165, 250, 0.1);
}

.modal-content button {
    width: 100%;
    padding: 12px;
    margin-top: 8px;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    font-weight: 600;
    font-size: 14px;
    transition: all 0.2s;
    font-family: 'Inter', sans-serif;
}

.modal-content button[name] {
    background: linear-gradient(135deg, #60a5fa 0%, #a78bfa 100%);
    color: white;
}

.modal-content button[name]:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(96, 165, 250, 0.4);
}

.modal-content button[type="button"] {
    background: #374151;
    color: #e5e7eb;
}

.modal-content button[type="button"]:hover {
    background: #4b5563;
}

.scroll-box {
    max-height: 480px;
    overflow-y: auto;
    border-radius: 12px;
}

.scroll-box::-webkit-scrollbar {
    width: 8px;
}

.scroll-box::-webkit-scrollbar-track {
    background: #1f2937;
    border-radius: 10px;
}

.scroll-box::-webkit-scrollbar-thumb {
    background: #374151;
    border-radius: 10px;
}

.scroll-box::-webkit-scrollbar-thumb:hover {
    background: #4b5563;
}

.session-row {
    cursor: pointer;
}

.session-row:hover {
    background: rgba(96, 165, 250, 0.1) !important;
}

.session-row.active {
    background: rgba(96, 165, 250, 0.2) !important;
    border-left: 3px solid #60a5fa;
}

.date-filter {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.date-filter label {
    font-size: 12px;
    color: #9ca3af;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.two-panel {
    display: grid;
    grid-template-columns: 1fr 1.2fr;
    gap: 20px;
}

@media (max-width: 1024px) {
    .two-panel {
        grid-template-columns: 1fr;
    }
}

form[method="get"] {
    margin-bottom: 20px;
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

td button,
td form {
    margin-right: 6px;
}

.tab-content {
    animation: fadeInContent 0.3s;
}

@keyframes fadeInContent {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>
</head>

<body>

<div class="header">
    <h1>Admin Control Panel</h1>
    <a class="logout" href="logout.php">Logout</a>
</div>

<div class="content">
    <div class="stats-grid">
        <div class="stat-card">
            <h4>Total Teachers</h4>
            <h2><?= $stats['total_teachers'] ?></h2>
        </div>
        <div class="stat-card">
            <h4>Active Teachers</h4>
            <h2><?= $stats['active_teachers'] ?></h2>
        </div>
        <div class="stat-card">
            <h4>Total Students</h4>
            <h2><?= $stats['total_students'] ?></h2>
        </div>
    </div>
</div>

<div class="tabs">
    <div class="tab active" onclick="showTab('teachers', this)">Teachers</div>
    <div class="tab" onclick="showTab('students', this)">Students</div>
    <div class="tab" onclick="showTab('sessions', this)">Sessions</div>
</div>

<div id="teachers" class="tab-content content">
    <div class="card">
        <h3>Teacher Management</h3>

        <div class="top-actions">
            <input class="search" onkeyup="filterTable(this,'teacherTable')" placeholder="Search teacher...">
            <button class="add-btn" onclick="openTeacherModal()">+ Add Teacher</button>
        </div>

        <div class="scroll-box">
            <table id="teacherTable">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Username</th>
                        <th>RFID</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($t=$teachers->fetch_assoc()): ?>
                    <tr>
                        <td><?= $t['name'] ?></td>
                        <td><?= $t['username'] ?></td>
                        <td><?= $t['rfid_uid'] ?: '—' ?></td>
                        <td><?= ucfirst($t['role']) ?></td>
                        <td class="<?= $t['is_active']?'status-active':'status-off' ?>">
                            <?= $t['is_active']?'Active':'Deactivated' ?>
                        </td>
                        <td>
                          <button class="action-btn"
        onclick='editTeacher(<?= json_encode($t) ?>)'>
        Edit
    </button>

    <?php if ($t['session_count'] == 0): ?>
        <!-- No sessions → allow DELETE -->
        <form method="post" action="admin_crud.php" style="display:inline">
            <input type="hidden" name="teacher_id" value="<?= $t['teacher_id'] ?>">
            <button name="delete_teacher" class="danger">
                Delete
            </button>
        </form>

    <?php elseif ($t['is_active']): ?>
        <!-- Has sessions → suggest DEACTIVATE -->
        <form method="post" action="admin_crud.php" style="display:inline">
            <input type="hidden" name="teacher_id" value="<?= $t['teacher_id'] ?>">
            <button name="deactivate_teacher" class="danger">
                Deactivate
            </button>
        </form>

    <?php else: ?>
        <!-- Already deactivated → allow ACTIVATE -->
        <form method="post" action="admin_crud.php" style="display:inline">
            <input type="hidden" name="teacher_id" value="<?= $t['teacher_id'] ?>">
            <button name="activate_teacher" class="action-btn">
                Activate
            </button>
        </form>
    <?php endif; ?>
</td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="students" class="tab-content content hidden">
    <div class="card">
        <h3>Student Management</h3>

        <div class="top-actions">
            <input class="search" onkeyup="filterTable(this,'studentTable')" placeholder="Search student...">
            <select class="search" onchange="filterByBlock(this)">
                <option value="">All Blocks</option>
                <?php
                $blocks = $conn->query("SELECT DISTINCT block FROM students ORDER BY block");
                while($b = $blocks->fetch_assoc()):
                ?>
                    <option value="<?= $b['block'] ?>"><?= $b['block'] ?></option>
                <?php endwhile; ?>
            </select>
            <button class="add-btn" onclick="openStudentModal()">+ Add Student</button>
        </div>

        <div class="scroll-box">
            <table id="studentTable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Name</th>
                        <th>Block</th>
                        <th>RFID</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($s=$students->fetch_assoc()): ?>
                    <tr>
                        <td><?= $s['student_no'] ?></td>
                        <td><?= $s['name'] ?></td>
                        <td><?= $s['block'] ?></td>
                        <td><?= $s['rfid_uid'] ?></td>
                        <td>
                            <button class="action-btn" onclick='editStudent(<?= json_encode($s) ?>)'>Edit</button>
                            <form method="post" action="admin_crud.php" style="display:inline">
                                <input type="hidden" name="student_id" value="<?= $s['student_id'] ?>">
                                <button name="delete_student" class="danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="sessions" class="tab-content content hidden">
    <div class="card">
        <h3>Class Sessions Overview</h3>
        <form method="get" action="#sessions">
            <div class="date-filter">
                <label>From</label>
                <input type="date" name="from" class="search" value="<?= $_GET['from'] ?? '' ?>">
            </div>
            <div class="date-filter">
                <label>To</label>
                <input type="date" name="to" class="search" value="<?= $_GET['to'] ?? '' ?>">
            </div>
            <input
                type="text"
                name="teacher"
                class="search"
                placeholder="Search teacher name..."
                value="<?= htmlspecialchars($_GET['teacher'] ?? '') ?>"
            >
            <button class="add-btn">Filter</button>
            <a href="?teacher=&from=&to=#sessions" class="action-btn" style="text-decoration: none; display: inline-block;">Clear</a>
        </form>

        <div class="two-panel">
            <div class="card" style="margin-top: 0;">
                <h4>Sessions</h4>
                <div class="scroll-box">
                    <table>
                        <thead>
                            <tr>
                                <th>Teacher</th>
                                <th>Date</th>
                                <th>Start</th>
                                <th>End</th>
                                <th>Behavior</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($c = $sessions->fetch_assoc()): ?>
                            <tr
                                class="session-row <?= $selected_session_id == $c['session_id'] ? 'active' : '' ?>"
                                onclick="window.location='?<?= $qs ?>session_id=<?= $c['session_id'] ?>#sessions'"

                            >
                                <td><?= htmlspecialchars($c['teacher_name']) ?></td>
                                <td><?= $c['session_date'] ?></td>
                                <td><?= date('h:i A', strtotime($c['start_time'])) ?></td>
                                <td><?= $c['end_time'] ? date('h:i A', strtotime($c['end_time'])) : 'Ongoing' ?></td>
                                <td><?= ucfirst($c['behavior_state'] ?? 'N/A') ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card" style="margin-top: 0;">
                <h4>Attendance Logs</h4>
                <div class="scroll-box">
                    <?php if (!$selected_session_id): ?>
                        <p style="opacity:.6; padding: 20px; text-align: center;">Select a session to view attendance</p>
                    <?php elseif ($attendance && $attendance->num_rows > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Student No</th>
                                    <th>Name</th>
                                    <th>IN</th>
                                    <th>OUT</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($a = $attendance->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $a['student_no'] ?></td>
                                    <td><?= htmlspecialchars($a['name']) ?></td>
                                    <td><?= date('h:i A', strtotime($a['in_time'])) ?></td>
                                    <td><?= $a['out_time'] ? date('h:i A', strtotime($a['out_time'])) : '—' ?></td>
                                    <td><?= ucfirst($a['status']) ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p style="padding: 20px; text-align: center;">No attendance records found.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="teacherModal" class="modal">
    <div class="modal-content">
        <h3 id="teacherTitle">Add Teacher</h3>
        <form method="post" action="admin_crud.php">
            <input type="hidden" name="teacher_id" id="t_id">
            <input type="text" name="name" id="t_name" placeholder="Name" required>
            <input type="text" name="username" id="t_username" placeholder="Username" required>
            <input type="text" name="rfid_uid" id="t_rfid" placeholder="RFID UID">
            <input type="password" name="password" id="t_pass" placeholder="Password">
            <select name="role" id="t_role">
                <option value="teacher">Teacher</option>
                <option value="admin">Admin</option>
            </select>
            <button name="save_teacher">Save</button>
            <button type="button" onclick="closeModal()">Cancel</button>
        </form>
    </div>
</div>

<div id="studentModal" class="modal">
    <div class="modal-content">
        <h3 id="studentTitle">Add Student</h3>
        <form method="post" action="admin_crud.php">
            <input type="hidden" name="student_id" id="s_id">
            <input type="text" name="student_no" id="s_no" placeholder="Student No" required>
            <input type="text" name="name" id="s_name" placeholder="Name" required>
            <input type="text" name="block" id="s_block" placeholder="Block / Section (e.g. BSIT4D,BSIT3A)" required>
            <input type="text" name="rfid_uid" id="s_rfid" placeholder="RFID UID" required>
            <button name="save_student">Save</button>
            <button type="button" onclick="closeModal()">Cancel</button>
        </form>
    </div>
</div>

<script>
function filterTable(input,id){
    let f=input.value.toLowerCase();
    document.querySelectorAll(`#${id} tbody tr`).forEach((r,i)=>{
        r.style.display=r.innerText.toLowerCase().includes(f)?'':'none';
    });
}

function openTeacherModal(){
    document.getElementById('teacherModal').classList.add('show');
    document.getElementById('teacherTitle').innerText='Add Teacher';
    document.querySelector('#teacherModal form').reset();
}

function editTeacher(t){
    openTeacherModal();
    teacherTitle.innerText='Edit Teacher';
    t_id.value = t.teacher_id;
    t_name.value = t.name;
    t_username.value = t.username;
    t_rfid.value = t.rfid_uid ?? '';
    t_role.value = t.role;
}

function openStudentModal(){
    document.getElementById('studentModal').classList.add('show');
    document.getElementById('studentTitle').innerText='Add Student';
    document.querySelector('#studentModal form').reset();
}

function editStudent(s){
    openStudentModal();
    studentTitle.innerText='Edit Student';
    s_id.value=s.student_id;
    s_no.value=s.student_no;
    s_name.value=s.name;
    s_rfid.value = s.rfid_uid;
    s_block.value = s.block;
}

function closeModal(){
    document.querySelectorAll('.modal').forEach(m=>m.classList.remove('show'));
}

function filterByBlock(select){
    let block = select.value.toLowerCase();
    document.querySelectorAll("#studentTable tbody tr").forEach((row,i)=>{
        let cell = row.children[2].innerText.toLowerCase();
        row.style.display = (!block || cell === block) ? '' : 'none';
    });
}

function showTab(tabId, el) {
    document.querySelectorAll('.tab-content').forEach(c => {
        c.classList.add('hidden');
    });

    document.querySelectorAll('.tab').forEach(t => {
        t.classList.remove('active');
    });

    document.getElementById(tabId).classList.remove('hidden');
    el.classList.add('active');
}

document.addEventListener("DOMContentLoaded", () => {
    const hash = window.location.hash.replace('#','');

    if (hash && document.getElementById(hash)) {
        const tabBtn = document.querySelector(`.tab[onclick*="${hash}"]`);
        showTab(hash, tabBtn || document.querySelector('.tab'));
    } else {
        showTab('teachers', document.querySelector('.tab'));
    }
});

function toggleAttendance(id) {
    const row = document.getElementById('att-' + id);
    row.classList.toggle('hidden');
}

document.addEventListener("DOMContentLoaded", () => {
    const params = new URLSearchParams(window.location.search);
    const sessionId = params.get('session_id');

    if (sessionId) {
        fetch(`api_session_summary.php?session_id=${sessionId}`)
            .then(r => r.json())
            .then(() => {
                if (!sessionStorage.getItem('session_finalized')) {
                    sessionStorage.setItem('session_finalized', '1');
                    location.reload();
                }
            })
            .catch(err => console.error('Session finalize error', err));
    } else {
        sessionStorage.removeItem('session_finalized');
    }
});
</script>

</body>
</html>
