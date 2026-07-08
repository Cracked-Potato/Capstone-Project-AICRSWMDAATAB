from flask import Flask, render_template, jsonify
import mysql.connector
from flask import request

app = Flask(__name__)

# Database config
db = mysql.connector.connect(
    host="localhost",
    user="root",
    password="",
    database="rfid_att"
)
cursor = db.cursor(dictionary=True)

# ---- Dashboard page ----
@app.route('/')
def index():
    # Load sessions
    cursor.execute("""
        SELECT cs.session_id, t.name AS teacher, cs.start_time, cs.end_time
        FROM class_sessions cs
        JOIN teachers t ON cs.teacher_id = t.teacher_id
        ORDER BY cs.start_time DESC
    """)
    sessions = cursor.fetchall()
    
    # Load unique blocks
    cursor.execute("SELECT DISTINCT block FROM students ORDER BY block")
    blocks = [row['block'] for row in cursor.fetchall()]

    return render_template('dashboard.html', sessions=sessions, blocks=blocks)

# ---- API: attendance logs by block ----
@app.route('/api/logs/<block>')
def logs_by_block(block):
    # Get optional date filter from query string
    date = request.args.get('date')  # format: YYYY-MM-DD

    query = """
        SELECT s.name, s.student_no, al.in_time, al.out_time, al.status, cs.start_time AS session_date, t.name AS teacher
        FROM students s
        LEFT JOIN attendance_logs al ON s.student_id = al.student_id
        LEFT JOIN class_sessions cs ON al.session_id = cs.session_id
        LEFT JOIN teachers t ON cs.teacher_id = t.teacher_id
        WHERE s.block=%s
    """
    params = [block]

    if date:
        query += " AND DATE(cs.start_time) = %s"
        params.append(date)

    query += " ORDER BY al.in_time DESC"

    cursor.execute(query, params)
    students = cursor.fetchall()
    return jsonify(students)

if __name__ == '__main__':
    app.run(debug=True)
