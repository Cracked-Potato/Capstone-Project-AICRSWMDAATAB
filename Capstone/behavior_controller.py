# behavior_controller.py
import subprocess
import os

process = None

def start_behavior():
    global process
    if process is None:
        process = subprocess.Popen(
            ["python", "capstone/behavior_monitor.py"],
            creationflags=subprocess.CREATE_NEW_PROCESS_GROUP
        )
        print("🧠 Behavior Monitor STARTED")

def stop_behavior():
    global process
    if process:
        process.terminate()
        process.wait()

        if not os.path.exists("behavior_result.txt"):
            return 0, "NO DATA"

        with open("behavior_result.txt", "r") as f:
            score, state = f.read().strip().split(",")

        process = None
        print("🧠 Behavior Monitor STOPPED")
        return int(score), state

    return 0, "NO DATA"
