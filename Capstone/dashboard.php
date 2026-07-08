<?php
session_start();
if (!isset($_SESSION['teacher_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: login.php");
    exit;
}

include 'db.php';
$teacher_id = $_SESSION['teacher_id'];

// Fetch blocks
$blocks_res = $conn->query("SELECT DISTINCT block FROM students");
$blocks = [];
while($row = $blocks_res->fetch_assoc()) $blocks[] = $row['block'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>RFID Attendance Dashboard</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root {
    --bg-primary: #0a0f1e;
    --bg-secondary: #111827;
    --bg-tertiary: #1f2937;
    --bg-elevated: #374151;
    --text-primary: #f9fafb;
    --text-secondary: #d1d5db;
    --text-muted: #9ca3af;
    --accent-primary: #0ea5e9;
    --accent-primary-hover: #0284c7;
    --accent-success: #10b981;
    --accent-warning: #f59e0b;
    --accent-danger: #ef4444;
    --border-subtle: rgba(75, 85, 99, 0.3);
    --border-medium: rgba(75, 85, 99, 0.5);
    --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.3);
    --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.4);
    --shadow-lg: 0 10px 40px rgba(0, 0, 0, 0.5);
    --shadow-xl: 0 20px 60px rgba(0, 0, 0, 0.6);
    --radius: 12px;
    --radius-sm: 8px;
    --radius-lg: 16px;
    --radius-xl: 20px;
    --transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    background: linear-gradient(135deg, #0a0f1e 0%, #1a1f2e 100%);
    color: var(--text-primary);
    min-height: 100vh;
    line-height: 1.6;
    overflow-x: hidden;
}

body::before {
    content: '';
    position: fixed;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle at 30% 50%, rgba(14, 165, 233, 0.08) 0%, transparent 50%),
                radial-gradient(circle at 70% 80%, rgba(6, 182, 212, 0.06) 0%, transparent 50%);
    pointer-events: none;
    z-index: 0;
    animation: subtleFloat 20s ease-in-out infinite;
}

@keyframes subtleFloat {
    0%, 100% { transform: translate(0, 0) rotate(0deg); }
    33% { transform: translate(30px, -30px) rotate(1deg); }
    66% { transform: translate(-20px, 20px) rotate(-1deg); }
}

.container {
    max-width: 1400px;
    margin: 0 auto;
    padding: 32px;
    position: relative;
    z-index: 1;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 40px;
    padding-bottom: 24px;
    border-bottom: 1px solid var(--border-subtle);
    animation: slideDown 0.6s ease-out;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.header h1 {
    font-size: 2.25rem;
    font-weight: 800;
    background: linear-gradient(135deg, #ffffff 0%, #0ea5e9 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    letter-spacing: -0.03em;
    display: flex;
    align-items: center;
    gap: 12px;
}

.header-user {
    display: flex;
    align-items: center;
    gap: 20px;
}

.header-user span {
    color: var(--text-secondary);
    font-size: 0.95rem;
    font-weight: 500;
}

.header-user a {
    color: var(--text-primary);
    text-decoration: none;
    font-weight: 600;
    padding: 10px 24px;
    border-radius: var(--radius);
    background: var(--bg-tertiary);
    border: 1px solid var(--border-medium);
    transition: var(--transition);
    font-size: 0.9rem;
}

.header-user a:hover {
    background: var(--accent-danger);
    border-color: var(--accent-danger);
    transform: translateY(-2px);
    box-shadow: 0 8px 16px rgba(239, 68, 68, 0.3);
}

.card {
    background: rgba(31, 41, 55, 0.6);
    backdrop-filter: blur(20px);
    border-radius: var(--radius-lg);
    padding: 28px;
    margin-bottom: 24px;
    box-shadow: var(--shadow-md);
    border: 1px solid var(--border-subtle);
    transition: var(--transition);
    animation: fadeInUp 0.5s ease-out backwards;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.card:hover {
    border-color: var(--border-medium);
    box-shadow: var(--shadow-lg);
}

.card:nth-child(2) { animation-delay: 0.1s; }
.card:nth-child(3) { animation-delay: 0.2s; }
.card:nth-child(4) { animation-delay: 0.3s; }
.card:nth-child(5) { animation-delay: 0.4s; }

.tabs-container {
    display: flex;
    gap: 8px;
    padding: 6px;
    background: var(--bg-secondary);
    border-radius: var(--radius);
    width: fit-content;
    border: 1px solid var(--border-subtle);
}

.tab-btn {
    padding: 12px 28px;
    border: none;
    border-radius: var(--radius-sm);
    cursor: pointer;
    background: transparent;
    color: var(--text-muted);
    font-weight: 600;
    font-size: 0.95rem;
    transition: var(--transition);
    display: flex;
    align-items: center;
    gap: 8px;
    position: relative;
}

.tab-btn::before {
    content: '';
    position: absolute;
    inset: 0;
    border-radius: var(--radius-sm);
    background: var(--accent-primary);
    opacity: 0;
    transition: var(--transition);
}

.tab-btn span {
    position: relative;
    z-index: 1;
}

.tab-btn:hover {
    color: var(--text-primary);
}

.tab-btn.active {
    color: var(--text-primary);
}

.tab-btn.active::before {
    opacity: 1;
}

.filters-container {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    align-items: end;
}

.filter-item {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.filter-item label {
    font-size: 0.8rem;
    font-weight: 700;
    color: var(--text-secondary);
    text-transform: uppercase;
    letter-spacing: 0.08em;
}

select, input[type="date"], input[type="week"], input[type="text"], input[type="number"], input[type="time"] {
    padding: 12px 16px;
    border-radius: var(--radius-sm);
    border: 1px solid var(--border-subtle);
    background: var(--bg-secondary);
    color: var(--text-primary);
    font-size: 0.95rem;
    font-family: inherit;
    font-weight: 500;
    transition: var(--transition);
    width: 100%;
}

select:hover, input:hover {
    border-color: var(--border-medium);
}

select:focus, input:focus {
    outline: none;
    border-color: var(--accent-primary);
    box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.15);
    background: var(--bg-tertiary);
}

select option {
    background: var(--bg-secondary);
    color: var(--text-primary);
}

.block-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.block-buttons button {
    padding: 10px 20px;
    border-radius: 9999px;
    border: 1.5px solid var(--border-medium);
    background: var(--bg-secondary);
    color: var(--text-secondary);
    font-weight: 600;
    font-size: 0.9rem;
    cursor: pointer;
    transition: var(--transition);
    position: relative;
    overflow: hidden;
}

.block-buttons button::before {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, var(--accent-success) 0%, #059669 100%);
    opacity: 0;
    transition: var(--transition);
}

.block-buttons button span {
    position: relative;
    z-index: 1;
}

.block-buttons button:hover {
    border-color: var(--accent-primary);
    color: var(--accent-primary);
    transform: translateY(-2px);
    box-shadow: var(--shadow-sm);
}

.block-buttons button.active {
    background: linear-gradient(135deg, var(--accent-success) 0%, #059669 100%);
    border-color: transparent;
    color: white;
    box-shadow: 0 4px 16px rgba(16, 185, 129, 0.4);
}

.block-buttons button.active::before {
    opacity: 1;
}

#behavior-card {
    background: linear-gradient(135deg, rgba(31, 41, 55, 0.9) 0%, rgba(17, 24, 39, 0.8) 100%);
    border: 1px solid var(--border-medium);
}

#behavior-card h3 {
    font-size: 0.85rem;
    color: var(--text-secondary);
    margin-bottom: 12px;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    font-weight: 700;
}

.behavior-calm {
    color: var(--accent-success) !important;
    text-shadow: 0 0 20px rgba(16, 185, 129, 0.3);
}

.behavior-chaotic {
    color: var(--accent-warning) !important;
    text-shadow: 0 0 20px rgba(245, 158, 11, 0.3);
}

.behavior-noisy {
    color: var(--accent-danger) !important;
    text-shadow: 0 0 20px rgba(239, 68, 68, 0.3);
}

.add-btn {
    padding: 13px 28px;
    border: none;
    border-radius: var(--radius);
    background: linear-gradient(135deg, var(--accent-success) 0%, #059669 100%);
    color: white;
    font-weight: 700;
    font-size: 0.95rem;
    cursor: pointer;
    transition: var(--transition);
    margin-right: 12px;
    margin-bottom: 20px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25);
}

.add-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 24px rgba(16, 185, 129, 0.4);
}

.add-btn:active {
    transform: translateY(-1px);
}

.scroll-box {
    max-height: 360px;
    overflow-y: auto;
    border-radius: var(--radius);
    scrollbar-width: thin;
    scrollbar-color: var(--bg-elevated) transparent;
}

.scroll-box::-webkit-scrollbar {
    width: 8px;
}

.scroll-box::-webkit-scrollbar-track {
    background: transparent;
}

.scroll-box::-webkit-scrollbar-thumb {
    background: var(--bg-elevated);
    border-radius: 4px;
}

.scroll-box::-webkit-scrollbar-thumb:hover {
    background: var(--border-medium);
}

table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
}

th {
    background: var(--bg-secondary);
    color: var(--text-secondary);
    font-weight: 700;
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    padding: 16px 18px;
    text-align: left;
    position: sticky;
    top: 0;
    z-index: 10;
    border-bottom: 1px solid var(--border-subtle);
}

th:first-child {
    border-radius: var(--radius-sm) 0 0 0;
    padding-left: 24px;
}

th:last-child {
    border-radius: 0 var(--radius-sm) 0 0;
    padding-right: 24px;
}

td {
    padding: 16px 18px;
    border-bottom: 1px solid var(--border-subtle);
    color: var(--text-primary);
    font-size: 0.95rem;
    font-weight: 500;
}

td:first-child {
    padding-left: 24px;
}

td:last-child {
    padding-right: 24px;
}

tr {
    transition: var(--transition);
}

tbody tr:hover, tr:hover {
    background: rgba(14, 165, 233, 0.08);
}

tr[style*="cursor:pointer"]:hover {
    background: rgba(14, 165, 233, 0.12);
}

.status-present {
    background: rgba(16, 185, 129, 0.15) !important;
    color: var(--accent-success) !important;
    font-weight: 700;
    padding: 6px 14px;
    border-radius: 9999px;
    display: inline-block;
    font-size: 0.85rem;
    border: 1px solid rgba(16, 185, 129, 0.3);
}

.status-absent {
    background: rgba(239, 68, 68, 0.15) !important;
    color: var(--accent-danger) !important;
    font-weight: 700;
    padding: 6px 14px;
    border-radius: 9999px;
    display: inline-block;
    font-size: 0.85rem;
    border: 1px solid rgba(239, 68, 68, 0.3);
}

.status-late {
    background: rgba(245, 158, 11, 0.15) !important;
    color: var(--accent-warning) !important;
    font-weight: 700;
    padding: 6px 14px;
    border-radius: 9999px;
    display: inline-block;
    font-size: 0.85rem;
    border: 1px solid rgba(245, 158, 11, 0.3);
}

.action-btn {
    padding: 8px 16px;
    border: none;
    border-radius: var(--radius-sm);
    cursor: pointer;
    font-weight: 600;
    font-size: 0.85rem;
    transition: var(--transition);
    background: var(--bg-tertiary);
    color: var(--text-secondary);
    margin-right: 8px;
    border: 1px solid var(--border-subtle);
}

.action-btn:hover {
    background: var(--accent-primary);
    color: white;
    border-color: var(--accent-primary);
    transform: translateY(-2px);
    box-shadow: var(--shadow-sm);
}

.action-btn:last-child:hover {
    background: var(--accent-danger);
    border-color: var(--accent-danger);
}

#student-modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.75);
    backdrop-filter: blur(8px);
    justify-content: center;
    align-items: center;
    z-index: 1000;
    animation: fadeIn 0.2s ease-out;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.modal-content {
    background: var(--bg-secondary);
    padding: 36px;
    border-radius: var(--radius-xl);
    min-width: 420px;
    max-width: 90vw;
    box-shadow: var(--shadow-xl);
    border: 1px solid var(--border-medium);
    animation: modalSlideIn 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
}

@keyframes modalSlideIn {
    from {
        opacity: 0;
        transform: translateY(-30px) scale(0.9);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.modal-content h3 {
    font-size: 1.4rem;
    margin-bottom: 28px;
    color: var(--text-primary);
    font-weight: 700;
}

.modal-content label {
    display: block;
    margin-bottom: 8px;
    color: var(--text-secondary);
    font-size: 0.85rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.modal-content select,
.modal-content input {
    margin-bottom: 20px;
}

.modal-content button {
    padding: 13px 28px;
    border: none;
    border-radius: var(--radius);
    font-weight: 700;
    cursor: pointer;
    transition: var(--transition);
    margin-right: 12px;
    font-size: 0.95rem;
}

.modal-content button:first-of-type {
    background: var(--accent-primary);
    color: white;
    box-shadow: 0 4px 12px rgba(14, 165, 233, 0.3);
}

.modal-content button:first-of-type:hover {
    background: var(--accent-primary-hover);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(14, 165, 233, 0.4);
}

.modal-content button:last-of-type {
    background: var(--bg-tertiary);
    color: var(--text-secondary);
    border: 1px solid var(--border-medium);
}

.modal-content button:last-of-type:hover {
    background: var(--bg-elevated);
    color: var(--text-primary);
}

#toast {
    position: fixed;
    top: 32px;
    right: 32px;
    padding: 18px 28px;
    background: var(--accent-success);
    color: white;
    border-radius: var(--radius);
    display: none;
    font-weight: 600;
    box-shadow: var(--shadow-lg);
    z-index: 1100;
    animation: toastSlideIn 0.3s ease-out;
    border: 1px solid rgba(255, 255, 255, 0.2);
}

@keyframes toastSlideIn {
    from {
        opacity: 0;
        transform: translateX(100px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

#ai-toggle-btn {
    position: fixed;
    bottom: 32px;
    right: 32px;
    width: 64px;
    height: 64px;
    border-radius: 50%;
    border: none;
    background: linear-gradient(135deg, var(--accent-primary) 0%, #0284c7 100%);
    color: white;
    font-size: 28px;
    cursor: pointer;
    box-shadow: 0 8px 32px rgba(14, 165, 233, 0.5);
    z-index: 999;
    transition: var(--transition);
}

#ai-toggle-btn:hover {
    transform: scale(1.1) rotate(5deg);
    box-shadow: 0 12px 40px rgba(14, 165, 233, 0.6);
}

#ai-chatbox {
    position: fixed;
    bottom: 112px;
    right: 32px;
    width: 400px;
    max-height: 520px;
    background: var(--bg-secondary);
    border-radius: var(--radius-xl);
    box-shadow: var(--shadow-xl);
    display: none;
    flex-direction: column;
    z-index: 1000;
    border: 1px solid var(--border-medium);
    overflow: hidden;
    animation: chatboxSlideIn 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
}

@keyframes chatboxSlideIn {
    from {
        opacity: 0;
        transform: translateY(30px) scale(0.9);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.ai-header {
    background: linear-gradient(135deg, var(--accent-primary) 0%, #0284c7 100%);
    color: white;
    padding: 20px 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-weight: 700;
    font-size: 1.05rem;
}

.ai-header button {
    background: rgba(255, 255, 255, 0.2);
    border: none;
    color: white;
    font-size: 16px;
    cursor: pointer;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: var(--transition);
    font-weight: 700;
}

.ai-header button:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: rotate(90deg);
}

.ai-body {
    padding: 24px;
    overflow-y: auto;
    font-size: 0.95rem;
    line-height: 1.7;
    max-height: 440px;
    color: var(--text-secondary);
}

.ai-body b {
    color: var(--text-primary);
}

#tab-students-content .card {
    display: flex;
    flex-direction: column;
    gap: 24px;
}

#tab-students-content .card > div:first-child {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: center;
}

#tab-students-content h3 {
    color: var(--text-secondary);
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    margin-top: 8px;
    font-weight: 700;
}

#student-search, #student-year {
    max-width: 220px;
}

#tab-students-content button:not(.tab-btn) {
    padding: 12px 24px;
    border: none;
    border-radius: var(--radius);
    background: var(--accent-primary);
    color: white;
    font-weight: 700;
    cursor: pointer;
    transition: var(--transition);
    box-shadow: 0 4px 12px rgba(14, 165, 233, 0.3);
}

#tab-students-content button:not(.tab-btn):hover {
    background: var(--accent-primary-hover);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(14, 165, 233, 0.4);
}

