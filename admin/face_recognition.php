<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

/*
|--------------------------------------------------------------------------
| GET REGISTERED FACE DATA
|--------------------------------------------------------------------------
*/

$faces = [];

$sql = "
    SELECT 
        e.id,
        e.employee_code,
        e.name,
        e.department,
        f.face_encoding
    FROM employees e
    INNER JOIN face_data f
        ON e.id = f.employee_id
    WHERE e.status = 'Active'
";

$result = $conn->query($sql);

if ($result) {

    while ($row = $result->fetch_assoc()) {

        $faces[] = [
            "id" => (int)$row["id"],
            "employee_code" => $row["employee_code"],
            "name" => $row["name"],
            "department" => $row["department"],
            "face_encoding" => json_decode(
                $row["face_encoding"],
                true
            )
        ];
    }
}

$conn->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Face Recognition | AI FaceAttend</title>

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{

    min-height:100vh;

    font-family:Arial,sans-serif;

    color:white;

    background:
        radial-gradient(
            circle at 10% 20%,
            rgba(0,234,255,.18),
            transparent 35%
        ),

        radial-gradient(
            circle at 90% 80%,
            rgba(120,0,255,.18),
            transparent 35%
        ),

        #050816;
}


/* NAVBAR */

.navbar{

    height:75px;

    display:flex;

    justify-content:space-between;

    align-items:center;

    padding:0 6%;

    background:
        rgba(255,255,255,.04);

    border-bottom:
        1px solid rgba(255,255,255,.1);

    backdrop-filter:blur(15px);
}

.logo{

    font-size:25px;

    font-weight:bold;

    color:#00eaff;
}

.nav-links{

    display:flex;

    gap:25px;
}

.nav-links a{

    color:white;

    text-decoration:none;

    font-weight:bold;

    transition:.3s;
}

.nav-links a:hover{

    color:#00eaff;
}


/* CONTAINER */

.container{

    width:92%;

    max-width:1000px;

    margin:45px auto;
}


/* HEADING */

.heading{

    margin-bottom:30px;
}

.heading h1{

    font-size:34px;

    margin-bottom:8px;
}

.heading p{

    color:#8f9bb8;
}


/* MAIN CARD */

.card{

    padding:30px;

    border-radius:22px;

    background:
        rgba(255,255,255,.06);

    border:
        1px solid rgba(255,255,255,.12);

    backdrop-filter:blur(15px);

    box-shadow:
        0 25px 70px rgba(0,0,0,.4);
}


/* CAMERA */

.camera-box{

    position:relative;

    width:100%;

    max-width:720px;

    margin:0 auto;

    overflow:hidden;

    border-radius:20px;

    border:2px solid #00eaff;

    background:#020617;

    box-shadow:
        0 0 30px rgba(0,234,255,.15);
}

video{

    width:100%;

    display:block;

    transform:scaleX(-1);
}


/* FACE FRAME */

.face-frame{

    position:absolute;

    width:230px;

    height:290px;

    border:3px solid #00eaff;

    border-radius:50%;

    top:50%;

    left:50%;

    transform:translate(-50%,-50%);

    box-shadow:
        0 0 25px rgba(0,234,255,.5);

    pointer-events:none;
}


/* STATUS */

.status{

    margin-top:20px;

    padding:18px;

    text-align:center;

    border-radius:12px;

    background:
        rgba(15,23,42,.8);

    color:#a5f3fc;

    font-weight:bold;
}


/* DETECTED EMPLOYEE */

.employee-box{

    display:none;

    margin-top:20px;

    padding:20px;

    border-radius:15px;

    background:
        rgba(34,197,94,.12);

    border:
        1px solid rgba(34,197,94,.5);

    text-align:center;
}

.employee-box h2{

    color:#86efac;

    margin-bottom:8px;
}

.employee-box p{

    color:#d1fae5;

    margin:5px;
}


/* BUTTONS */

.buttons{

    display:flex;

    justify-content:center;

    gap:15px;

    margin-top:25px;

    flex-wrap:wrap;
}

button{

    border:none;

    padding:14px 25px;

    border-radius:10px;

    font-size:15px;

    font-weight:bold;

    cursor:pointer;

    transition:.3s;
}

button:hover{

    transform:translateY(-2px);
}

.start{

    background:#00eaff;

    color:#02131a;
}

.stop{

    background:#ef4444;

    color:white;
}

