import cv2
import mediapipe as mp
import numpy as np
import pyaudio
from collections import deque
import signal
import sys

# =======================
# CONFIG
# =======================
MAX_STUDENTS = 5
AUDIO_THRESHOLD = 1200
FRAME_HISTORY = 8
STATE_SMOOTHING = 10

# =======================
# SESSION CONTROL
# =======================
running = True
session_scores = []

def stop_handler(sig, frame):
    global running
    running = False

signal.signal(signal.SIGINT, stop_handler)
signal.signal(signal.SIGTERM, stop_handler)

# =======================
# AUDIO SETUP
# =======================
CHUNK = 1024
RATE = 44100

audio = pyaudio.PyAudio()
stream = audio.open(
    format=pyaudio.paInt16,
    channels=1,
    rate=RATE,
    input=True,
    frames_per_buffer=CHUNK
)

audio_buffer = deque(maxlen=10)

def get_audio_level():
    try:
        data = stream.read(CHUNK, exception_on_overflow=False)
        samples = np.frombuffer(data, dtype=np.int16).astype(np.float32)

        if samples.size == 0:
            return 0.0

        rms = np.sqrt(np.mean(samples ** 2))
        if np.isnan(rms) or np.isinf(rms):
            return 0.0

        audio_buffer.append(rms)
        return float(np.mean(audio_buffer))
    except:
        return 0.0

# =======================
# FACE DETECTION
# =======================
mp_face = mp.solutions.face_detection
face_detector = mp_face.FaceDetection(
    model_selection=0,
    min_detection_confidence=0.5
)

# =======================
# VIDEO SETUP
# =======================
cap = cv2.VideoCapture(0)
prev_gray = None
motion_buffer = deque(maxlen=FRAME_HISTORY)
state_buffer = deque(maxlen=STATE_SMOOTHING)

# =======================
# MAIN LOOP (SESSION ACTIVE)
# =======================
while running:
    ret, frame = cap.read()
    if not ret:
        break

    h, w, _ = frame.shape
    rgb = cv2.cvtColor(frame, cv2.COLOR_BGR2RGB)
    gray = cv2.cvtColor(frame, cv2.COLOR_BGR2GRAY)

    # ---------- FACE ----------
    results = face_detector.process(rgb)
    faces = results.detections if results.detections else []
    face_count = min(len(faces), MAX_STUDENTS)

    # ---------- MOTION ----------
    motion = 0
    if prev_gray is not None:
        motion = np.mean(cv2.absdiff(prev_gray, gray))
    prev_gray = gray

    motion_buffer.append(motion)
    motion_norm = min(np.mean(motion_buffer) / 50, 1.0)

    # ---------- AUDIO ----------
    audio_level = get_audio_level()
    audio_norm = min(max(audio_level / AUDIO_THRESHOLD, 0), 1)

    # ---------- BEHAVIOR LOGIC ----------
    face_ratio = face_count / MAX_STUDENTS

    if face_count == 0 and audio_norm > 0.5:
        score = 75
        state = "NOISE (NO STUDENTS)"
        color = (0,165,255)
    else:
        raw_score = (
            audio_norm * 35 +
            motion_norm * 30 +
            face_ratio * 35
        )
        score = int(np.clip(raw_score, 0, 100))

        if score < 35:
            state = "CALM / ATTENTIVE"
            color = (0,255,0)
        elif score < 65:
            state = "NORMAL ACTIVITY"
            color = (0,255,255)
        else:
            state = "CHAOTIC / NOISY"
            color = (0,0,255)

    state_buffer.append(score)
    score = int(np.mean(state_buffer))
    session_scores.append(score)

    # =======================
    # UI (OPTIONAL – SAFE)
    # =======================
    overlay = frame.copy()
    cv2.rectangle(overlay, (0,0), (w,140), (25,25,25), -1)
    cv2.addWeighted(overlay, 0.9, frame, 0.1, 0, frame)

    cv2.putText(frame, "CLASSROOM MONITOR",
                (20,35), cv2.FONT_HERSHEY_SIMPLEX, 0.9, (255,255,255), 2)

    cv2.putText(frame, f"Students: {face_count}/{MAX_STUDENTS}",
                (20,70), cv2.FONT_HERSHEY_SIMPLEX, 0.7, (200,200,200), 2)

    cv2.putText(frame, f"Noise: {int(audio_norm*100)}%",
                (20,100), cv2.FONT_HERSHEY_SIMPLEX, 0.7, (200,200,200), 2)

    cv2.putText(frame, f"Motion: {int(motion_norm*100)}%",
                (20,130), cv2.FONT_HERSHEY_SIMPLEX, 0.7, (200,200,200), 2)

    cv2.putText(frame, state,
                (w-300,90), cv2.FONT_HERSHEY_SIMPLEX, 0.8, color, 2)

    cv2.imshow("Behavior Monitor", frame)

    if cv2.waitKey(1) & 0xFF == ord('q'):
        break

# =======================
# FINAL VERDICT (ONE TIME)
# =======================
if session_scores:
    final_score = int(np.mean(session_scores))
else:
    final_score = 0

if final_score < 35:
    final_state = "CALM / ATTENTIVE"
elif final_score < 65:
    final_state = "NORMAL ACTIVITY"
else:
    final_state = "CHAOTIC / NOISY"

with open("behavior_result.txt", "w") as f:
    f.write(f"{final_score},{final_state}")

# =======================
# CLEANUP
# =======================
cap.release()
cv2.destroyAllWindows()
stream.stop_stream()
stream.close()
audio.terminate()
sys.exit(0)