#sessions-table tr.session-row {
    cursor: pointer;
}

#sessions-table tr.session-row:hover {
    background: rgba(14, 165, 233, 0.12);
}

#sessions-table tr.active-session {
    background: rgba(14, 165, 233, 0.2) !important;
    font-weight: 600;
}

#students-table tr.active-session {
    background: rgba(14, 165, 233, 0.2) !important;
    font-weight: 600;
}

#sessions-box.collapsed {
    max-height: 110px;
    overflow-y: auto;
}

#sessions-box {
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

#sessions-box.collapsed tbody tr:not(.active-session) {
    opacity: 0.3;
}

#sessions-box.collapsed tr.active-session {
    position: sticky;
    top: 40px;
    background: rgba(14, 165, 233, 0.2);
    z-index: 9;
}

#sessions-box.collapsed th {
    position: sticky;
    top: 0;
    z-index: 10;
}

#sessions-table tr.active-session {
    outline: 2px solid var(--accent-primary);
    outline-offset: -2px;
}

@media (max-width: 768px) {
    .container {
        padding: 20px;
    }

    .header {
        flex-direction: column;
        align-items: flex-start;
        gap: 20px;
    }

    .header h1 {
        font-size: 1.75rem;
    }

    .tabs-container {
        width: 100%;
    }

    .tab-btn {
        flex: 1;
        justify-content: center;
        padding: 12px 16px;
        font-size: 0.85rem;
    }

    .filters-container {
        grid-template-columns: 1fr;
    }

    .modal-content {
        min-width: auto;
        margin: 20px;
        padding: 28px;
    }

    #ai-chatbox {
        width: calc(100vw - 40px);
        right: 20px;
        bottom: 100px;
    }

    #ai-toggle-btn {
        right: 20px;
        bottom: 20px;
    }

    table {
        font-size: 0.85rem;
    }

    th, td {
        padding: 12px 14px;
    }

    td:first-child, th:first-child {
        padding-left: 16px;
    }

    td:last-child, th:last-child {
        padding-right: 16px;
    }
}
</style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>RFID Attendance Dashboard</h1>
        <div class="header-user">
            <span>Welcome, <?= $_SESSION['teacher_name'] ?></span>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="card" style="padding: 8px;">
        <div class="tabs-container">
            <button onclick="showTab('sessions')" id="tab-sessions" class="tab-btn active">
                <span>Class Sessions</span>
            </button>
            <button onclick="showTab('students')" id="tab-students" class="tab-btn">
                <span>Student Search</span>
            </button>
        </div>
    </div>

    <div id="tab-sessions-content">
        <div class="card">
            <div class="filters-container">
                <div class="filter-item">
                    <label>Date</label>
                    <input type="date" id="filter-date">
                </div>

                <div class="filter-item">
                    <label>Block</label>
                    <div class="block-buttons">
                        <?php foreach($blocks as $block): ?>
                            <button onclick="selectBlock(this,'<?= $block ?>')"><?= $block ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="filter-item">
                    <label>&nbsp;</label>
                    <button onclick="clearSessionFilters()"
                        style="padding:12px 20px;
                               border-radius:12px;
                               border:1px solid var(--border-medium);
                               background:var(--bg-tertiary);
                               color:var(--text-secondary);
                               font-weight:600;
                               cursor:pointer;
                               transition:var(--transition);"
                        onmouseover="this.style.background='var(--bg-elevated)'"
                        onmouseout="this.style.background='var(--bg-tertiary)'">
                        Clear
                    </button>
                </div>

                <div class="filter-item">
                    <label>Week</label>
                    <input type="week" id="filter-week">
                </div>
            </div>
        </div>

        <div class="card">
            <h3 style="margin-bottom:16px;font-size:0.8rem;text-transform:uppercase;letter-spacing:0.08em;color:var(--text-secondary);font-weight:700;">Class Sessions</h3>
            <div class="scroll-box" id="sessions-box">
                <table id="sessions-table">
                    <tr>
                        <th>Date</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Behavior</th>
                    </tr>
                </table>
            </div>
        </div>

        <button class="add-btn" onclick="openAddModal()">+ Add Attendance</button>
        <button class="add-btn" onclick="exportCSV()">Export CSV</button>
        <button class="add-btn" onclick="exportExcel()">Export Excel</button>

        <div class="card" id="behavior-card" style="display:none;">
            <h3>Class Behavior Status</h3>
            <p id="behavior-text" style="font-size:1.6rem;font-weight:bold;"></p>
        </div>

        <div class="card" id="attendance-card">
            <div class="scroll-box">
                <table id="logs-table">
                    <tr>
                        <th>Student</th>
                        <th>Student No</th>
                        <th>Block</th>
                        <th>IN Time</th>
                        <th>OUT Time</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <div id="tab-students-content" style="display:none;">
        <div class="card">
            <div>
                <input type="text" id="student-search" placeholder="Search name or student no" onkeyup="filterStudents()">
                <input type="number" id="student-year" value="<?= date('Y') ?>">
                <button onclick="searchStudent()">Search</button>
                <button onclick="clearStudentSearch()" style="background:var(--bg-tertiary);border:1px solid var(--border-medium);box-shadow:none;">Clear</button>
            </div>

            <h3>Student List</h3>
            <div class="scroll-box">
                <table id="students-table">
                    <tr>
                        <th>Name</th>
                        <th>Student No</th>
                        <th>Block</th>
                    </tr>
                </table>
            </div>

            <h3>Student Attendance History</h3>
            <div>
                <button class="add-btn" onclick="exportStudentExcel()">Export Student Excel</button>
                <button class="add-btn" onclick="exportStudentCSV()">Export Student CSV</button>
            </div>
            <div class="scroll-box">
                <table id="student-history">
                    <tr>
                        <th>Date</th>
                        <th>IN</th>
                        <th>OUT</th>
                        <th>Status</th>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<div id="student-modal">
    <div class="modal-content">
        <h3 id="modal-title">Add/Edit Attendance</h3>
        <input type="hidden" id="modal-student-id">
        <label>Student</label>
        <select id="modal-student-select"></select>
        <label>Status</label>
        <select id="modal-status">
            <option>Present</option>
            <option>Late</option>
            <option>Absent</option>
        </select>
        <label>IN Time</label>
        <input type="time" id="modal-in-time">
        <label>OUT Time</label>
        <input type="time" id="modal-out-time">
        <div style="margin-top: 12px;">
            <button onclick="saveAttendance()">Save</button>
            <button onclick="closeModal()">Cancel</button>
        </div>
    </div>
