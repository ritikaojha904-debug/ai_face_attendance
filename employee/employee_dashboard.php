<?php
session_start();

if (!isset($_SESSION["employee_id"])) {
    header("Location: login.php");
    exit;
}

require_once("../config/database.php");

date_default_timezone_set('Asia/Kolkata');

function formatMinutes($minutes)
{
    $minutes = (int)$minutes;

    $hours = intdiv($minutes, 60);
    $remainingMinutes = $minutes % 60;

    if ($hours > 0 && $remainingMinutes > 0) {
        return $hours . "h " . $remainingMinutes . "m";
    }

    if ($hours > 0) {
        return $hours . "h";
    }

    return $remainingMinutes . "m";
}

$employee_id = (int)$_SESSION["employee_id"];

$stmt = $conn->prepare("
    SELECT id, employee_code, name, email, department, designation
    FROM employees
    WHERE id = ? AND status = 'Active'
    LIMIT 1
");

$stmt->bind_param("i", $employee_id);
$stmt->execute();

$result = $stmt->get_result();
$employee = $result->fetch_assoc();

$stmt->close();

if (!$employee) {
    session_destroy();
    header("Location: login.php");
    exit;
}


/* Today's attendance */

$today = date("Y-m-d");

$stmt = $conn->prepare("
    SELECT 
        check_in,
        check_in_status,
        check_out,
        check_out_status,
        status
    FROM attendance
    WHERE employee_id = ?
    AND attendance_date = ?
    LIMIT 1
");

$stmt->bind_param("is", $employee_id, $today);
$stmt->execute();

$attendance = $stmt->get_result()->fetch_assoc();

$stmt->close();

/* ================= MONTHLY ATTENDANCE SUMMARY ================= */

$summary_sql = "
    SELECT
        COUNT(*) AS total_days,
        SUM(status = 'Present') AS present_days,
        SUM(status = 'Absent') AS absent_days
    FROM attendance
    WHERE employee_id = ?
    AND MONTH(attendance_date) = MONTH(CURDATE())
    AND YEAR(attendance_date) = YEAR(CURDATE())
";

$summary_stmt = $conn->prepare($summary_sql);
$summary_stmt->bind_param("i", $employee_id);
$summary_stmt->execute();

$summary = $summary_stmt->get_result()->fetch_assoc();

$total_days = $summary['total_days'] ?? 0;
$present_days = $summary['present_days'] ?? 0;
$absent_days = $summary['absent_days'] ?? 0;

$attendance_percentage = $total_days > 0
    ? round(($present_days / $total_days) * 100)
    : 0;

$summary_stmt->close();

?>

</div>

<style>
.summary-cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin: 25px 0;
}

.summary-card {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    border-radius: 18px;
    background: rgba(255,255,255,0.08);
    border: 1px solid rgba(255,255,255,0.15);
    backdrop-filter: blur(12px);
}

.summary-icon {
    font-size: 30px;
}

.summary-card span {
    display: block;
    color: #bdbdbd;
    font-size: 14px;
    margin-bottom: 5px;
}

.summary-card strong {
    color: white;
    font-size: 25px;
}

.present-card {
    border-color: rgba(0,255,130,0.35);
}

.absent-card {
    border-color: rgba(255,70,70,0.35);
}

.percentage-card {
    border-color: rgba(0,220,255,0.35);
}

@media (max-width: 800px) {
    .summary-cards {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 500px) {
    .summary-cards {
        grid-template-columns: 1fr;
    }
}
</style>

<?php

/* ================= ATTENDANCE HISTORY ================= */

$history_sql = "
    SELECT 
        attendance_date,
        check_in,
        check_in_status,
        check_out,
        check_out_status,
        status
    FROM attendance
    WHERE employee_id = ?
    ORDER BY attendance_date DESC
    LIMIT 30
";
$history_stmt = $conn->prepare($history_sql);
$history_stmt->bind_param("i", $employee_id);
$history_stmt->execute();

$history_result = $history_stmt->get_result();

$history_stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Employee Dashboard | AI FaceAttend</title>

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
    radial-gradient(circle at 10% 20%,rgba(0,234,255,.18),transparent 35%),
    radial-gradient(circle at 90% 80%,rgba(120,0,255,.18),transparent 35%),
    #050816;
}

.navbar{
    height:75px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:0 6%;

    background:rgba(255,255,255,.05);
    border-bottom:1px solid rgba(255,255,255,.1);
    backdrop-filter:blur(15px);
}

.logo{
    font-size:25px;
    font-weight:bold;
    color:#00eaff;
}

.logout{
    color:white;
    text-decoration:none;
    background:#ef4444;
    padding:10px 18px;
    border-radius:8px;
}

.container{
    width:90%;
    max-width:1000px;
    margin:50px auto;
}

.heading h1{
    font-size:35px;
    margin-bottom:8px;
}

.heading p{
    color:#94a3b8;
}

.profile{
    margin-top:30px;
    padding:30px;

    background:rgba(255,255,255,.06);
    border:1px solid rgba(255,255,255,.12);
    border-radius:20px;

    backdrop-filter:blur(15px);
}

.profile h2{
    color:#00eaff;
    margin-bottom:20px;
}

.info{
    display:grid;
    grid-template-columns:repeat(2,1fr);
    gap:15px;
}

.info-box{
    padding:18px;
    border-radius:12px;
    background:rgba(15,23,42,.8);
}

.label{
    color:#94a3b8;
    font-size:13px;
    margin-bottom:6px;
}

.value{
    font-size:18px;
    font-weight:bold;
}

.attendance{
    margin-top:25px;
    padding:30px;
    text-align:center;

    background:rgba(255,255,255,.06);
    border-radius:20px;
    border:1px solid rgba(255,255,255,.12);
}

.attendance h2{
    margin-bottom:15px;
}

.status{
    display:inline-block;
    padding:10px 20px;
    border-radius:20px;
    background:rgba(34,197,94,.15);
    color:#86efac;
    font-weight:bold;
}

.action{
    margin-top:20px;
}

.action a{
    display:inline-block;
    padding:14px 25px;
    background:#00eaff;
    color:#02131a;
    text-decoration:none;
    border-radius:10px;
    font-weight:bold;
}

@media(max-width:600px){

    .info{
        grid-template-columns:1fr;
    }

    .heading h1{
        font-size:27px;
    }
}

</style>

</head>

<body>

<nav class="navbar">

    <div class="logo">
        🤖 AI FaceAttend
    </div>

    <a href="logout.php" class="logout">
        Logout
    </a>

</nav>


<div class="container">

    <div class="heading">

        <h1>
            Welcome, <?= htmlspecialchars($employee["name"]) ?> 👋
        </h1>

        <p>
            Employee Dashboard
        </p>

    </div>


    <div class="profile">

        <h2>👤 My Profile</h2>

        <div class="info">

            <div class="info-box">
                <div class="label">Employee Code</div>
                <div class="value">
                    <?= htmlspecialchars($employee["employee_code"]) ?>
                </div>
            </div>

            <div class="info-box">
                <div class="label">Name</div>
                <div class="value">
                    <?= htmlspecialchars($employee["name"]) ?>
                </div>
            </div>

            <div class="info-box">
                <div class="label">Department</div>
                <div class="value">
                    <?= htmlspecialchars($employee["department"]) ?>
                </div>
            </div>

            <div class="info-box">
                <div class="label">Designation</div>
                <div class="value">
                   <?php
                    $designation = $employee['designation'] ?? 'Not Assigned';
                    echo htmlspecialchars((string)$designation, ENT_QUOTES, 'UTF-8');
                   ?>
                </div>
            </div>

        </div>

    </div>


    <div class="attendance">
<!-- ATTENDANCE SUMMARY -->
<div class="summary-cards">

    <div class="summary-card">
        <div class="summary-icon">📅</div>
        <div>
            <span>Total Days</span>
            <strong><?= $total_days ?></strong>
        </div>
    </div>

    <div class="summary-card present-card">
        <div class="summary-icon">✅</div>
        <div>
            <span>Present</span>
            <strong><?= $present_days ?></strong>
        </div>
    </div>

    <div class="summary-card absent-card">
        <div class="summary-icon">❌</div>
        <div>
            <span>Absent</span>
            <strong><?= $absent_days ?></strong>
        </div>
    </div>

    <div class="summary-card percentage-card">
        <div class="summary-icon">📊</div>
        <div>
            <span>Attendance</span>
            <strong><?= $attendance_percentage ?>%</strong>
        </div>
    </div>

</div>

<style>
.summary-cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin: 25px 0;
}

