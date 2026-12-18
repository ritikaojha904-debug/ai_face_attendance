<?php

session_start();

date_default_timezone_set('Asia/Kolkata');

require_once "../config/database.php";


/* =========================================================
   EMPLOYEE LOGIN CHECK
========================================================= */

if (!isset($_SESSION['employee_id'])) {

    header("Location: login.php");

    exit;
}


$employeeId = (int) $_SESSION['employee_id'];


/* =========================================================
   GET EMPLOYEE + REGISTERED FACE
========================================================= */

$stmt = $conn->prepare("
    SELECT
        e.id,
        e.employee_code,
        e.name,
        e.department,
        f.face_encoding
    FROM employees e
    INNER JOIN face_data f
        ON e.id = f.employee_id
    WHERE e.id = ?
      AND e.status = 'Active'
    LIMIT 1
");

$stmt->bind_param(
    "i",
    $employeeId
);

$stmt->execute();

$result = $stmt->get_result();

$employee = $result->fetch_assoc();


if (!$employee) {

    die("Employee record not found.");

}


$faceEncoding =
    $employee['face_encoding'];

/* =========================================================
   TODAY'S ATTENDANCE
========================================================= */

$today = date("Y-m-d");

$attendanceStmt = $conn->prepare("
    SELECT
        check_in,
        check_out
    FROM attendance
    WHERE employee_id = ?
      AND attendance_date = ?
    LIMIT 1
");

$attendanceStmt->bind_param(
    "is",
    $employeeId,
    $today
);

$attendanceStmt->execute();

$attendanceResult =
    $attendanceStmt->get_result();

$todayAttendance =
    $attendanceResult->fetch_assoc();


/* =========================================================
   ATTENDANCE STATUS + TIME
========================================================= */

$todayCheckIn =
    !empty($todayAttendance['check_in']);

$todayCheckOut =
    !empty($todayAttendance['check_out']);


/* Safe time variables */

$checkInTime =
    !empty($todayAttendance['check_in'])
        ? $todayAttendance['check_in']
        : null;

$checkOutTime =
    !empty($todayAttendance['check_out'])
        ? $todayAttendance['check_out']
        : null;


$stmt->close();

$attendanceStmt->close();

$conn->close();

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>
    Face Attendance | AI-FaceAttend
</title>


<!-- =====================================================
     FACE API
====================================================== -->

<script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>


<style>

/* =====================================================
   RESET
===================================================== */

* {

    box-sizing: border-box;

    margin: 0;

    padding: 0;

}


/* =====================================================
   BODY
===================================================== */

body {

    min-height: 100vh;

    font-family: Arial, sans-serif;

    background:
        radial-gradient(
            circle at top left,
            #1e3a8a,
            #020617 45%
        ),
        #020617;

    color: white;

    display: flex;

    justify-content: center;

    align-items: center;

    padding: 25px;

}


/* =====================================================
   MAIN CONTAINER
===================================================== */

.container {

    width: 100%;

    max-width: 1100px;

    display: grid;

    grid-template-columns: 1.3fr 1fr;

    gap: 25px;

}


/* =====================================================
   CARD
===================================================== */

.card {

    background:
        rgba(15, 23, 42, 0.72);

    border:
        1px solid rgba(255,255,255,0.12);

    border-radius: 24px;

    padding: 25px;

    backdrop-filter: blur(18px);

    box-shadow:
        0 20px 60px rgba(0,0,0,0.35);

}


/* =====================================================
   TITLE
===================================================== */

.title {

    text-align: center;

    margin-bottom: 20px;

}


.title h1 {

    font-size: 28px;

    margin-bottom: 7px;

}


.title p {

    color: #94a3b8;

}


/* =====================================================
   CAMERA BOX
===================================================== */

.camera-box {

    position: relative;

    width: 100%;

    max-width: 640px;

    height: 380px;

    margin: auto;

    border-radius: 20px;

    overflow: hidden;

    background: #000;

    border:
        2px solid rgba(255,255,255,0.12);

}


/* =====================================================
   VIDEO
===================================================== */

video {

    width: 100%;

    height: 100%;

    object-fit: cover;

    display: block;

    transform: scaleX(-1);

}


/* =====================================================
   CAMERA BORDER
===================================================== */

.camera-overlay {

    position: absolute;

    inset: 0;

    pointer-events: none;

    border:
        3px solid rgba(59,130,246,0.45);

    border-radius: 20px;

}


/* =====================================================
   FACE GUIDE
===================================================== */

.face-guide {

    position: absolute;

    width: 230px;

    height: 280px;

    border:
        2px dashed rgba(255,255,255,0.65);

    border-radius: 50%;

    left: 50%;

    top: 50%;

    transform:
        translate(-50%, -50%);

    pointer-events: none;

}


/* =====================================================
   STATUS
===================================================== */

.status {

    margin-top: 18px;

    padding: 15px;

    border-radius: 12px;

    background:
        rgba(15,23,42,0.8);

    text-align: center;

    font-weight: bold;

    color: #cbd5e1;

    min-height: 50px;

    display: flex;

    justify-content: center;

    align-items: center;

}


/* =====================================================
   MESSAGE
===================================================== */

.message {

    margin-top: 12px;

    padding: 12px;

    border-radius: 10px;

    text-align: center;

    display: none;

}


/* =====================================================
   BUTTON ROW
===================================================== */

.buttons {

    display: flex;

    gap: 12px;

    flex-wrap: wrap;

    margin-top: 20px;

}


/* =====================================================
   BUTTON
===================================================== */

button {

    flex: 1;

    min-width: 150px;

    padding: 14px 18px;

    border: none;

    border-radius: 12px;

    font-size: 15px;

    font-weight: bold;

    cursor: pointer;

    transition: 0.25s;

}


button:hover:not(:disabled) {

    transform:
        translateY(-2px);

}


button:disabled {

    opacity: 0.4;

    cursor: not-allowed;

}


/* =====================================================
   START
===================================================== */

.start {

    background: #2563eb;

    color: white;

}


/* =====================================================
   STOP
===================================================== */

.stop {

    background: #475569;

    color: white;

}


/* =====================================================
   MARK ATTENDANCE
===================================================== */

.attendance {

    width: 100%;

    background: #16a34a;

    color: white;

}


/* =====================================================
   EMPLOYEE INFO
===================================================== */

.employee-info {

    display: grid;

    gap: 15px;

}


.info-box {

    padding: 17px;

    border-radius: 14px;

    background:
        rgba(30,41,59,0.7);

    border:
        1px solid rgba(255,255,255,0.08);

}


.info-label {

    color: #94a3b8;

    font-size: 13px;

    margin-bottom: 5px;

}


.info-value {

    font-size: 17px;

    font-weight: bold;

}


/* =====================================================
   ATTENDANCE STATUS
===================================================== */

.attendance-status {

    margin-top: 20px;

    padding: 18px;

    border-radius: 15px;

    background:
        rgba(15,23,42,0.75);

}


.attendance-status h3 {

    margin-bottom: 12px;

}


.status-row {

    display: flex;

    justify-content: space-between;

    padding: 9px 0;

    border-bottom:
        1px solid rgba(255,255,255,0.08);

}


.status-row:last-child {

    border-bottom: none;

}


.green {

    color: #4ade80;

}


.orange {

    color: #fbbf24;

}


.red {

    color: #f87171;

}


/* =====================================================
   MOBILE
===================================================== */

@media (max-width: 800px) {

    .container {

        grid-template-columns: 1fr;

    }

    body {

        padding: 15px;

    }

    .camera-box {

        height: 320px;

    }

}

</style>

</head>


<body>


<div class="container">


<!-- =====================================================
     CAMERA CARD
====================================================== -->

<div class="card">


    <div class="title">

        <h1>
            📸 Face Attendance
        </h1>

        <p>
            AI powered face verification
        </p>

    </div>


    <!-- CAMERA -->

    <div class="camera-box">

        <video
            id="video"
            autoplay
            muted
            playsinline>
        </video>


        <div class="camera-overlay"></div>


        <div class="face-guide"></div>

    </div>


    <!-- STATUS -->

    <div
        id="status"
        class="status">

        <?php

        if ($todayCheckOut) {

            echo
                "✅ Today's attendance is already completed.";

        }

        elseif ($todayCheckIn) {

            echo
                "📌 Check-In already marked. Scan your face again for Check-Out.";

        }

        else {

            echo
                "📸 Start camera to verify your face.";

        }

        ?>

    </div>


    <!-- MESSAGE -->

    <div
        id="message"
        class="message">
    </div>


    <!-- CAMERA BUTTONS -->

    <div class="buttons">


        <button
            type="button"
            id="startBtn"
            class="start">

            🎥 Start Camera

        </button>


        <button
            type="button"
            id="stopBtn"
            class="stop"
            disabled>

            ⏹ Stop

        </button>


    </div>


    <!-- MARK ATTENDANCE -->

    <div class="buttons">


        <button
            type="button"
            id="attendanceBtn"
            class="attendance"
            disabled>

            ✅ Mark Attendance

        </button>


    </div>


</div>



<!-- =====================================================
     EMPLOYEE DETAILS
====================================================== -->

<div class="card">


    <div class="title">

        <h1>
            👤 Employee Details
        </h1>

        <p>
            Attendance profile
        </p>

    </div>


    <div class="employee-info">


        <!-- EMPLOYEE CODE -->

        <div class="info-box">

            <div class="info-label">
                Employee Code
            </div>

            <div class="info-value">

                <?= htmlspecialchars(
                    $employee['employee_code']
                ) ?>

            </div>

        </div>


        <!-- NAME -->

        <div class="info-box">

            <div class="info-label">
                Employee Name
            </div>

            <div class="info-value">

                <?= htmlspecialchars(
                    $employee['name']
                ) ?>

            </div>

        </div>


        <!-- DEPARTMENT -->

        <div class="info-box">

            <div class="info-label">
                Department
            </div>

            <div class="info-value">

                <?= htmlspecialchars(
                    $employee['department'] ?? 'N/A'
                ) ?>

            </div>

        </div>


    </div>


    <!-- TODAY ATTENDANCE -->

    <div class="attendance-status">


        <h3>
            📅 Today's Attendance
        </h3>


        <div class="status-row">

            <span>
                Check-In
            </span>
<span
    id="checkInStatus"
    class="<?= $todayCheckIn ? 'green' : 'red' ?>">

    <?php if ($todayCheckIn && $checkInTime): ?>

        Completed •
        <?= date('h:i A', strtotime($checkInTime)) ?>

    <?php else: ?>

        Pending

    <?php endif; ?>

</span>

</span> 

        </div>


        <div class="status-row">

            <span>
                Check-Out
            </span>
<span
    id="checkOutStatus"
    class="<?= $todayCheckOut ? 'green' : 'orange' ?>">

    <?php if ($todayCheckOut && $checkOutTime): ?>

        Completed •
        <?= date('h:i A', strtotime($checkOutTime)) ?>

    <?php else: ?>

        Pending

    <?php endif; ?>

</span>
</span>
        </div>


    </div>


</div>


</div>



<script>

/* =========================================================
   ELEMENTS
========================================================= */

const video =
    document.getElementById("video");


const startBtn =
    document.getElementById("startBtn");


const stopBtn =
    document.getElementById("stopBtn");


const attendanceBtn =
    document.getElementById("attendanceBtn");


const statusBox =
    document.getElementById("status");


const messageBox =
    document.getElementById("message");


/* =========================================================
   PHP DATA
========================================================= */

const employeeId =
    <?= json_encode($employeeId) ?>;


const registeredFace =
    <?= json_encode($faceEncoding) ?>;


let todayCheckIn =
    <?= $todayCheckIn ? 'true' : 'false' ?>;


let todayCheckOut =
    <?= $todayCheckOut ? 'true' : 'false' ?>;


/* =========================================================
   VARIABLES
========================================================= */

let stream = null;

let modelsLoaded = false;

let faceVerified = false;

let locationVerified = false;

let userLatitude = null;

let userLongitude = null;

let recognitionInterval = null;

let recognitionRunning = false;

let lastRecognitionTime = 0;


/* =========================================================
   UPDATE ATTENDANCE BUTTON
========================================================= */

function updateAttendanceButton() {


    /* -----------------------------------------
       ALREADY COMPLETED
    ----------------------------------------- */

    if (todayCheckOut) {

        attendanceBtn.disabled = true;

        attendanceBtn.innerText =
            "✅ Attendance Completed";

        statusBox.innerText =
            "✅ Today's attendance is already completed.";

        return;

    }


    /* -----------------------------------------
       FACE + LOCATION VERIFIED
    ----------------------------------------- */

    if (
        faceVerified &&
        locationVerified
    ) {

        attendanceBtn.disabled = false;

        attendanceBtn.innerText =
            "✅ Mark Attendance";

        return;

    }


    /* -----------------------------------------
       NOT VERIFIED
    ----------------------------------------- */

    attendanceBtn.disabled = true;

    attendanceBtn.innerText =
        "✅ Mark Attendance";

}


/* =========================================================
   GPS LOCATION
========================================================= */

function checkUserLocation() {


    return new Promise(
        function(resolve) {


            if (!navigator.geolocation) {

                locationVerified = false;

                statusBox.innerText =
                    "❌ GPS is not supported by this browser.";

                resolve(false);

                return;

            }


            statusBox.innerText =
                "📍 Checking your location...";


            navigator.geolocation.getCurrentPosition(


                function(position) {


                    userLatitude =
                        position.coords.latitude;


                    userLongitude =
                        position.coords.longitude;


                    console.log(
                        "Latitude:",
                        userLatitude
                    );


                    console.log(
                        "Longitude:",
                        userLongitude
                    );


                    locationVerified = true;


                    statusBox.innerText =
                        "📍 Location detected. Now verify your face.";


                    resolve(true);

                },


                function(error) {


                    console.error(
                        "GPS ERROR:",
                        error
                    );


                    locationVerified = false;


                    if (error.code === 1) {

                        statusBox.innerText =
                            "❌ Location permission denied.";

                    }

                    else if (error.code === 2) {

                        statusBox.innerText =
                            "❌ Location unavailable.";

                    }

                    else if (error.code === 3) {

                        statusBox.innerText =
                            "❌ Location request timed out.";

                    }

                    else {

                        statusBox.innerText =
                            "❌ Unable to get your location.";

                    }


                    resolve(false);

                },


                {

                    enableHighAccuracy: true,

                    timeout: 15000,

                    maximumAge: 0

                }

            );

        }
    );

}


/* =========================================================
   LOAD FACE MODELS
========================================================= */

async function loadModels() {


    statusBox.innerText =
        "⏳ Loading face recognition models...";


    const MODEL_URL =
        "https://justadudewhohacks.github.io/face-api.js/models";


    await faceapi.nets.tinyFaceDetector.loadFromUri(
        MODEL_URL
    );


    await faceapi.nets.faceLandmark68Net.loadFromUri(
        MODEL_URL
    );


    await faceapi.nets.faceRecognitionNet.loadFromUri(
        MODEL_URL
    );


    modelsLoaded = true;


    console.log(
        "Face models loaded."
    );

}


/* =========================================================
   START CAMERA
========================================================= */

startBtn.addEventListener(
    "click",
    async function() {


        try {


            statusBox.innerText =
                "📷 Camera access requested...";


            if (
                !navigator.mediaDevices ||
                !navigator.mediaDevices.getUserMedia
            ) {

                statusBox.innerText =
                    "❌ Camera is not supported by this browser.";

                return;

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


            video.srcObject =
                stream;


            await video.play();


            startBtn.disabled =
                true;


            stopBtn.disabled =
                false;


            statusBox.innerText =
                "📍 Camera started. Checking your location...";


            const locationOK =
                await checkUserLocation();


            if (!locationOK) {

                stopCamera();

                return;

            }


            if (!modelsLoaded) {

                await loadModels();

            }


            faceVerified =
                false;


            updateAttendanceButton();


            statusBox.innerText =
                "👤 Look at the camera for face verification.";


            if (recognitionInterval) {
clearInterval(
                    recognitionInterval
                );

            }


            recognitionInterval =
                setInterval(
                    recognizeFace,
                    500
                );


        }


        catch (error) {


            console.error(
                "CAMERA ERROR:",
                error
            );


            if (
                error.name ===
                "NotAllowedError"
            ) {

                statusBox.innerText =
                    "❌ Camera permission denied. Chrome me Camera ko Allow karein.";

            }

            else if (
                error.name ===
                "NotFoundError"
            ) {

                statusBox.innerText =
                    "❌ Camera not found.";

            }

            else if (
                error.name ===
                "NotReadableError"
            ) {

                statusBox.innerText =
                    "❌ Camera is already being used by another application.";

            }

            else {

                statusBox.innerText =
                    "❌ Camera start failed: " +
                    error.name;

            }

        }

    }
);


/* =========================================================
   FACE RECOGNITION
========================================================= */

async function recognizeFace() {


    if (!stream) {

        return;

    }


    if (recognitionRunning) {

        return;

    }


    if (!registeredFace) {

        statusBox.innerText =
            "❌ Face data is not registered.";

        return;

    }


    const now =
        Date.now();


    if (
        now - lastRecognitionTime < 1000
    ) {

        return;

    }


    recognitionRunning =
        true;


    try {


        const detections =

            await faceapi
                .detectAllFaces(

                    video,

                    new faceapi.TinyFaceDetectorOptions({

                        inputSize: 320,

                        scoreThreshold: 0.5

                    })

                )
                .withFaceLandmarks()
                .withFaceDescriptors();


        /* -----------------------------------------
           NO FACE
        ----------------------------------------- */

        if (
            detections.length === 0
        ) {

            faceVerified =
                false;


            updateAttendanceButton();


            statusBox.innerText =
                "👤 No face detected.";


            recognitionRunning =
                false;


            return;

        }


        /* -----------------------------------------
           FIRST FACE
        ----------------------------------------- */

        const detection =
            detections[0];


        const descriptor =
            detection.descriptor;


        /* -----------------------------------------
           REGISTERED FACE
        ----------------------------------------- */

        let registeredDescriptor;


        try {


            registeredDescriptor =
                new Float32Array(
                    JSON.parse(
                        registeredFace
                    )
                );


        }


        catch (error) {


            console.error(
                "FACE DATA ERROR:",
                error
            );


            faceVerified =
                false;


            updateAttendanceButton();


            statusBox.innerText =
                "❌ Registered face data is invalid.";


            recognitionRunning =
                false;


            return;

        }


        /* -----------------------------------------
           DISTANCE
        ----------------------------------------- */

        const distance =
            faceapi.euclideanDistance(
                descriptor,
                registeredDescriptor
            );


        console.log(
            "Face distance:",
            distance
        );


        lastRecognitionTime =
            now;


        /* -----------------------------------------
           MATCH
        ----------------------------------------- */

        if (
            distance < 0.50
        ) {


            faceVerified =
                true;


            statusBox.innerText =
                "✅ Face verified successfully.";


        }


        else {


            faceVerified =
                false;


            statusBox.innerText =
                "❌ Face does not match.";

        }


        updateAttendanceButton();


    }


    catch (error) {


        console.error(
            "FACE RECOGNITION ERROR:",
            error
        );


        faceVerified =
            false;


        updateAttendanceButton();


        statusBox.innerText =
            "❌ Face recognition error.";

    }


    finally {


        recognitionRunning =
            false;

    }

}


/* =========================================================
   SHOW MESSAGE
========================================================= */

function showMessage(
    message,
    success = true
) {


    messageBox.style.display =
        "block";


    messageBox.innerText =
        message;


    if (success) {

        messageBox.style.background =
            "rgba(22,163,74,0.18)";

        messageBox.style.color =
            "#4ade80";

    }

    else {

        messageBox.style.background =
            "rgba(220,38,38,0.18)";

        messageBox.style.color =
            "#f87171";

    }

}


/* =========================================================
   MARK ATTENDANCE
========================================================= */

async function markAttendance() {


    /* -----------------------------------------
       FACE CHECK
    ----------------------------------------- */

    if (!faceVerified) {

        showMessage(
            "❌ Please verify your face first.",
            false
        );

        return;

    }


    /* -----------------------------------------
       LOCATION CHECK
    ----------------------------------------- */

    if (!locationVerified) {

        showMessage(
            "❌ Location verification required.",
            false
        );

        return;

    }


    /* -----------------------------------------
       GPS CHECK
    ----------------------------------------- */

    if (
        userLatitude === null ||
        userLongitude === null
    ) {

        showMessage(
            "❌ GPS coordinates not available.",
            false
        );

        return;

    }


    attendanceBtn.disabled =
        true;


    statusBox.innerText =
        "📍 Verifying location and marking attendance...";


    try {


        const response =
            await fetch(
                "../attendance/mark_attendance.php",
                {

                    method: "POST",

                    headers: {

                        "Content-Type":
                            "application/x-www-form-urlencoded"

                    },

                    body:
                        new URLSearchParams({

                            employee_id:
                                employeeId,

                            latitude:
                                userLatitude,

                            longitude:
                                userLongitude

                        })

                }
            );


        const data =
            await response.json();


        console.log(
            "Attendance response:",
            data
        );


        /* -----------------------------------------
           SUCCESS
        ----------------------------------------- */

        if (data.success) {


            showMessage(
                data.message,
                true
            );


            /* =====================================
               CHECK-IN
            ===================================== */

            if (
                data.type === "check_in"
            ) {


                todayCheckIn =
                    true;


                document.getElementById(
                    "checkInStatus"
                ).innerText =
                    "Completed";


                document.getElementById(
                    "checkInStatus"
                ).className =
                    "green";


                statusBox.innerText =
                    "✅ Check-In successful. Scan your face again for Check-Out.";


            }


            /* =====================================
               CHECK-OUT
            ===================================== */

            else if (
                data.type === "check_out"
            ) {


                todayCheckOut =
                    true;


                document.getElementById(
                    "checkOutStatus"
                ).innerText =
                    "Completed";


                document.getElementById(
                    "checkOutStatus"
                ).className =
                    "green";


                statusBox.innerText =
                    "🎉 Check-Out successful. Today's attendance is completed.";

            }


            faceVerified =
                false;


            updateAttendanceButton();

        }


        /* -----------------------------------------
           ALREADY COMPLETED / ERROR
        ----------------------------------------- */

        else {


            showMessage(
                data.message ||
                "❌ Attendance failed.",
                false
            );


            if (
                data.type === "completed"
            ) {

                todayCheckOut =
                    true;

            }


            updateAttendanceButton();

        }


    }


    catch (error) {


        console.error(
            "ATTENDANCE ERROR:",
            error
        );


        showMessage(
            "❌ Server error. Please try again.",
            false
        );


        updateAttendanceButton();

    }

}


/* =========================================================
   MARK ATTENDANCE BUTTON
========================================================= */

attendanceBtn.addEventListener(
    "click",
    function() {

        markAttendance();

    }
);


/* =========================================================
   STOP CAMERA
========================================================= */

function stopCamera() {


    /* -----------------------------------------
       STOP RECOGNITION
    ----------------------------------------- */

    if (recognitionInterval) {

        clearInterval(
            recognitionInterval
        );

        recognitionInterval =
            null;

    }


    /* -----------------------------------------
       STOP STREAM
    ----------------------------------------- */

    if (stream) {

        stream
            .getTracks()
            .forEach(
                function(track) {

                    track.stop();

                }
            );

        stream =
            null;

    }


    video.srcObject =
        null;


    /* -----------------------------------------
       BUTTONS
    ----------------------------------------- */

    startBtn.disabled =
        false;


    stopBtn.disabled =
        true;


    /* -----------------------------------------
       RESET VERIFICATION
    ----------------------------------------- */

    faceVerified =
        false;


    locationVerified =
        false;


    userLatitude =
        null;


    userLongitude =
        null;


    lastRecognitionTime =
        0;


    recognitionRunning =
        false;


    updateAttendanceButton();

}


/* =========================================================
   STOP BUTTON
========================================================= */

stopBtn.addEventListener(
    "click",
    function() {


        stopCamera();


        if (todayCheckOut) {

            statusBox.innerText =
                "✅ Today's attendance is already completed.";

        }

        else if (todayCheckIn) {

            statusBox.innerText =
                "📌 Check-In already marked. Start camera and scan again for Check-Out.";

        }

        else {

            statusBox.innerText =
                "⏹ Camera stopped. Start camera to verify your face.";

        }

    }
);


/* =========================================================
   INITIAL STATE
========================================================= */

updateAttendanceButton();

</script>

</body>

</html>