</div>

<div id="toast"></div>

<button id="ai-toggle-btn">&#129504;</button>

<div id="ai-chatbox">
    <div class="ai-header">
        <span>AI Insight</span>
        <button onclick="closeAI()">&#10005;</button>
    </div>
    <div class="ai-body">
        <div id="ai-chat-content">
            <p>Select a session or student, then open AI.</p>
        </div>
    </div>
</div>

<script>
const TEACHER_ID = <?= json_encode($_SESSION['teacher_id']) ?>;
let currentBlock='',currentSession='';
let aiContext = null;
let currentStudentNo = null;
let lastFinalizedSession = null;

function selectSessionRow(row, sessionId){
    document.querySelectorAll('#sessions-table tr')
        .forEach(r => r.classList.remove('active-session'));

    row.classList.add('active-session');

    if (currentSession === sessionId) return;

    currentSession = sessionId;
    aiContext = 'session';
    currentStudentNo = null;

    const box = document.getElementById('sessions-box');

    const rowTop = row.offsetTop;
    box.scrollTo({
        top: rowTop - 40,
        behavior: 'smooth'
    });

    setTimeout(() => {
        box.classList.add('collapsed');
        document.getElementById('attendance-card')
            .scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
    }, 120);

    fetch(`api_session_state.php?session_id=${sessionId}`)
        .then(r => r.json())
        .then(state => {
            if (state.error) return;

            if (
                state.ended &&
                !state.finalized &&
                lastFinalizedSession !== sessionId
            ) {
                lastFinalizedSession = sessionId;

                fetch('api_attendance_finalize.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: `session_id=${sessionId}`
                })
                .then(() => loadAttendance(sessionId));

            } else {
                loadAttendance(sessionId);
            }
        });
}

