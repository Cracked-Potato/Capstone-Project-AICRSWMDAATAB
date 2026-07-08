from flask import Flask, jsonify
import mysql.connector
from datetime import datetime
from behavior_controller import start_behavior, stop_behavior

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

        # ===============================
        # TEACHER
        # ===============================
        cursor.execute("SELECT * FROM teachers WHERE rfid_uid=%s", (uid,))
        teacher = cursor.fetchone()

        if teacher:
            # 🔒 Check if ANY session is active
            cursor.execute("""
                SELECT * FROM class_sessions
                WHERE end_time IS NULL
                ORDER BY start_time DESC
                LIMIT 1
            """)
            active_session = cursor.fetchone()

            # ✅ CASE 1: No active session → START
            if not active_session:
                cursor.execute("""
                    INSERT INTO class_sessions (teacher_id, start_time)
                    VALUES (%s, %s)
                """, (teacher["teacher_id"], now))
                conn.commit()

                start_behavior()
                conn.close()

                print("🟩 Session started")
                return jsonify({"message": "Session started"})

            # ✅ CASE 2: Same teacher → END
            if active_session["teacher_id"] == teacher["teacher_id"]:
                score, state = stop_behavior()

                cursor.execute("""
                    UPDATE class_sessions
                    SET end_time=%s,
                        behavior_score=%s,
                        behavior_state=%s
                    WHERE session_id=%s
                """, (now, score, state, active_session["session_id"]))

                conn.commit()
                conn.close()

                print("🟥 Session ended")
                return jsonify({
                    "message": "Session ended"
             #     "behavior_score": score,
              #    "behavior_state": state
                })

            # ❌ CASE 3: Another teacher tries to tap
            conn.close()
            print("⛔ Session already ongoing by another teacher")
            return jsonify({"message": "Session ongoing"})

        # ===============================
        # STUDENT
        # ===============================
        cursor.execute("SELECT * FROM students WHERE rfid_uid=%s", (uid,))
        student = cursor.fetchone()

        if student:
            cursor.execute("""
                SELECT * FROM class_sessions
                WHERE end_time IS NULL
                ORDER BY start_time DESC
                LIMIT 1
            """)
            session = cursor.fetchone()

            if not session:
                conn.close()
                return jsonify({"message": "No active session"})

            cursor.execute("""
                SELECT * FROM attendance_logs
                WHERE student_id=%s AND session_id=%s
                ORDER BY in_time DESC
                LIMIT 1
            """, (student["student_id"], session["session_id"]))
            log = cursor.fetchone()

            if log and not log["out_time"]:
                cursor.execute("""
                    UPDATE attendance_logs
                    SET out_time=%s, status='OUT'
                    WHERE log_id=%s
                """, (now, log["log_id"]))
                message = "logged OUT"

            elif not log:
                cursor.execute("""
                    INSERT INTO attendance_logs
                    (session_id, student_id, in_time, status)
                    VALUES (%s, %s, %s, 'IN')
                """, (session["session_id"], student["student_id"], now))
                message = "logged IN"

            else:
                message = "already OUT"

            conn.commit()
            conn.close()
            return jsonify({"message": message})

        # ===============================
        # UNKNOWN
        # ===============================
        conn.close()
        return jsonify({"message": "Unknown UID"})

    except Exception as e:
        print("❌ ERROR:", e)
        return jsonify({"error": str(e)})


if __name__ == "__main__":
    app.run(host="0.0.0.0", port=5000, debug=True)
