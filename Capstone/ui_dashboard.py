import tkinter as tk
from tkinter import ttk
import mysql.connector

# ----- DATABASE CONFIG -----
db = mysql.connector.connect(
    host="localhost",
    user="root",
    password="",
    database="rfid_att"
)
cursor = db.cursor(dictionary=True)

# ----- GUI SETUP -----
root = tk.Tk()
root.title("RFID Attendance Dashboard")
root.geometry("900x600")

frame_sessions = ttk.LabelFrame(root, text="Active Sessions")
frame_sessions.pack(fill="x", padx=10, pady=5)

frame_logs = ttk.LabelFrame(root, text="Attendance Logs")
frame_logs.pack(fill="both", expand=True, padx=10, pady=5)

# ----- Treeviews -----
sessions_tree = ttk.Treeview(frame_sessions, columns=("session_id", "teacher", "start_time", "end_time"), show="headings")
sessions_tree.heading("session_id", text="Session ID")
sessions_tree.heading("teacher", text="Teacher")
sessions_tree.heading("start_time", text="Start Time")
sessions_tree.heading("end_time", text="End Time")
sessions_tree.pack(fill="x")

logs_tree = ttk.Treeview(frame_logs, columns=("log_id", "session_id", "student", "in_time", "out_time", "status"), show="headings")
logs_tree.heading("log_id", text="Log ID")
logs_tree.heading("session_id", text="Session ID")
logs_tree.heading("student", text="Student")
logs_tree.heading("in_time", text="IN Time")
logs_tree.heading("out_time", text="OUT Time")
logs_tree.heading("status", text="Status")
logs_tree.pack(fill="both", expand=True)

# ----- Functions -----
def load_sessions():
    for i in sessions_tree.get_children():
        sessions_tree.delete(i)
    cursor.execute("""
        SELECT cs.session_id, t.name as teacher, cs.start_time, cs.end_time
        FROM class_sessions cs
        JOIN teachers t ON cs.teacher_id = t.teacher_id
        ORDER BY cs.start_time DESC
    """)
    for row in cursor.fetchall():
        sessions_tree.insert("", "end", values=(row['session_id'], row['teacher'], row['start_time'], row['end_time']))

def load_logs():
    for i in logs_tree.get_children():
        logs_tree.delete(i)
    cursor.execute("""
        SELECT al.log_id, al.session_id, s.name as student, al.in_time, al.out_time, al.status
        FROM attendance_logs al
        JOIN students s ON al.student_id = s.student_id
        ORDER BY al.in_time DESC
    """)
    for row in cursor.fetchall():
        logs_tree.insert("", "end", values=(row['log_id'], row['session_id'], row['student'], row['in_time'], row['out_time'], row['status']))

def refresh_data():
    load_sessions()
    load_logs()
    root.after(5000, refresh_data)

# ----- Initial Load -----
refresh_data()
root.mainloop()