function selectBlock(btn, block){
    if (currentBlock === block) {
        btn.classList.remove('active');
        currentBlock = '';
        loadSessions();
        return;
    }

    document.querySelectorAll('.block-buttons button')
        .forEach(b => b.classList.remove('active'));

    btn.classList.add('active');
    currentBlock = block;
    loadSessions();
}

function showToast(msg,color='#10b981'){
    const t=document.getElementById('toast'); t.style.background=color; t.innerText=msg; t.style.display='block';
    setTimeout(()=>t.style.display='none',2000);
}

function openEditModal(id,name,status,in_time,out_time){
    document.getElementById('modal-title').innerText='Edit Attendance';
    document.getElementById('modal-student-id').value=id;
    document.getElementById('modal-status').value=status;
    document.getElementById('modal-in-time').value=in_time||'';
    document.getElementById('modal-out-time').value=out_time||'';
    document.getElementById('modal-student-select').innerHTML=`<option value="${id}" selected>${name}</option>`;
    document.getElementById('student-modal').style.display='flex';
}

function closeModal(){document.getElementById('student-modal').style.display='none';}

function showTab(tab){
    document.getElementById('tab-sessions-content').style.display =
        tab === 'sessions' ? 'block' : 'none';
    document.getElementById('tab-students-content').style.display =
        tab === 'students' ? 'block' : 'none';

    document.getElementById('tab-sessions').classList.toggle('active', tab==='sessions');
    document.getElementById('tab-students').classList.toggle('active', tab==='students');

    aiContext = null;
    currentStudentNo = null;
    currentSession = '';

    closeAI();

    if(tab === 'students'){
        loadAllStudents();
    }
}

