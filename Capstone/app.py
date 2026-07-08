from flask import Flask, render_template, request, redirect, session
import mysql.connector

app = Flask(__name__)
app.secret_key = "your_secret_key"  # needed for sessions

# Connect to MySQL
db = mysql.connector.connect(
    host="localhost",
    user="root",
    password="",
    database="rfid_att"
)

@app.route("/login", methods=["GET", "POST"])
def login():
    error = None
    if request.method == "POST":
        username = request.form["username"]
        password = request.form["password"]

        cursor = db.cursor(dictionary=True)
        cursor.execute("SELECT * FROM teachers WHERE username=%s AND password=%s", (username, password))
        teacher = cursor.fetchone()

        if teacher:
            session["teacher_id"] = teacher["teacher_id"]
            session["teacher_name"] = teacher["name"]
            return redirect("/dashboard")
        else:
            error = "Invalid username or password"

    return render_template("login.html", error=error)

@app.route("/dashboard")
def dashboard():
    if "teacher_id" not in session:
        return redirect("/login")
    return f"Welcome {session['teacher_name']}! This is your dashboard."

from datetime import datetime

@app.route("/api/rfid/<uid>", methods=["GET"])
def receive_rfid(uid):
    print(f"RFID scanned: {uid}")
    cursor = db.cursor(dictionary=True)

    # --- Check if teacher ---
    cursor.execute("SELECT teacher_id, name FROM teachers WHERE rfid_uid=%s", (uid,))
    teacher = cursor.fetchone()

    if teacher:
        # Check if there's an active session
        cursor.execute("SELECT session_id FROM class_sessions WHERE end_time IS NULL AND teacher_id=%s", (teacher["teacher_id"],))
        active_session = cursor.fetchone()

        if not active_session:
            cursor.execute(
                "INSERT INTO class_sessions (teacher_id, start_time) VALUES (%s, %s)",
                (teacher["teacher_id"], datetime.now())
            )
            db.commit()
            return f"Session started for {teacher['name']}"

        else:
            cursor.execute(
                "UPDATE class_sessions SET end_time=%s WHERE session_id=%s",
                (datetime.now(), active_session["session_id"])
            )
            db.commit()
            return f"Session ended for {teacher['name']}"

    # --- Check if student ---
    cursor.execute("SELECT student_id, name FROM students WHERE rfid_uid=%s", (uid,))
    student = cursor.fetchone()

    if student:
        cursor.execute("SELECT session_id FROM class_sessions WHERE end_time IS NULL ORDER BY start_time DESC LIMIT 1")
        session = cursor.fetchone()

        if session:
            session_id = session["session_id"]

            # Check if student already logged IN
            cursor.execute(
                "SELECT log_id, out_time FROM attendance_logs WHERE session_id=%s AND student_id=%s",
                (session_id, student["student_id"])
            )
            log = cursor.fetchone()

            if log and log["out_time"] is None:
                cursor.execute(
                    "UPDATE attendance_logs SET out_time=%s WHERE log_id=%s",
                    (datetime.now(), log["log_id"])
                )
                db.commit()
                return f"Student {student['name']} logged OUT"
            else:
                cursor.execute(
                    "INSERT INTO attendance_logs (session_id, student_id, in_time, status) VALUES (%s, %s, %s, 'IN')",
                    (session_id, student["student_id"], datetime.now())
                )
                db.commit()
                return f"Student {student['name']} logged IN"
        else:
            return "No active session"
    
    return "Unknown UID"