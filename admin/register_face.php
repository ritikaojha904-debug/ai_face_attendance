<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

/* =========================
   SAVE FACE ENCODING
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    header("Content-Type: application/json");

    $employee_id = isset($_POST["employee_id"])
        ? (int) $_POST["employee_id"]
        : 0;

    $face_encoding = $_POST["face_encoding"] ?? "";

    if ($employee_id <= 0 || $face_encoding === "") {
        echo json_encode([
            "success" => false,
            "message" => "Employee and face data are required."
        ]);
        exit;
    }

    /* Check employee exists */
    $checkEmployee = $conn->prepare(
        "SELECT id, name, employee_code
         FROM employees
         WHERE id = ?"
    );

    $checkEmployee->bind_param("i", $employee_id);
    $checkEmployee->execute();

    $employeeResult = $checkEmployee->get_result();

    if ($employeeResult->num_rows === 0) {
        echo json_encode([
            "success" => false,
            "message" => "Employee not found."
        ]);
        exit;
    }

    /* Remove old face data */
    $delete = $conn->prepare(
        "DELETE FROM face_data WHERE employee_id = ?"
    );

    $delete->bind_param("i", $employee_id);
    $delete->execute();
    $delete->close();

    /* Save new face encoding */
    $stmt = $conn->prepare(
        "INSERT INTO face_data
        (employee_id, face_encoding)
        VALUES (?, ?)"
    );

    $stmt->bind_param(
        "is",
        $employee_id,
        $face_encoding
    );

    if ($stmt->execute()) {

        echo json_encode([
            "success" => true,
            "message" => "Face registered successfully."
        ]);

    } else {

        echo json_encode([
            "success" => false,
            "message" => "Face registration failed."
        ]);
    }

    $stmt->close();
    $checkEmployee->close();
    $conn->close();

    exit;
}


/* =========================
   GET EMPLOYEES
========================= */

$employees = [];

$result = $conn->query(
    "SELECT id, employee_code, name, department
     FROM employees
     WHERE status = 'Active'
     ORDER BY name ASC"
);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $employees[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Face Registration | AI FaceAttend</title>

<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    min-height: 100vh;
    font-family: Arial, sans-serif;
    color: white;

    background:
        radial-gradient(
            circle at 20% 20%,
            #164e63,
            transparent 35%
        ),
        radial-gradient(
            circle at 80% 80%,
            #312e81,
            transparent 35%
        ),
        #07111f;
}

.navbar {
    height: 75px;

    display: flex;
    align-items: center;
    justify-content: space-between;

    padding: 0 6%;

    background: rgba(15,23,42,0.75);

    border-bottom:
        1px solid rgba(255,255,255,0.12);
}

.logo {
    color: #22d3ee;
    font-size: 25px;
    font-weight: bold;
}

.navbar a {
    color: white;
    text-decoration: none;
    margin-left: 25px;
    font-weight: bold;
}

.container {
    width: 92%;
    max-width: 1000px;
    margin: 45px auto;
}

.heading {
    margin-bottom: 25px;
}

.heading h1 {
    font-size: 34px;
    margin-bottom: 8px;
}

.heading p {
    color: #a5b4fc;
}

.card {
    background: rgba(30,41,59,0.82);
    border:
        1px solid rgba(255,255,255,0.12);

    border-radius: 22px;

    padding: 30px;

    box-shadow:
        0 25px 70px rgba(0,0,0,0.4);

    backdrop-filter: blur(15px);
}

select {
    width: 100%;
    padding: 15px;

    background: #0f172a;
    color: white;

    border:
        1px solid rgba(255,255,255,0.15);

    border-radius: 10px;

    font-size: 16px;

    outline: none;

    margin-bottom: 25px;
}

select option {
    background: #0f172a;
}

.camera-area {
    position: relative;

    width: 100%;
    max-width: 700px;

    margin: auto;

    overflow: hidden;

    border-radius: 20px;

    border: 2px solid #22d3ee;

    background: #020617;
}

video {
    width: 100%;
    display: block;

    transform: scaleX(-1);
}

#overlay {
    position: absolute;

    left: 0;
    top: 0;

    width: 100%;
    height: 100%;

    transform: scaleX(-1);
}

.status {
    text-align: center;

    margin-top: 20px;

    padding: 15px;

    border-radius: 12px;

    background: rgba(15,23,42,0.8);

    color: #a5f3fc;
}

.buttons {
    display: flex;

    justify-content: center;

    gap: 15px;

    margin-top: 25px;
}

button {
    border: none;

    padding: 14px 25px;

    border-radius: 10px;

    font-size: 15px;

    font-weight: bold;

    cursor: pointer;
}

.start {
    background: #22d3ee;
    color: #06202b;
}

.capture {
    background: #22c55e;
    color: white;
}

.stop {
    background: #ef4444;
    color: white;
}

button:disabled {
    opacity: 0.45;
    cursor: not-allowed;
}

.message {
    text-align: center;

    margin-top: 18px;

    padding: 14px;

    border-radius: 10px;

    display: none;
}

.success {
    display: block;

    background: rgba(34,197,94,0.15);

    border: 1px solid #22c55e;

    color: #86efac;
}

.error {
    display: block;

    background: rgba(239,68,68,0.15);

    border: 1px solid #ef4444;

    color: #fca5a5;
}