function saveAttendance(){
    const student_id=document.getElementById('modal-student-id').value||document.getElementById('modal-student-select').value;
    const status=document.getElementById('modal-status').value;
    const in_time=document.getElementById('modal-in-time').value;
    const out_time=document.getElementById('modal-out-time').value;
    const action=document.getElementById('modal-student-id').value?'edit':'add';
    const fd=new FormData();
    fd.append('action',action);
    fd.append('session_id',currentSession);
    fd.append('student_id',student_id);
    fd.append('status',status);
    fd.append('in_time',in_time);
    fd.append('out_time',out_time);
    fetch('api_attendance_crud.php',{method:'POST',body:fd})
    .then(r=>r.json())
    .then(res=>{ showToast(res.msg,res.success? '#10b981':'#ef4444'); closeModal(); loadAttendance(); });
}

function loadAIInsight(){
    const chat = document.getElementById('ai-chat-content');

    if (aiContext === 'student' && !currentStudentNo) {
        chat.innerHTML = '<p>Select a student first.</p>';
        return;
    }

    if (aiContext === 'session' && !currentSession) {
        chat.innerHTML = '<p>Select a session first.</p>';
        return;
    }

    chat.innerHTML = '&#8987; Loading insight...';

    if (aiContext === 'session') {
        fetch(`api_get_ai_insight.php?type=session&session_id=${currentSession}`)
            .then(r => r.json())
            .then(saved => {
                if (saved && saved.ai_summary) {
                    chat.innerHTML = `
                        <b>Classroom Insight (Saved)</b><br><br>
                        ${saved.ai_summary.replace(/\n/g, '<br>')}
                    `;
                    return;
                }

                fetch(`http://localhost:5000/classroom_insight?session_id=${currentSession}&teacher_id=${TEACHER_ID}`)
                    .then(r => r.json())
                    .then(d => {
                        chat.innerHTML = `
                            <b>Classroom Insight</b><br><br>
                            ${d.ai_summary.replace(/\n/g, '<br>')}
                        `;
                    });
            });

        return;
    }

    if (aiContext === 'student' && currentStudentNo) {
        const year = document.getElementById('student-year').value;

        fetch(`http://127.0.0.1:5000/student_insight?student=${encodeURIComponent(currentStudentNo)}&year=${year}&teacher_id=${TEACHER_ID}`)
            .then(r => r.json())
            .then(d => {
                chat.innerHTML = `
                    <b>Student Insight</b><br><br>
                    ${d.ai_summary.replace(/\n/g, '<br>')}
                `;
            });

        return;
    }

    chat.innerHTML = '<p>Select a session or student first.</p>';
}