.mark{

    background:#22c55e;

    color:white;

    display:none;
}

button:disabled{

    opacity:.45;

    cursor:not-allowed;

    transform:none;
}


/* MESSAGE */

.message{

    display:none;

    margin-top:20px;

    padding:15px;

    border-radius:10px;

    text-align:center;

    font-weight:bold;
}

.success{

    display:block;

    background:
        rgba(34,197,94,.15);

    border:
        1px solid #22c55e;

    color:#86efac;
}

.error{

    display:block;

    background:
        rgba(239,68,68,.15);

    border:
        1px solid #ef4444;

    color:#fca5a5;
}


/* RESPONSIVE */

@media(max-width:600px){

    .heading h1{

        font-size:26px;
    }

    .nav-links{

        gap:10px;
    }

    .nav-links a{

        font-size:13px;
    }

}

</style>

</head>


<body>


<nav class="navbar">

    <div class="logo">

        🤖 AI FaceAttend

    </div>


    <div class="nav-links">

        <a href="dashboard.php">
            Dashboard
        </a>

        <a href="employees.php">
            Employees
        </a>

        <a href="logout.php">
            Logout
        </a>

    </div>

</nav>


<div class="container">


    <div class="heading">

        <h1>
            📷 AI Face Recognition
        </h1>

        <p>
            Look at the camera to automatically identify
            employee and mark attendance.
        </p>

    </div>


    <div class="card">


        <div class="camera-box">

            <video
                id="video"
                autoplay
                muted
                playsinline>
            </video>

            <div class="face-frame"></div>

        </div>


        <div
            id="status"
            class="status">

            Click "Start Recognition" to begin.

        </div>


        <div
            id="employeeBox"
            class="employee-box">

            <h2 id="employeeName">
                Employee
            </h2>

            <p id="employeeCode">
                Employee Code
            </p>

            <p id="employeeDepartment">
                Department
            </p>

        </div>


        <div class="buttons">

            <button
                id="startBtn"
                class="start">

                📷 Start Recognition

            </button>


            <button
                id="stopBtn"
                class="stop"
                disabled>

                ⛔ Stop

            </button>


            <button
                id="markBtn"
                class="mark">

                ✅ Mark Attendance

            </button>

        </div>


        <div
            id="message"
            class="message">
        </div>


    </div>

</div>


<!-- FACE API -->

<script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js">
</script>


<script>


/* =====================================================
   EMPLOYEE FACE DATA FROM PHP
===================================================== */

const registeredFaces =
    <?= json_encode($faces) ?>;


/* =====================================================
   ELEMENTS
===================================================== */

const video =
    document.getElementById("video");

const startBtn =
    document.getElementById("startBtn");

const stopBtn =
    document.getElementById("stopBtn");

const markBtn =
    document.getElementById("markBtn");

const statusBox =
    document.getElementById("status");

const messageBox =
    document.getElementById("message");

const employeeBox =
    document.getElementById("employeeBox");

const employeeName =
    document.getElementById("employeeName");

const employeeCode =
    document.getElementById("employeeCode");

const employeeDepartment =
    document.getElementById("employeeDepartment");


/* =====================================================
   VARIABLES
===================================================== */

let stream = null;

let modelsLoaded = false;

let detectedEmployee = null;

let recognitionInterval = null;


/* =====================================================
   LOAD MODELS
===================================================== */

async function loadModels(){

    statusBox.innerText =
        "Loading AI face recognition models...";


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


    statusBox.innerText =
        "AI models loaded successfully.";

}


/* =====================================================
   START RECOGNITION
===================================================== */

startBtn.addEventListener(
    "click",
    async function(){

        try{


            if(!modelsLoaded){

                await loadModels();

            }


            stream =
                await navigator.mediaDevices.getUserMedia({

                    video:{
                        width:640,
                        height:480,
                        facingMode:"user"
                    },

                    audio:false

                });


            video.srcObject =
                stream;


            startBtn.disabled =
                true;


            stopBtn.disabled =
                false;


            statusBox.innerText =
                "Camera started. Look at the camera.";


            recognitionInterval =
                setInterval(
                    recognizeFace,
                    1200
                );


        }

        catch(error){

            console.error(error);


            showMessage(
                "Camera permission denied or camera not available.",
                "error"
            );

        }

    }
);