</style>

</head>

<body>

<div class="navbar">

    <div class="logo">
        🤖 AI FaceAttend
    </div>

    <div>
        <a href="dashboard.php">Dashboard</a>
        <a href="employees.php">Employees</a>
        <a href="logout.php">Logout</a>
    </div>

</div>


<div class="container">

    <div class="heading">

        <h1>📷 AI Face Registration</h1>

        <p>
            Register an employee's face for automatic attendance.
        </p>

    </div>


    <div class="card">

        <select id="employee">

            <option value="">
                -- Select Employee --
            </option>

            <?php foreach ($employees as $employee): ?>

                <option value="<?= $employee['id'] ?>">

                    <?= htmlspecialchars(
                        $employee['employee_code']
                    ) ?>

                    -
                    <?= htmlspecialchars(
                        $employee['name']
                    ) ?>

                    -
                    <?= htmlspecialchars(
                        $employee['department']
                    ) ?>

                </option>

            <?php endforeach; ?>

        </select>


        <div class="camera-area">

            <video
                id="video"
                autoplay
                muted
                playsinline>
            </video>

            <canvas id="overlay"></canvas>

        </div>


        <div id="status" class="status">

            Select an employee and start camera.

        </div>


        <div class="buttons">

            <button
                id="startBtn"
                class="start">

                📷 Start Camera

            </button>

            <button
                id="captureBtn"
                class="capture"
                disabled>

                🧠 Register Face

            </button>

            <button
                id="stopBtn"
                class="stop"
                disabled>

                ⛔ Stop Camera

            </button>

        </div>


        <div id="message" class="message"></div>

    </div>

</div>


<!-- Face API -->

<script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js">
</script>


<script>

const video = document.getElementById("video");

const employee = document.getElementById("employee");

const startBtn = document.getElementById("startBtn");

const captureBtn = document.getElementById("captureBtn");

const stopBtn = document.getElementById("stopBtn");

const statusBox = document.getElementById("status");

const messageBox = document.getElementById("message");

let stream = null;

let modelsLoaded = false;


/* =========================
   LOAD AI MODELS
========================= */

async function loadModels() {

    statusBox.innerText =
        "Loading AI face recognition models...";

    const MODEL_URL =
        "https://justadudewhohacks.github.io/face-api.js/models";

    await faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL);

    await faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL);

    await faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL);

    modelsLoaded = true;

    statusBox.innerText =
        "AI models loaded. Select employee and start camera.";
}


/* =========================
   START CAMERA
========================= */

startBtn.addEventListener("click", async () => {

    if (employee.value === "") {

        showMessage(
            "Please select an employee first.",
            "error"
        );

        return;
    }

    try {

        if (!modelsLoaded) {
            await loadModels();
        }

        stream =
            await navigator.mediaDevices.getUserMedia({
                video: {
                    width: 640,
                    height: 480,
                    facingMode: "user"
                },
                audio: false
            });

        video.srcObject = stream;

        startBtn.disabled = true;
        captureBtn.disabled = false;
        stopBtn.disabled = false;

        statusBox.innerText =
            "Camera started. Keep your face inside the camera.";

    } catch (error) {

        showMessage(
            "Camera permission denied or camera not available.",
            "error"
        );

        console.error(error);
    }
});


/* =========================
   REGISTER FACE
========================= */

captureBtn.addEventListener("click", async () => {

    if (!stream) {
        return;
    }

    captureBtn.disabled = true;

    statusBox.innerText =
        "Detecting face... Please look at the camera.";

    try {

        const detection =
            await faceapi
                .detectSingleFace(
                    video,
                    new faceapi.TinyFaceDetectorOptions()
                )
                .withFaceLandmarks()
                .withFaceDescriptor();


        if (!detection) {

            statusBox.innerText =
                "No face detected. Please look directly at the camera.";

            captureBtn.disabled = false;

            return;
        }


        const descriptor =
            Array.from(detection.descriptor);


        const formData =
            new FormData();

        formData.append(
            "employee_id",
            employee.value
        );

        formData.append(
            "face_encoding",
            JSON.stringify(descriptor)
        );


        const response =
            await fetch("register_face.php", {
                method: "POST",
                body: formData
            });


        const data =
            await response.json();


        if (data.success) {

            showMessage(
                "✅ Face registered successfully!",
                "success"
            );

            statusBox.innerText =
                "Face registration completed.";

        } else {

            showMessage(
                data.message,
                "error"
            );

            captureBtn.disabled = false;
        }

    } catch (error) {

        console.error(error);

        showMessage(
            "Face registration failed. Check browser console.",
            "error"
        );

        captureBtn.disabled = false;
    }
});


/* =========================
   STOP CAMERA
========================= */

stopBtn.addEventListener("click", () => {

    if (stream) {

        stream.getTracks().forEach(
            track => track.stop()
        );

        stream = null;
    }

    video.srcObject = null;

    startBtn.disabled = false;
    captureBtn.disabled = true;
    stopBtn.disabled = true;

    statusBox.innerText =
        "Camera stopped.";

});


/* =========================
   MESSAGE
========================= */

function showMessage(text, type) {

    messageBox.innerText = text;

    messageBox.className =
        "message " + type;

}

</script>

</body>

</html>