let aiOpen = false;

document.getElementById('ai-toggle-btn').onclick = () => {
    aiOpen = !aiOpen;

    if(aiOpen){
        document.getElementById('ai-chatbox').style.display = 'flex';
        loadAIInsight();
    } else {
        closeAI();
    }
};

function exportCSV(){
    if(!currentSession){
        showToast('Select a session first','#ef4444');
        return;
    }
    const includeAI = aiOpen ? 1 : 0;
    window.location.href = `export_attendance_csv.php?session_id=${currentSession}&include_ai=${includeAI}`;
}

function exportExcel(){
    if(!currentSession){
        showToast('Select a session first','#ef4444');
        return;
    }
    const includeAI = aiOpen ? 1 : 0;
    window.location.href = `export_attendance_excel.php?session_id=${currentSession}&include_ai=${includeAI}`;
}

function exportStudentCSV(){
    const student = document.getElementById('student-search').value;
    const year = document.getElementById('student-year').value;

    if(!student){
        showToast('Select a student first', '#ef4444');
        return;
    }

    const includeAI = aiOpen ? 1 : 0;
    window.location.href = `export_student_csv.php?student=${encodeURIComponent(student)}&year=${year}&include_ai=${includeAI}`;
}

function exportStudentExcel(){
    const student = document.getElementById('student-search').value;
    const year = document.getElementById('student-year').value;

    if(!student){
        showToast('Select a student first', '#ef4444');
        return;
    }

    const includeAI = aiOpen ? 1 : 0;
    window.location.href = `export_student_excel.php?student=${encodeURIComponent(student)}&year=${year}&include_ai=${includeAI}`;
}

function closeAI(){
    aiOpen = false;
    document.getElementById('ai-chatbox').style.display = 'none';
}

function loadClassroomAI(){
    fetch(`http://localhost:5000/classroom_insight?session_id=${currentSession}`)
    .then(r=>r.json())
    .then(d=>{
        document.getElementById('ai-classroom').style.display='block';
        const n=d.numbers;
        document.getElementById('ai-classroom-numbers').innerHTML =
            `Present: ${n.present} | Late: ${n.late} | Cutting: ${n.cutting} | Absent: ${n.absent} | Behavior: ${n.behavior_state}`;
        document.getElementById('ai-classroom-text').innerText=d.ai_summary;
    });
}

function removeAttendance(student_id){
    if(!confirm('Remove this attendance?')) return;
    const fd=new FormData();
    fd.append('action','remove');
    fd.append('session_id',currentSession);
    fd.append('student_id',student_id);
    fetch('api_attendance_crud.php',{method:'POST',body:fd})
    .then(r=>r.json())
    .then(res=>{showToast(res.msg,res.success? '#10b981':'#ef4444'); loadAttendance();});
}

function clearSessionFilters(){
    document.getElementById('filter-date').value = '';
    document.getElementById('filter-week').value = '';

    document.querySelectorAll('.block-buttons button')
        .forEach(b => b.classList.remove('active'));
    currentBlock = '';
    document.getElementById('sessions-box').classList.remove('collapsed');

    document.querySelectorAll('#sessions-table tr')
        .forEach(r => r.classList.remove('active-session'));
    currentSession = '';
    document.getElementById('sessions-box').classList.remove('collapsed');

    document.getElementById('logs-table').innerHTML = `
        <tr>
            <th>Student</th>
            <th>Student No</th>
            <th>Block</th>
            <th>IN Time</th>
            <th>OUT Time</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    `;

    document.getElementById('behavior-card').style.display = 'none';
    closeAI();
    loadSessions();
}

