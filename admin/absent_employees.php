<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

/*
|--------------------------------------------------------------------------
| TODAY'S ABSENT EMPLOYEES
|--------------------------------------------------------------------------
*/

$today = date("Y-m-d");

$sql = "
    SELECT
        e.id,
        e.employee_code,
        e.name,
        e.department
    FROM employees e
    LEFT JOIN attendance a
        ON e.id = a.employee_id
        AND a.attendance_date = ?
        AND a.status = 'Present'
    WHERE e.status = 'Active'
      AND a.id IS NULL
    ORDER BY e.name ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $today);
$stmt->execute();

$result = $stmt->get_result();

$absentEmployees = [];

while ($row = $result->fetch_assoc()) {
    $absentEmployees[] = $row;
}

$stmt->close();
$conn->close();

$totalAbsent = count($absentEmployees);
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Absent Employees | AI FaceAttend</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {

    min-height: 100vh;

    font-family: Arial, sans-serif;

    color: white;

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

.navbar {

    height: 75px;

    display: flex;

    justify-content: space-between;

    align-items: center;

    padding: 0 6%;

    background: rgba(255,255,255,.04);

    border-bottom:
        1px solid rgba(255,255,255,.1);

    backdrop-filter: blur(15px);
}

.logo {

    font-size: 25px;

    font-weight: bold;

    color: #00eaff;
}

.nav-links {

    display: flex;

    gap: 25px;
}

.nav-links a {

    color: white;

    text-decoration: none;

    font-weight: bold;
}

.nav-links a:hover {

    color: #00eaff;
}


/* CONTAINER */

.container {

    width: 92%;

    max-width: 1100px;

    margin: 45px auto;
}


/* HEADING */

.heading {

    margin-bottom: 30px;
}

.heading h1 {

    font-size: 34px;

    margin-bottom: 8px;
}

.heading p {

    color: #8f9bb8;
}


/* SUMMARY */

.summary {

    padding: 25px;

    margin-bottom: 25px;

    border-radius: 18px;

    background:
        rgba(239,68,68,.12);

    border:
        1px solid rgba(239,68,68,.35);
}

.summary h2 {

    color: #fca5a5;

    margin-bottom: 8px;
}

.summary-number {

    font-size: 36px;

    font-weight: bold;

    color: #ef4444;
}


/* TABLE CARD */

.card {

    padding: 25px;

    border-radius: 20px;

    background:
        rgba(255,255,255,.06);

    border:
        1px solid rgba(255,255,255,.12);

    backdrop-filter: blur(15px);

    overflow-x: auto;
}


/* TABLE */

table {

    width: 100%;

    border-collapse: collapse;
}

th {

    padding: 16px;

    text-align: left;

    color: #67e8f9;

    background:
        rgba(0,234,255,.08);
}

td {

    padding: 16px;

    border-bottom:
        1px solid rgba(255,255,255,.08);

    color: #e5e7eb;
}

tr:hover {

    background:
        rgba(255,255,255,.04);
}


/* STATUS */

.status {

    display: inline-block;

    padding: 7px 14px;

    border-radius: 20px;

    background:
        rgba(239,68,68,.15);

    border:
        1px solid #ef4444;

    color: #fca5a5;

    font-size: 13px;

    font-weight: bold;
}


/* EMPTY */

.empty {

    text-align: center;

    padding: 50px 20px;

    color: #86efac;

    font-size: 18px;
}


/* BACK BUTTON */

.back {

    display: inline-block;

    margin-top: 25px;

    padding: 12px 22px;

    border-radius: 10px;

    background: #00eaff;

    color: #02131a;

    text-decoration: none;

    font-weight: bold;
}

.back:hover {

    transform: translateY(-2px);
}


/* MOBILE */

@media(max-width:600px) {

    .heading h1 {
        font-size: 26px;
    }

    .nav-links {
        gap: 10px;
    }

    .nav-links a {
        font-size: 13px;
    }

    th, td {
        padding: 10px;
        font-size: 13px;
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
            ❌ Absent Employees
        </h1>

        <p>
            Employees who have not marked attendance today.
        </p>

    </div>


    <div class="summary">

        <h2>
            Today's Absence
        </h2>

        <div class="summary-number">
            <?= $totalAbsent ?>
        </div>

    </div>


    <div class="card">

        <?php if ($totalAbsent > 0): ?>

            <table>

                <thead>

                    <tr>

                        <th>
                            Employee Code
                        </th>

                        <th>
                            Employee Name
                        </th>

                        <th>
                            Department
                        </th>

                        <th>
                            Status
                        </th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($absentEmployees as $employee): ?>

                        <tr>

                            <td>
                                <?= htmlspecialchars(
                                    $employee["employee_code"]
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $employee["name"]
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $employee["department"]
                                ) ?>
                            </td>

                            <td>

                                <span class="status">
                                    Absent
                                </span>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php else: ?>

            <div class="empty">

                ✅ All active employees are present today!

            </div>

        <?php endif; ?>


        <a
            href="dashboard.php"
            class="back">

            ← Back to Dashboard

        </a>

    </div>

</div>

</body>

</html>