.summary-card {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    border-radius: 18px;
    background: rgba(255,255,255,0.08);
    border: 1px solid rgba(255,255,255,0.15);
    backdrop-filter: blur(12px);
}

.summary-icon {
    font-size: 30px;
}

.summary-card span {
    display: block;
    color: #bdbdbd;
    font-size: 14px;
    margin-bottom: 5px;
}

.summary-card strong {
    color: white;
    font-size: 25px;
}

.present-card {
    border-color: rgba(0,255,130,0.35);
}

.absent-card {
    border-color: rgba(255,70,70,0.35);
}

.percentage-card {
    border-color: rgba(0,220,255,0.35);
}

@media (max-width: 800px) {
    .summary-cards {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 500px) {
    .summary-cards {
        grid-template-columns: 1fr;
    }
}
</style>
        <h2>📅 Today's Attendance</h2>

<?php if ($attendance): ?>

    <?php
    /* =========================
       TODAY TIMING CALCULATION
    ========================= */

$checkInStatus = $attendance["check_in_status"] ?? '';
$checkOutStatus = $attendance["check_out_status"] ?? '';

$checkInMessage = '';
$checkOutMessage = '';

/* =========================
   CHECK-IN TIMING
========================= */

if (!empty($attendance["check_in"])) {

    if ($checkInStatus === "Late") {

        $lateMinutes = max(
            0,
            floor(
                (
                    strtotime($today . " " . $attendance["check_in"])
                    - strtotime($today . " 09:00:00")
                ) / 60
            )
        );

        $hours = intdiv($lateMinutes, 60);
        $mins = $lateMinutes % 60;

        if ($hours > 0 && $mins > 0) {
            $timeText = $hours . "h " . $mins . "m";
        } elseif ($hours > 0) {
            $timeText = $hours . "h";
        } else {
            $timeText = $mins . "m";
        }

        $checkInMessage = "🟠 Late by " . $timeText;

    } elseif ($checkInStatus === "Early") {

        $earlyMinutes = max(
            0,
            floor(
                (
                    strtotime($today . " 09:00:00")
                    - strtotime($today . " " . $attendance["check_in"])
                ) / 60
            )
        );

        $hours = intdiv($earlyMinutes, 60);
        $mins = $earlyMinutes % 60;

        if ($hours > 0 && $mins > 0) {
            $timeText = $hours . "h " . $mins . "m";
        } elseif ($hours > 0) {
            $timeText = $hours . "h";
        } else {
            $timeText = $mins . "m";
        }

        $checkInMessage = "🟢 Early by " . $timeText;

    } elseif ($checkInStatus === "On Time") {

        $checkInMessage = "🟢 On Time";
    }
}


/* =========================
   CHECK-OUT TIMING
========================= */

if (!empty($attendance["check_out"])) {

    if ($checkOutStatus === "Early Checkout") {

        $earlyCheckoutMinutes = max(
            0,
            floor(
                (
                    strtotime($today . " 17:00:00")
                    - strtotime($today . " " . $attendance["check_out"])
                ) / 60
            )
        );

        $hours = intdiv($earlyCheckoutMinutes, 60);
        $mins = $earlyCheckoutMinutes % 60;

        if ($hours > 0 && $mins > 0) {
            $timeText = $hours . "h " . $mins . "m";
        } elseif ($hours > 0) {
            $timeText = $hours . "h";
        } else {
            $timeText = $mins . "m";
        }

        $checkOutMessage =
            "🔴 Early Checkout by " . $timeText;

    } elseif ($checkOutStatus === "Overtime") {

        $overtimeMinutes = max(
            0,
            floor(
                (
                    strtotime($today . " " . $attendance["check_out"])
                    - strtotime($today . " 17:00:00")
                ) / 60
            )
        );

        $hours = intdiv($overtimeMinutes, 60);
        $mins = $overtimeMinutes % 60;

        if ($hours > 0 && $mins > 0) {
            $timeText = $hours . "h " . $mins . "m";
        } elseif ($hours > 0) {
            $timeText = $hours . "h";
        } else {
            $timeText = $mins . "m";
        }

        $checkOutMessage =
            "🔵 Overtime by " . $timeText;

    } elseif ($checkOutStatus === "On Time") {

        $checkOutMessage = "🟢 On Time";
    }
}

?>



    <!-- CHECK IN -->

    <div class="today-time-card">

        <div class="today-time-icon">
            🟢
        </div>

        <div class="today-time-content">

            <div class="today-time-title">
                Check In
            </div>

            <div class="today-time-value">
                <?= htmlspecialchars($attendance["check_in"]) ?>
            </div>

            <?php if ($checkInMessage): ?>

                <div class="timing-message checkin-timing">
                    <?= htmlspecialchars($checkInMessage) ?>
                </div>

            <?php endif; ?>

        </div>

    </div>


    <!-- CHECK OUT -->

    <div class="today-time-card">

        <div class="today-time-icon">
            <?= !empty($attendance["check_out"]) ? "🔵" : "⏳" ?>
        </div>

        <div class="today-time-content">

            <div class="today-time-title">
                Check Out
            </div>

            <div class="today-time-value">

                <?= !empty($attendance["check_out"])
                    ? htmlspecialchars($attendance["check_out"])
                    : "Not checked out yet"
                ?>

            </div>

            <?php if ($checkOutMessage): ?>

                <div class="timing-message checkout-timing">
                    <?= htmlspecialchars($checkOutMessage) ?>
                </div>

            <?php endif; ?>

        </div>

    </div>


    <br>

    <span class="status">
        <?= htmlspecialchars($attendance["status"]) ?>
    </span>

<?php else: ?>
                    <span class="status">
                Not Marked Today
            </span>

            <div class="action">
@
            </div>

        <?php endif; ?>
         
         <div class="attendance-action">

    <h2>📷 Face Attendance</h2>

    <p>Face recognition se apni attendance mark karein.</p>

    <a href="face_attendance.php" class="attendance-btn">
        📷 Mark Attendance
    </a>

</div>
 <!-- ATTENDANCE HISTORY -->
<div class="attendance-history">

    <h2>📋 Attendance History</h2>

    <?php if ($history_result && $history_result->num_rows > 0): ?>

        <div class="history-table">

            <table>
                <thead>
                   <tr>
    <th>Date</th>
    <th>Check In</th>
    <th>Check-In Timing</th>
    <th>Check Out</th>
    <th>Check-Out Timing</th>
    <th>Status</th>
</tr>

                </thead>

                <tbody>

                <?php while ($history = $history_result->fetch_assoc()): ?>

                    <tr>

    <td>
        <?= htmlspecialchars($history['attendance_date']) ?>
    </td>


    <!-- CHECK IN -->

    <td>
        <?= $history['check_in']
            ? htmlspecialchars($history['check_in'])
            : '--' ?>
    </td>


    <!-- CHECK-IN TIMING -->

    <td>

        <?php if ($history['check_in_status'] === 'Late'): ?>

            <?php
            $lateMinutes = max(
                0,
                floor(
                    (
                        strtotime($history['attendance_date'] . " " . $history['check_in'])
                        -
                        strtotime($history['attendance_date'] . " 09:00:00")
                    ) / 60
                )
            );
            ?>

            <span class="timing-badge late">
                🟠 Late by <?= formatMinutes($lateMinutes) ?>
            </span>

        <?php elseif ($history['check_in_status'] === 'Early'): ?>

            <?php
            $earlyMinutes = max(
                0,
                floor(
                    (
                        strtotime($history['attendance_date'] . " 09:00:00")
                        -
                        strtotime($history['attendance_date'] . " " . $history['check_in'])
                    ) / 60
                )
            );
            ?>

            <span class="timing-badge early">
                🟢 Early <?= formatMinutes($earlyMinutes) ?>
            </span>

        <?php elseif ($history['check_in_status'] === 'On Time'): ?>

            <span class="timing-badge ontime">
                🟢 On Time
            </span>

        <?php else: ?>

            --

        <?php endif; ?>

    </td>


    <!-- CHECK OUT -->

    <td>
        <?= $history['check_out']
            ? htmlspecialchars($history['check_out'])
            : '--' ?>
    </td>


    <!-- CHECK-OUT TIMING -->

    <td>

        <?php if ($history['check_out_status'] === 'Early Checkout'): ?>

            <?php
            $earlyCheckoutMinutes = max(
                0,
                floor(
                    (
                        strtotime($history['attendance_date'] . " 17:00:00")
                        -
                        strtotime($history['attendance_date'] . " " . $history['check_out'])
                    ) / 60
                )
            );
            ?>

            <span class="timing-badge early-checkout">
                🔴 Early CheckOut by <?= formatMinutes($earlyCheckoutMinutes) ?> 
            </span>

        <?php elseif ($history['check_out_status'] === 'Overtime'): ?>

            <?php
            $overtimeMinutes = max(
                0,
                floor(
                    (
                        strtotime($history['attendance_date'] . " " . $history['check_out'])
                        -
                        strtotime($history['attendance_date'] . " 17:00:00")
                    ) / 60
                )
            );
            ?>

            <span class="timing-badge overtime">
                🔵 Overtime by <?= formatMinutes($overtimeMinutes) ?> 
            </span>

        <?php elseif ($history['check_out_status'] === 'On Time'): ?>

            <span class="timing-badge ontime">
                🟢 On Time
            </span>

        <?php else: ?>

            --

        <?php endif; ?>

    </td>


    <!-- PRESENT STATUS -->

    <td>
        <span class="history-status">
            <?= htmlspecialchars($history['status']) ?>
        </span>
    </td>

</tr>
                <?php endwhile; ?>

                </tbody>
            </table>

        </div>

    <?php else: ?>

        <div class="no-history">
            📅 No attendance history found.
        </div>

    <?php endif; ?>

</div>

<style>

.attendance-history {
    margin-top: 30px;
    padding: 25px;
    border-radius: 20px;
    background: rgba(255,255,255,0.08);
    border: 1px solid rgba(255,255,255,0.15);
    backdrop-filter: blur(12px);
}

.attendance-history h2 {
    margin-bottom: 20px;
    color: #ffffff;
}

.history-table {
    width: 100%;
    overflow-x: auto;
}

.history-table table {
    width: 100%;
    border-collapse: collapse;
}

.history-table th,
.history-table td {
    padding: 14px;
    text-align: center;
    border-bottom: 1px solid rgba(255,255,255,0.12);
}

.history-table th {
    color: #00e5ff;
    font-weight: 600;
}

.history-table td {
    color: #ffffff;
}

.history-status {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    background: #20c997;
    color: white;
    font-size: 13px;
}

.no-history {
    text-align: center;
    padding: 25px;
    color: #cccccc;
}

/* ===== 3D DASHBOARD DESIGN ===== */

body {
    background:
        radial-gradient(circle at 10% 20%, rgba(0,220,255,.15), transparent 30%),
        radial-gradient(circle at 90% 80%, rgba(120,70,255,.15), transparent 30%),
        linear-gradient(135deg,#06111f,#0b2438,#07111e);
    color:#fff;
}

/* SUMMARY CARDS */
.summary-cards {
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:20px;
    width:92%;
    margin:25px auto;
}

.summary-card {
    min-height:125px;
    padding:22px;
    border-radius:22px;

    background:linear-gradient(
        145deg,
        rgba(255,255,255,.16),
        rgba(255,255,255,.04)
    );

    border:1px solid rgba(255,255,255,.18);

    box-shadow:
        0 18px 35px rgba(0,0,0,.35),
        inset 0 1px rgba(255,255,255,.18);

    backdrop-filter:blur(15px);

    transition:.35s ease;
}

.summary-card:hover {
    transform:translateY(-8px) scale(1.02);

    box-shadow:
        0 25px 50px rgba(0,0,0,.45),
        0 0 25px rgba(0,220,255,.20);
}

/* ICON */
.summary-icon {
    width:52px;
    height:52px;

    display:flex;
    align-items:center;
    justify-content:center;

    border-radius:16px;

    background:rgba(255,255,255,.12);

    box-shadow:
        inset 0 2px 5px rgba(255,255,255,.15),
        0 8px 15px rgba(0,0,0,.25);

    font-size:24px;
    margin-bottom:10px;
}

.summary-card span {
    display:block;
    color:#c4d4df;
    font-size:14px;
    margin-bottom:5px;
}

.summary-card strong {
    display:block;
    color:#fff;
    font-size:30px;
    font-weight:800;
}

/* PRESENT */
.present-card {
    border-color:rgba(0,255,150,.35);
}

.present-card .summary-icon {
    box-shadow:
        0 0 20px rgba(0,255,150,.25),
        inset 0 2px 5px rgba(255,255,255,.15);
}

/* ABSENT */
.absent-card {
    border-color:rgba(255,70,90,.35);
}

.absent-card .summary-icon {
    box-shadow:
        0 0 20px rgba(255,70,90,.25),
        inset 0 2px 5px rgba(255,255,255,.15);
}

/* ATTENDANCE PERCENTAGE */
.percentage-card {
    border-color:rgba(180,100,255,.35);
}

.percentage-card .summary-icon {
    box-shadow:
        0 0 20px rgba(180,100,255,.25),
        inset 0 2px 5px rgba(255,255,255,.15);
}

/* PROFILE */
.profile {
    background:linear-gradient(
        145deg,
        rgba(255,255,255,.12),
        rgba(255,255,255,.04)
    );

    border:1px solid rgba(255,255,255,.15);
    border-radius:25px;

    box-shadow:
        0 20px 40px rgba(0,0,0,.35),
        inset 0 1px rgba(255,255,255,.12);

    backdrop-filter:blur(15px);
}

/* PROFILE INFO */
.info-box {
    background:rgba(255,255,255,.07) !important;
    border:1px solid rgba(255,255,255,.12) !important;
    border-radius:18px !important;

    box-shadow:
        0 10px 25px rgba(0,0,0,.25),
        inset 0 1px rgba(255,255,255,.1);

    transition:.3s ease;
}

.info-box:hover {
    transform:translateY(-4px);
    background:rgba(255,255,255,.11) !important;
}

/* TODAY'S ATTENDANCE */
.attendance {
    margin-top:25px;

    padding:28px;

    border-radius:25px;

    background:linear-gradient(
        145deg,
        rgba(255,255,255,.12),
        rgba(255,255,255,.035)
    );

    border:1px solid rgba(255,255,255,.15);

    box-shadow:
        0 20px 40px rgba(0,0,0,.35),
        inset 0 1px rgba(255,255,255,.12);

    backdrop-filter:blur(15px);
}

.attendance h2 {
    color:#fff;
    font-size:24px;
}

/* STATUS */
.status {
    display:inline-block;

    padding:8px 18px;

    border-radius:30px;

    background:rgba(0,255,150,.15);

    border:1px solid rgba(0,255,150,.35);

    color:#55ffb0;

    font-weight:700;

    box-shadow:0 0 18px rgba(0,255,150,.15);
}

/* FACE ATTENDANCE */
.attendance-action {
    margin-top:25px;
    padding:25px;

    border-radius:22px;

    background:linear-gradient(
        145deg,
        rgba(0,220,255,.12),
        rgba(100,70,255,.10)
    );

    border:1px solid rgba(0,220,255,.20);

    box-shadow:
        0 15px 35px rgba(0,0,0,.3),
        inset 0 1px rgba(255,255,255,.12);
}

/* BUTTON */
.attendance-btn {
    display:inline-block;

    padding:13px 28px;

    border-radius:14px;

    background:linear-gradient(
        135deg,
        #00d9ff,
        #5666ff
    );

    color:white !important;

    text-decoration:none;

    font-weight:700;

    box-shadow:
        0 8px 20px rgba(0,150,255,.30);

    transition:.3s ease;
}

.attendance-btn:hover {
    transform:translateY(-4px);

    box-shadow:
        0 14px 30px rgba(0,150,255,.45);
}

/* ATTENDANCE HISTORY */
.attendance-history {
    margin-top:30px;
    padding:28px;

    border-radius:25px;

    background:linear-gradient(
        145deg,
        rgba(255,255,255,.10),
        rgba(255,255,255,.035)
    );

    border:1px solid rgba(255,255,255,.14);

    box-shadow:
        0 20px 40px rgba(0,0,0,.35),
        inset 0 1px rgba(255,255,255,.12);

    overflow-x:auto;
}

/* TABLE */
.attendance-history table {
    width:100%;
    border-collapse:separate;
    border-spacing:0 10px;
}

.attendance-history th {
    color:#38e8ff;
    padding:14px;
}

.attendance-history td {
    padding:16px 14px;

    background:rgba(255,255,255,.055);

    border-top:1px solid rgba(255,255,255,.08);
    border-bottom:1px solid rgba(255,255,255,.08);
}

.attendance-history tr:hover td {
    background:rgba(0,220,255,.08);
}

/* MOBILE */
@media (max-width:900px) {
    .summary-cards {
        grid-template-columns:repeat(2,1fr);
    }
}

@media (max-width:550px) {
    .summary-cards {
        grid-template-columns:1fr;
        width:94%;
    }

    .summary-card {
        min-height:110px;
    }

    .attendance,
    .attendance-history {
        padding:18px;
    }
}

/* =========================
   TODAY TIMING CARDS
========================= */

.today-time-card {
    display:flex;
    align-items:center;
    gap:15px;

    margin:12px auto;
    padding:16px 20px;

    max-width:600px;

    text-align:left;

    border-radius:16px;

    background:rgba(255,255,255,.06);

    border:1px solid rgba(255,255,255,.12);

    box-shadow:
        0 10px 25px rgba(0,0,0,.20),
        inset 0 1px rgba(255,255,255,.08);

    transition:.3s ease;
}

.today-time-card:hover {
    transform:translateY(-3px);

    background:rgba(255,255,255,.09);
}

.today-time-icon {
    font-size:28px;
}

.today-time-title {
    color:#94a3b8;
    font-size:13px;
    margin-bottom:4px;
}

.today-time-value {
    color:#fff;
    font-size:20px;
    font-weight:700;
}

.timing-message {
    margin-top:6px;

    font-size:14px;
    font-weight:700;
}

.checkin-timing {
    color:#ffb84d;
}

.checkout-timing {
    color:#60a5fa;
}

@media(max-width:600px) {

    .today-time-card {
        padding:14px;
    }

    .today-time-value {
        font-size:17px;
    }

}

/* =========================
   TIMING BADGES
========================= */

.timing-badge {
    display:inline-block;

    padding:6px 10px;

    border-radius:20px;

    font-size:12px;
    font-weight:700;

    white-space:nowrap;
}

.timing-badge.late {
    color:#ffb84d;
    background:rgba(255,184,77,.12);
    border:1px solid rgba(255,184,77,.3);
}

.timing-badge.early {
    color:#55ffb0;
    background:rgba(0,255,150,.12);
    border:1px solid rgba(0,255,150,.3);
}

.timing-badge.ontime {
    color:#55ffb0;
    background:rgba(0,255,150,.12);
    border:1px solid rgba(0,255,150,.3);
}

.timing-badge.early-checkout {
    color:#ff6b6b;
    background:rgba(255,70,70,.12);
    border:1px solid rgba(255,70,70,.3);
}

.timing-badge.overtime {
    color:#60a5fa;
    background:rgba(96,165,250,.12);
    border:1px solid rgba(96,165,250,.3);
}

</style>

    </div>

</div>

</body>

</html>