function loadSessions(){
    const week = document.getElementById('filter-week').value;
    const date = document.getElementById('filter-date').value;

    let url = 'api_sessions.php?';
    if (week) url += `week=${week}&`;
    if (date) url += `date=${date}&`;
    if (currentBlock) url += `block=${currentBlock}&`;

    fetch(url)
    .then(r => r.json())
    .then(data => {
        const table = document.getElementById('sessions-table');

        table.innerHTML = `
            <tr>
                <th>Date</th>
                <th>Start</th>
                <th>End</th>
                <th>Behavior</th>
            </tr>
        `;

        currentSession = '';
        document.getElementById('logs-table').innerHTML =
            '<tr><th>Student</th><th>Student No</th><th>Block</th><th>IN Time</th><th>OUT Time</th><th>Status</th><th>Actions</th></tr>';
        document.getElementById('behavior-card').style.display = 'none';

        if(data.length === 0){
            table.innerHTML += `
                <tr>
                    <td colspan="4" style="text-align:center;color:#64748b;">
                        No sessions found
                    </td>
                </tr>
            `;
            return;
        }

        data.forEach(s => {
            const start = new Date(s.start_time);
            const end = new Date(s.end_time);

            const row = document.createElement('tr');
            row.classList.add('session-row');
            row.dataset.id = s.session_id;

            row.innerHTML = `
                <td>${start.toLocaleDateString()}</td>
                <td>${start.toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'})}</td>
                <td>${end.toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'})}</td>
                <td>${s.behavior_state ? s.behavior_state : '—'}</td>
            `;

            row.onclick = () => {
                if (currentSession === s.session_id) {
                    clearSessionSelection();
                    return;
                }

                selectSessionRow(row, s.session_id);
                loadAttendance();
                loadBehaviorStatus();
                closeAI();
            };

            table.appendChild(row);
        });
    });
}

function clearSessionSelection(){
    document.querySelectorAll('#sessions-table tr')
        .forEach(r => r.classList.remove('active-session'));

    currentSession = '';
    document.getElementById('sessions-box').classList.remove('collapsed');

    document.getElementById('logs-table').innerHTML = `
        <tr>
            <th>Student</th>
            <th>Student No</th>
            <th>Block</th>
            <th>IN Time</th>
            <th>OUT Time</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    `;

    document.getElementById('behavior-card').style.display = 'none';
    closeAI();
}

function setWeekFromDate(dateStr){
    if(!dateStr) return;

    const d = new Date(dateStr);
    d.setHours(0,0,0,0);

    d.setDate(d.getDate() + 3 - (d.getDay() + 6) % 7);
    const week1 = new Date(d.getFullYear(), 0, 4);
    const week = 1 + Math.round(((d - week1) / 86400000 - 3 + (week1.getDay() + 6) % 7) / 7);

    const weekStr = `${d.getFullYear()}-W${String(week).padStart(2,'0')}`;
    document.getElementById('filter-week').value = weekStr;
}

function searchStudent(){
    const q = document.getElementById('student-search').value;
    const year = document.getElementById('student-year').value;
    if(!q) return;
    closeAI();
    fetch(`api_student_history.php?student=${q}&year=${year}`)
    .then(r=>r.json())
    .then(data=>{
        const table=document.getElementById('student-history');
        table.innerHTML='<tr><th>Date</th><th>IN</th><th>OUT</th><th>Status</th></tr>';

        data.forEach(r=>{
            let status = 'Absent';
            let cls = 'status-absent';

            if (r.out_time) {
                status = 'Present';
                cls = 'status-present';
            }
            else if (r.in_time) {
                status = 'Cutting';
                cls = 'status-absent';

                const sessionStart = new Date(r.start_time);
                const inTime = new Date(
                    sessionStart.toDateString() + ' ' + r.in_time
                );

                if ((inTime - sessionStart) / 60000 > 15) {
                    status = 'Late';
                    cls = 'status-late';
                }
            }

            table.innerHTML+=`
                <tr>
                    <td>${new Date(r.start_time).toLocaleDateString()}</td>
                    <td>${r.in_time || ''}</td>
                    <td>${r.out_time || ''}</td>
                    <td><span class="${cls}">${status}</span></td>
                </tr>`;
        });
    });
}
function filterStudents(){
    const q = document.getElementById('student-search').value.toLowerCase();

    document
        .querySelectorAll('#students-table tbody tr')
        .forEach(row => {
            const name = row.cells[0].innerText.toLowerCase();
            const studentNo = row.cells[1].innerText.toLowerCase();
            const block = row.cells[2].innerText.toLowerCase();

            row.style.display =
                name.includes(q) ||
                studentNo.includes(q) ||
                block.includes(q)
                ? ''
                : 'none';
        });
}

function loadStudentAI(student, year){
    fetch(`http://localhost:5000/student_insight?student=${encodeURIComponent(student)}&year=${year}`)
        .then(r => r.json())
        .then(d => {
            if(d.error) return;

            document.getElementById('ai-student').style.display = 'block';

            const n = d.numbers;

            document.getElementById('ai-student-numbers').innerHTML = `
                <b>Total Sessions:</b> ${n.total_sessions}<br>
                <b>Present:</b> ${n.present} |
                <b>Late:</b> ${n.late} |
                <b>Cutting:</b> ${n.cutting} |
                <b>Absent:</b> ${n.absent}<br>
                <b>Attendance Rate:</b> ${n.attendance_rate}%
            `;

            document.getElementById('ai-student-text').innerText = d.ai_summary;
        });
}