/* =====================================================
   FACE RECOGNITION
===================================================== */

async function recognizeFace(){

    if(!stream){

        return;

    }


    if(registeredFaces.length === 0){

        statusBox.innerText =
            "No registered employee faces found.";

        return;

    }


    try{


        const detection =
            await faceapi
            .detectSingleFace(
                video,
                new faceapi.TinyFaceDetectorOptions({
                    inputSize:320,
                    scoreThreshold:0.5
                })
            )
            .withFaceLandmarks()
            .withFaceDescriptor();


        if(!detection){

            statusBox.innerText =
                "No face detected. Please look at the camera.";

            employeeBox.style.display =
                "none";

            markBtn.style.display =
                "none";

            detectedEmployee =
                null;

            return;

        }


        const liveDescriptor =
            detection.descriptor;


        let bestMatch =
            null;

        let bestDistance =
            Infinity;


        /* -----------------------------------------
           COMPARE WITH ALL REGISTERED FACES
        ----------------------------------------- */

        for(
            const employee of registeredFaces
        ){

            if(
                !employee.face_encoding ||
                employee.face_encoding.length === 0
            ){

                continue;

            }


            const storedDescriptor =
                new Float32Array(
                    employee.face_encoding
                );


            const distance =
                faceapi.euclideanDistance(
                    liveDescriptor,
                    storedDescriptor
                );


            if(
                distance < bestDistance
            ){

                bestDistance =
                    distance;

                bestMatch =
                    employee;

            }

        }


        /*
         * Lower distance = better match.
         *
         * 0.50 is a reasonable starting threshold
         * for this local project.
         */

        if(
            bestMatch &&
            bestDistance < 0.50
        ){

            detectedEmployee =
                bestMatch;


            employeeName.innerText =
                bestMatch.name;


            employeeCode.innerText =
                "Employee Code: " +
                bestMatch.employee_code;


            employeeDepartment.innerText =
                "Department: " +
                bestMatch.department;


            employeeBox.style.display =
                "block";


            markBtn.style.display =
                "inline-block";


            statusBox.innerText =
                "✅ Face recognized successfully.";


        }

        else{

            detectedEmployee =
                null;


            employeeBox.style.display =
                "none";


            markBtn.style.display =
                "none";


            statusBox.innerText =
                "❌ Face not recognized.";

        }


    }

    catch(error){

        console.error(error);

    }

}


/* =====================================================
   MARK ATTENDANCE
===================================================== */

markBtn.addEventListener(
    "click",
    async function(){

        if(!detectedEmployee){

            showMessage(
                "No employee recognized.",
                "error"
            );

            return;

        }


        markBtn.disabled =
            true;


        statusBox.innerText =
            "Marking attendance...";


        try{


            const formData =
                new FormData();


            formData.append(
                "employee_id",
                detectedEmployee.id
            );


            const response =
                await fetch(
                    "mark_attendance.php",
                    {
                        method:"POST",
                        body:formData
                    }
                );


            const data =
                await response.json();


            if(data.success){

                showMessage(
                    "✅ " +
                    data.message,
                    "success"
                );


                statusBox.innerText =
                    "Attendance marked successfully.";


            }

            else{

                showMessage(
                    data.message,
                    "error"
                );


                statusBox.innerText =
                    data.message;

            }


        }

        catch(error){

            console.error(error);


            showMessage(
                "Attendance request failed.",
                "error"
            );

        }


        markBtn.disabled =
            false;

    }
);


/* =====================================================
   STOP CAMERA
===================================================== */

stopBtn.addEventListener(
    "click",
    stopCamera
);


function stopCamera(){

    if(
        recognitionInterval
    ){

        clearInterval(
            recognitionInterval
        );

        recognitionInterval =
            null;

    }


    if(stream){

        stream
            .getTracks()
            .forEach(
                track =>
                track.stop()
            );

        stream =
            null;

    }


    video.srcObject =
        null;


    startBtn.disabled =
        false;


    stopBtn.disabled =
        true;


    markBtn.style.display =
        "none";


    employeeBox.style.display =
        "none";


    detectedEmployee =
        null;


    statusBox.innerText =
        "Camera stopped.";

}


/* =====================================================
   MESSAGE
===================================================== */

function showMessage(
    text,
    type
){

    messageBox.innerText =
        text;


    messageBox.className =
        "message " + type;

}


</script>

</body>

</html>