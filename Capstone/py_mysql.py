from flask import Flask, jsonify
import mysql.connector
from datetime import datetime

app = Flask(__name__)

# ---- MySQL Connection ----
def get_db_connection():
    return mysql.connector.connect(
        host="localhost",
        user="root",
        password="",
        database="rfid_att"
    )

# ---- RFID API Route ----
@app.route("/api/rfid/<uid>")
def handle_rfid(uid):
    try:
        conn = get_db_connection()
        cursor = conn.cursor(dictionary=True)
        now = datetime.now()

        print("\n===============================")
        print(f"📡 Scanned UID: {uid} at {now}")

        # 1️⃣ Check if UID belongs to a teacher
        cursor.execute("SELECT * FROM teachers WHERE rfid_uid = %s", (uid,))
        teacher = cursor.fetchone()

        if teacher:
            print(f"👩‍🏫 Teacher detected: {teacher['name']}")

            # Check if teacher has an active session
            cursor.execute("""
                SELECT * FROM class_sessions 
                WHERE teacher_id = %s AND end_time IS NULL 
                ORDER BY start_time DESC LIMIT 1
            """, (teacher['teacher_id'],))
            active_session = cursor.fetchone()

            if active_session:
                # End session
                cursor.execute("UPDATE class_sessions SET end_time = %s WHERE session_id = %s",
                               (now, active_session['session_id']))
                conn.commit()
                message = "Session ended"
                print("🟥 Session ended successfully.")
            else:
                # Start new session
                cursor.execute("INSERT INTO class_sessions (teacher_id, start_time) VALUES (%s, %s)",
                               (teacher['teacher_id'], now))
                conn.commit()
                message = "Session started"
                print("🟩 New session started successfully.")

            conn.close()
            print(f"✅ RESPONSE: {message}")
            return jsonify({"message": message})

        # 2️⃣ Check if UID belongs to a student
        cursor.execute("SELECT * FROM students WHERE rfid_uid = %s", (uid,))
        student = cursor.fetchone()

        if student:
            print(f"🎓 Student detected: {student['name']}")

            # Get active teacher session
            cursor.execute("SELECT * FROM class_sessions WHERE end_time IS NULL ORDER BY start_time DESC LIMIT 1")
            active_session = cursor.fetchone()

            if not active_session:
                conn.close()
                message = "No active session"
                print(f"⚠️ {message}")
                return jsonify({"message": message})

            # Check if already logged
            cursor.execute("""
                SELECT * FROM attendance_logs 
                WHERE student_id = %s AND session_id = %s
                ORDER BY in_time DESC LIMIT 1
            """, (student['student_id'], active_session['session_id']))
            log = cursor.fetchone()

            if log and not log['out_time']:
                # Log OUT
                cursor.execute("UPDATE attendance_logs SET out_time = %s, status = %s WHERE log_id = %s",
                               (now, "OUT", log['log_id']))
                conn.commit()
                message = "logged OUT"
                print("📤 Logged OUT successfully.")
            elif not log:
                # Log IN
                cursor.execute("""
                    INSERT INTO attendance_logs (session_id, student_id, in_time, status) 
                    VALUES (%s, %s, %s, %s)
                """, (active_session['session_id'], student['student_id'], now, "IN"))
                conn.commit()
                message = "logged IN"
                print("📥 Logged IN successfully.")
            else:
                message = "already OUT"
                print("ℹ️ Student already logged OUT previously.")

            conn.close()
            print(f"✅ RESPONSE: {message}")
            return jsonify({"message": message})

        # 3️⃣ Unknown UID
        conn.close()
        message = "Unknown UID"
        print(f"❓ {message}")
        return jsonify({"message": message})

    except Exception as e:
        print("❌ DATABASE ERROR:", e)
        return jsonify({"message": f"Error: {str(e)}"})


if __name__ == "__main__":
    app.run(host="0.0.0.0", port=5000, debug=True)