function loadAttendance(){
    if(!currentSession) return;

    let url=`api_logs.php?session_id=${currentSession}`;
    if(currentBlock) url+=`&block=${currentBlock}`;

    fetch(url).then(r=>r.json()).then(data=>{
        const table=document.getElementById('logs-table');
        table.innerHTML='<tr><th>Student</th><th>Student No</th><th>Block</th><th>IN Time</th><th>OUT Time</th><th>Status</th><th>Actions</th></tr>';
        data.forEach(s=>{
            const row=table.insertRow();
            row.insertCell(0).innerText=s.name;
            row.insertCell(1).innerText=s.student_no;
            row.insertCell(2).innerText=s.block;
            row.insertCell(3).innerText=s.in_time||'';
            row.insertCell(4).innerText=s.out_time||'';

            const statusCell=row.insertCell(5);
            let statusText = 'Absent';
            let statusClass = 'status-absent';

            if (s.out_time) {
                statusText = 'Present';
                statusClass = 'status-present';
            }
            else if (s.in_time) {
                statusText = 'Cutting';
                statusClass = 'status-absent';

                const sessionRow = document.querySelector('#sessions-table tr.active-session');
                if (sessionRow) {
                    const startText = sessionRow.cells[1].innerText;
                    const dateText = sessionRow.cells[0].innerText;

                    const sessionStart = new Date(`${dateText} ${startText}`);
                    const inTime = new Date(sessionStart.toDateString() + ' ' + s.in_time);

                    if ((inTime - sessionStart) / 60000 > 15) {
                        statusText = 'Late';
                        statusClass = 'status-late';
                    }
                }
            }

            statusCell.innerHTML = `<span class="${statusClass}">${statusText}</span>`;

            const actionCell=row.insertCell(6);
            actionCell.innerHTML=`<button class="action-btn" onclick="openEditModal('${s.student_id}','${s.name}','${s.status}','${s.in_time}','${s.out_time}')">Edit</button>
                                  <button class="action-btn" onclick="removeAttendance('${s.student_id}')">Remove</button>`;
        });
    });
}

function openAddModal(){
    if(!currentSession){ showToast('Select a session first','#ef4444'); return; }
    document.getElementById('modal-title').innerText='Add Attendance';
    document.getElementById('modal-student-id').value='';
    document.getElementById('modal-status').value='Present';
    document.getElementById('modal-in-time').value='';
    document.getElementById('modal-out-time').value='';
    const sel=document.getElementById('modal-student-select');
    sel.innerHTML='<option>Loading...</option>';
    fetch(`api_attendance_crud.php?action=fetch_students&session_id=${currentSession}`)
    .then(r=>r.json())
    .then(data=>{
        sel.innerHTML='';
        data.forEach(s=>{
            sel.innerHTML+=`<option value="${s.student_id}" data-name="${s.name.toLowerCase()}" data-no="${s.student_no}">${s.name} (${s.student_no})</option>`;
        });

        if(!document.getElementById('modal-search')){
            const input=document.createElement('input');
            input.placeholder='Search by name or number';
            input.id='modal-search';
            input.style.width='100%'; input.style.marginBottom='10px'; input.oninput=function(){
                const val=this.value.toLowerCase();
                Array.from(sel.options).forEach(opt=>{
                    const name=opt.getAttribute('data-name');
                    const no=opt.getAttribute('data-no');
                    opt.style.display=(name.includes(val)||no.includes(val))?'block':'none';
                });
            };
            sel.parentNode.insertBefore(input, sel);
        }
    });
    document.getElementById('student-modal').style.display='flex';
}

function loadBehaviorStatus(){
    if(!currentSession) return;

    fetch(`api_session_behavior.php?session_id=${currentSession}`)
    .then(r=>r.json())
    .then(d=>{
        const card=document.getElementById('behavior-card');
        const text=document.getElementById('behavior-text');

        if(!d || !d.behavior_state){
            card.style.display='none';
            return;
        }

        card.style.display='block';

        text.className='';
        const state=d.behavior_state.toLowerCase();

        if(state==='calm'){
            text.classList.add('behavior-calm');
            text.innerText='Calm';
        }
        else if(state==='chaotic'){
            text.classList.add('behavior-chaotic');
            text.innerText='Chaotic';
        }
        else if(state==='noisy'){
            text.classList.add('behavior-noisy');
            text.innerText='Noisy';
        }
        else {
            text.innerText=d.behavior_state;
        }
    });
}

function finalizeAttendance(){
    if(!currentSession){
        alert("Select a session first");
        return;
    }

    fetch('api_attendance_finalize.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `session_id=${currentSession}`
    })
    .then(r => r.json())
    .then(d => {
        if(!d.success){
            alert(d.error || 'Finalize failed');
            return;
        }

        loadAttendance(currentSession);
        loadBehaviorStatus(currentSession);
        loadAISummary();
    });
}

function clearStudentSearch(){
    document.getElementById('student-search').value = '';
    document.getElementById('student-history').innerHTML = `
        <tr>
            <th>Date</th>
            <th>IN</th>
            <th>OUT</th>
            <th>Status</th>
        </tr>
    `;
    document.querySelectorAll('#students-table tr')
        .forEach(r => r.classList.remove('active-session'));
    closeAI();
}

function loadAllStudents(){
    fetch('api_students.php')
    .then(r=>r.json())
    .then(data=>{
        const table = document.getElementById('students-table');
        table.innerHTML = `
            <tr>
                <th>Name</th>
                <th>Student No</th>
                <th>Block</th>
            </tr>
        `;

        data.forEach(s=>{
            table.innerHTML += `
               <tr style="cursor:pointer"
                 onclick="selectStudent('${s.student_no}', this)">
                    <td>${s.name}</td>
                    <td>${s.student_no}</td>
                    <td>${s.block}</td>
                </tr>
            `;
        });
    });
}

function selectStudent(studentNo, row){
    aiContext = 'student';
    currentStudentNo = studentNo;
    currentSession = null;
    document.querySelectorAll('#students-table tr')
        .forEach(r => r.classList.remove('active-session'));

    row.classList.add('active-session');

    document.getElementById('student-search').value = studentNo;
    searchStudent();
}

document.getElementById('filter-week').addEventListener('change', loadSessions);
document.getElementById('filter-date').addEventListener('change', e=>{
    setWeekFromDate(e.target.value);
    loadSessions();
});

loadSessions();
</script>
</body>
</html>
