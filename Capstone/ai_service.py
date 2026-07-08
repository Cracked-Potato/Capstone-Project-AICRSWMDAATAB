from flask import Flask, jsonify, request
from flask_cors import CORS
from google import genai
import requests
import re
import json
print("🔥 AI_SERVICE FILE LOADED")

def save_ai_insight(payload: dict):
    
    try:
        print("🧠 Sending AI insight to PHP:", payload)  # DEBUG
        r = requests.post(
            f"{PHP_BASE}/api_save_ai_insight.php",
            data=payload,
            timeout=3
        )
        print("🧠 PHP response:", r.text)  # DEBUG
    except Exception as e:
        print("❌ AI save failed:", e)

def clean_ai_text(text: str) -> str:
    if not text:
        return ""
    # Remove markdown bullets and bold markers
    text = re.sub(r"\*+", "", text)
    text = text.replace("- ", "")
    return text.strip()
  # TEMP – must match teachers.teacher_id

app = Flask(__name__)
CORS(app)

client = genai.Client(
    api_key="AIzaSyC0jvj8BT4xq7-rmfZlDVoSAt415Oo-8X8"
)

PHP_BASE = "http://localhost/capstone"

@app.route("/debug")
def debug():
    return jsonify({"status": "ok"})

@app.route("/classroom_insight")
def classroom_insight():
    print("ARGS RECEIVED:", dict(request.args))

    session_id = request.args.get("session_id")
    teacher_id = request.args.get("teacher_id")

    if not session_id or not teacher_id:
        return jsonify({"error": "session_id and teacher_id required"}), 400

    data = requests.get(
        f"{PHP_BASE}/api_session_summary.php",
        params={
            "session_id": session_id,
            "teacher_id": teacher_id
        }
    ).json()

    if data is None:
        return jsonify({"error": "API returned null"}), 500

    if isinstance(data, list) and len(data) == 0:
         return jsonify({"error": "No session data (empty)"}), 200


    prompt = f"""
You are an academic AI assistant for teachers.

Rules:
- NEVER invent numbers
- Use ONLY the provided values

Classroom session data:
- Total students: {data.get('total_students')}
- Present: {data.get('present')}
- Late: {data.get('late')}
- Cutting: {data.get('cutting')}
- Absent: {data.get('absent')}
- Attendance rate: {data.get('attendance_rate')}%
- Behavior score: {data.get('behavior_score')}
- Behavior state: {data.get('behavior_state')}

TASK:
1. Restate the exact attendance counts
2. State the overall classroom behavior
3. Give 1–2 sentence actionable teacher insight
"""

    response = client.models.generate_content(
        model="gemini-2.5-flash",
        contents=prompt
    )
    ai_text = clean_ai_text(response.text)
    

    save_ai_insight({
            "type": "session",
            "session_id": session_id,
            "insight_text": ai_text,
            "insight_numbers": json.dumps(data)
                })

    return jsonify({
    "numbers": data,
    "ai_summary": ai_text
    })

  
    


@app.route("/student_insight")
def student_insight():
    student = request.args.get("student")
    year = request.args.get("year")
    teacher_id = request.args.get("teacher_id")

    if not student or not year or not teacher_id:
        return jsonify({"error": "student, year, and teacher_id required"}), 400

    data = requests.get(
        f"{PHP_BASE}/api_student_summary.php",
        params={
            "student": student,
            "year": year,
            "teacher_id": teacher_id
        }
    ).json()

    if not data:
        return jsonify({"error": "No student data returned"}), 200


    prompt = f"""
You are an academic AI assistant for teachers.

Rules:
- NEVER invent numbers
- Use ONLY the provided values

Student data:
- Name: {data.get('student_name')}
- Student No: {data.get('student_no')}
- Total sessions: {data.get('total_sessions')}
- Present: {data.get('present')}
- Late: {data.get('late')}
- Cutting: {data.get('cutting')}
- Absent: {data.get('absent')}
- Attendance rate: {data.get('attendance_rate')}%
- Average behavior score: {data.get('avg_behavior_score')}
- Behavior distribution: {data.get('behavior_distribution')}

TASK:
1. Summarize attendance numerically
2. Identify risk or good standing
3. Provide 1 short teacher insight
"""

    response = client.models.generate_content(
        model="gemini-2.5-flash",
        contents=prompt
    )
    ai_text = clean_ai_text(response.text)
    
    save_ai_insight({
         "type": "student",
         "student_id": data.get("student_id"),
         "insight_text": ai_text,
         "insight_numbers": json.dumps(data)
    })
    return jsonify({
        "numbers": data,
        "ai_summary": ai_text
    })


if __name__ == "__main__":
    app.run(debug=True, port=5000)
