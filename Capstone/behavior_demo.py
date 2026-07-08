import cv2
import mediapipe as mp
import numpy as np
import os
import logging

# --- Suppress warnings ---
os.environ['TF_CPP_MIN_LOG_LEVEL'] = '3'
logging.getLogger('absl').setLevel(logging.ERROR)

# Mediapipe setup
mp_face_mesh = mp.solutions.face_mesh
mp_pose = mp.solutions.pose

# Start webcam
cap = cv2.VideoCapture(0)

motion_history_list = []  # store motion history per body

with mp_face_mesh.FaceMesh(max_num_faces=5, refine_landmarks=True) as face_mesh, \
     mp_pose.Pose(min_detection_confidence=0.7, min_tracking_confidence=0.7) as pose:

    while cap.isOpened():
        ret, frame = cap.read()
        if not ret:
            break

        h, w, _ = frame.shape
        rgb = cv2.cvtColor(frame, cv2.COLOR_BGR2RGB)

        # --- Pose detection (upper body) ---
        pose_results = pose.process(rgb)
        malikot_list = []

        if pose_results.pose_landmarks:
            # Get shoulders + hips
            upper_body_ids = [11, 12, 23, 24]
            pts = [(int(pose_results.pose_landmarks.landmark[i].x * w),
                    int(pose_results.pose_landmarks.landmark[i].y * h))
                   for i in upper_body_ids if pose_results.pose_landmarks.landmark[i].visibility > 0.5]

            if len(pts) >= 2:
                x_min, y_min = np.min(pts, axis=0)
                x_max, y_max = np.max(pts, axis=0)
                cv2.rectangle(frame, (x_min, y_min), (x_max, y_max), (255, 0, 0), 2)

                # motion smoothing
                center = ((x_min + x_max)//2, (y_min + y_max)//2)
                motion_history_list.append(center)
                if len(motion_history_list) > 10:
                    motion_history_list.pop(0)
                    deltas = [np.linalg.norm(np.array(motion_history_list[i]) - np.array(motion_history_list[i-1]))
                              for i in range(1, len(motion_history_list))]
                    malikot_list.append(np.mean(deltas) > 10)

        # --- Face behavior detection ---
        face_results = face_mesh.process(rgb)

        if face_results.multi_face_landmarks:
            for idx, face_landmarks in enumerate(face_results.multi_face_landmarks):
                xs = [int(lm.x * w) for lm in face_landmarks.landmark]
                ys = [int(lm.y * h) for lm in face_landmarks.landmark]
                x_min, x_max = min(xs), max(xs)
                y_min, y_max = min(ys), max(ys)

                def eye_aspect_ratio(eye_idx):
                    pts = [(int(face_landmarks.landmark[i].x * w),
                            int(face_landmarks.landmark[i].y * h)) for i in eye_idx]
                    vertical = np.linalg.norm(np.array(pts[1]) - np.array(pts[5])) + \
                               np.linalg.norm(np.array(pts[2]) - np.array(pts[4]))
                    horizontal = np.linalg.norm(np.array(pts[0]) - np.array(pts[3]))
                    return vertical / (2.0 * horizontal)

                left_eye = [33, 160, 158, 133, 153, 144]
                right_eye = [263, 387, 385, 362, 380, 373]
                ear = (eye_aspect_ratio(left_eye) + eye_aspect_ratio(right_eye)) / 2.0
                sleeping = ear < 0.20

                upper = face_landmarks.landmark[13]
                lower = face_landmarks.landmark[14]
                talking = (lower.y - upper.y) > 0.04

                malikot = malikot_list[idx] if idx < len(malikot_list) else False

                status = []
                if sleeping: status.append("SLEEPING")
                if talking: status.append("TALKING")
                if malikot: status.append("MALIKOT")
                if not status: status.append("Normal")

                cv2.rectangle(frame, (x_min, y_min), (x_max, y_max), (0, 255, 0), 2)
                cv2.putText(frame, " | ".join(status), (x_min, y_min - 10),
                            cv2.FONT_HERSHEY_SIMPLEX, 0.7, (0, 0, 255), 2)

        cv2.imshow("Face + Upper Body Detection", frame)
        if cv2.waitKey(1) & 0xFF == ord("q"):
            break

cap.release()
cv2.destroyAllWindows()
