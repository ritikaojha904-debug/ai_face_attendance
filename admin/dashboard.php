<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

$totalEmployees = 0;
$presentToday = 0;
$absentToday = 0;

$result = $conn->query("SELECT COUNT(*) AS total FROM employees");
if ($result) {
    $totalEmployees = $result->fetch_assoc()["total"];
}

$today = date("Y-m-d");

$result = $conn->query(
    "SELECT COUNT(*) AS total
     FROM attendance
     WHERE attendance_date = '$today'
     AND status = 'Present'"
);

if ($result) {
    $presentToday = $result->fetch_assoc()["total"];
}

$absentToday = max(0, $totalEmployees - $presentToday);

$attendancePercent = $totalEmployees > 0
    ? round(($presentToday / $totalEmployees) * 100)
    : 0;
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Dashboard | AI FaceAttend</title>

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:Arial,sans-serif;
}

body{
    min-height:100vh;
    background:
        radial-gradient(circle at 10% 10%,rgba(0,234,255,.12),transparent 30%),
        radial-gradient(circle at 90% 90%,rgba(120,0,255,.12),transparent 30%),
        #050816;
    color:white;
}

.navbar{
    height:75px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:0 5%;
    border-bottom:1px solid rgba(255,255,255,.1);
    background:rgba(255,255,255,.03);
    backdrop-filter:blur(15px);
}

.logo{
    font-size:24px;
    font-weight:bold;
    color:#00eaff;
}

.admin{
    display:flex;
    align-items:center;
    gap:15px;
}

.logout{
    color:#ff7b7b;
    text-decoration:none;
    padding:8px 14px;
    border:1px solid rgba(255,100,100,.3);
    border-radius:8px;
}

.container{
    width:90%;
    max-width:1200px;
    margin:40px auto;
}

.welcome{
    margin-bottom:30px;
}

.welcome h1{
    font-size:32px;
    margin-bottom:8px;
}

.welcome p{
    color:#8f9bb8;
}

.cards{
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:20px;
}

.card{
    padding:25px;
    border-radius:18px;
    background:rgba(255,255,255,.06);
    border:1px solid rgba(255,255,255,.1);
    backdrop-filter:blur(15px);
    transition:.3s;
}

.card:hover{
    transform:translateY(-5px);
    border-color:rgba(0,234,255,.4);
}

.icon{
    font-size:30px;
    margin-bottom:15px;
}

.card h3{
    color:#9ba6c0;
    font-size:14px;
    margin-bottom:10px;
}

.number{
    font-size:34px;
    font-weight:bold;
    color:#00eaff;
}

.actions{
    margin-top:30px;
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:20px;
}

.action{
    text-decoration:none;
    color:white;
    padding:25px;
    border-radius:18px;
    background:linear-gradient(
        135deg,
        rgba(0,234,255,.12),
        rgba(120,0,255,.1)
    );
    border:1px solid rgba(255,255,255,.1);
    transition:.3s;
}

.action:hover{
    transform:translateY(-5px);
    box-shadow:0 0 25px rgba(0,234,255,.12);
}

.action-icon{
    font-size:35px;
    margin-bottom:15px;
}

.action h2{
    font-size:18px;
    margin-bottom:7px;
}

.action p{
    color:#8f9bb8;
    font-size:13px;
}

.progress-box{
    margin-top:30px;
    padding:25px;
    border-radius:18px;
    background:rgba(255,255,255,.05);
    border:1px solid rgba(255,255,255,.1);
}

.progress{
    height:12px;
    margin-top:15px;
    background:#171d31;
    border-radius:20px;
    overflow:hidden;
}

.progress-bar{
    height:100%;
    width:<?php echo $attendancePercent; ?>%;
    background:#00eaff;
    box-shadow:0 0 15px #00eaff;
}

@media(max-width:900px){

    .cards{
        grid-template-columns:repeat(2,1fr);
    }

    .actions{
        grid-template-columns:1fr;
    }
}

@media(max-width:600px){

    .cards{
        grid-template-columns:1fr;
    }

    .welcome h1{
        font-size:25px;
    }

    .admin span{
        display:none;
    }
}

.absent-card{
    text-decoration:none;
    color:white;
    display:block;
    cursor:pointer;
}

.absent-card:hover{
    transform:translateY(-7px);
    border-color:rgba(239,68,68,.6);
    box-shadow:0 0 30px rgba(239,68,68,.15);
}

.click-hint{
    margin-top:10px;
    font-size:11px;
    color:#fca5a5;
    opacity:.8;
}

</style>

</head>

<body>

<nav class="navbar">

    <div class="logo">
        🤖 AI FaceAttend
    </div>

    <div class="admin">

        <span>
            👋 <?php echo htmlspecialchars($_SESSION["admin_name"]); ?>
        </span>

        <a class="logout" href="logout.php">
            Logout
        </a>

    </div>

</nav>


<div class="container">

    <div class="welcome">

        <h1>
            Admin Dashboard
        </h1>

        <p>
            Manage employees and AI-powered attendance
        </p>

    </div>


    <div class="cards">

        <div class="card">

            <div class="icon">👥</div>

            <h3>Total Employees</h3>

            <div class="number">
                <?php echo $totalEmployees; ?>
            </div>

        </div>


        <div class="card">

            <div class="icon">🟢</div>

            <h3>Present Today</h3>

            <div class="number">
                <?php echo $presentToday; ?>
            </div>

        </div>


        <a href="absent_employees.php" class="card absent-card">

           <div class="icon">🔴</div>

           <h3>Absent Today</h3>

           <div class="number">
             <?php echo $absentToday; ?>
           </div>

           <div class="click-hint">
             Click to view absent employees →
           </div>

        </a>

        <div class="card">

            <div class="icon">📊</div>

            <h3>Attendance</h3>

            <div class="number">
                <?php echo $attendancePercent; ?>%
            </div>

        </div>

    </div>


    <div class="actions">

        <a href="employees.php" class="action">

            <div class="action-icon">👤</div>

            <h2>Manage Employees</h2>

            <p>
                Add, edit and manage employee accounts.
            </p>

        </a>
        
         <!-- Register Face -->
           <a href="register_face.php" class="action">

             <div class="action-icon">📷</div>

             <h2>Register Face</h2>

             <p>
             Register or update an employee's face.
            </p>

            </a>


        <a href="face_recognition.php" class="action">

            <div class="action-icon">📷</div>

            <h2>Face Recognition</h2>

            <p>
                Start AI face recognition attendance.
            </p>

        </a>

        

        <a href="attendance_reports.php" class="action">

            <div class="action-icon">📋</div>

            <h2>Attendance Reports</h2>

            <p>
                View and export attendance records.
            </p>

        </a>
<a href="location_management.php" class="action">

    <div class="action-icon">📍</div>

    <h2>Location Management</h2>

    <p>
        Add and manage permitted attendance locations.
    </p>

</a>

<a href="change_password.php" class="action">

    <div class="action-icon">🔐</div>

    <h2>Change Password</h2>

    <p>
        Update your administrator password securely.
    </p>

</a>
    </div>


    <div class="progress-box">

        <h2>
            Today's Attendance
        </h2>

        <div class="progress">

            <div class="progress-bar"></div>

        </div>

        <p style="margin-top:10px;color:#8f9bb8;">

            <?php echo $presentToday; ?>
            of
            <?php echo $totalEmployees; ?>
            employees present

        </p>

    </div>


</div>

</body>
</html>