<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

/* =========================
   FILTERS
========================= */

$date = $_GET["date"] ?? date("Y-m-d");
$employee_id = isset($_GET["employee_id"])
    ? (int)$_GET["employee_id"]
    : 0;

/* =========================
   EMPLOYEES
========================= */

$employees = [];

$employeeResult = $conn->query(
    "SELECT id, employee_code, name
     FROM employees
     ORDER BY name ASC"
);

if ($employeeResult) {
    while ($row = $employeeResult->fetch_assoc()) {
        $employees[] = $row;
    }
}

/* =========================
   CSV EXPORT
========================= */

if (isset($_GET["export"]) && $_GET["export"] === "csv") {

    header("Content-Type: text/csv; charset=utf-8");
    header(
        "Content-Disposition: attachment; filename=attendance_report_" .
        $date . ".csv"
    );

    $output = fopen("php://output", "w");

    fputcsv($output, [
        "Employee Code",
        "Employee Name",
        "Department",
        "Date",
        "Check In",
        "Check Out",
        "Status"
    ]);

    $sql = "
        SELECT
            e.employee_code,
            e.name,
            e.department,
            a.attendance_date,
            a.check_in,
            a.check_in_status,
            a.check_out,
            a.check_out_status
            a.status
        FROM attendance a
        INNER JOIN employees e
            ON e.id = a.employee_id
        WHERE a.attendance_date = ?
    ";

    if ($employee_id > 0) {
        $sql .= " AND a.employee_id = ?";
    }

    $sql .= " ORDER BY a.check_in ASC";

    $stmt = $conn->prepare($sql);

    if ($employee_id > 0) {
        $stmt->bind_param("si", $date, $employee_id);
    } else {
        $stmt->bind_param("s", $date);
    }

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        fputcsv($output, [
            $row["employee_code"],
            $row["name"],
            $row["department"],
            $row["attendance_date"],
            $row["check_in"] ?? "-",
            $row["check_out"] ?? "-",
            $row["status"]
        ]);
    }

    fclose($output);
    exit;
}

/* =========================
   ATTENDANCE DATA
========================= */

$sql = "
    SELECT
        e.employee_code,
        e.name,
        e.department,
        a.attendance_date,
        a.check_in,
        a.check_in_status,
        a.check_out,
        a.check_out_status,
        a.status
    FROM attendance a
    INNER JOIN employees e
        ON e.id = a.employee_id
    WHERE a.attendance_date = ?
";

if ($employee_id > 0) {
    $sql .= " AND a.employee_id = ?";
}

$sql .= " ORDER BY a.check_in ASC";

$stmt = $conn->prepare($sql);

if ($employee_id > 0) {
    $stmt->bind_param("si", $date, $employee_id);
} else {
    $stmt->bind_param("s", $date);
}

$stmt->execute();

$result = $stmt->get_result();

$records = [];

while ($row = $result->fetch_assoc()) {
    $records[] = $row;
}

/* =========================
   SUMMARY
========================= */

$totalEmployees = 0;
$presentCount = 0;
$absentCount = 0;

$countResult = $conn->query(
    "SELECT COUNT(*) AS total
     FROM employees
     WHERE status = 'Active'"
);

if ($countResult) {
    $totalEmployees =
        (int)$countResult->fetch_assoc()["total"];
}

if ($employee_id > 0) {

    $presentCount = count($records);
    $absentCount = $presentCount > 0 ? 0 : 1;

} else {

    $presentCount = count($records);

    $absentCount =
        max(0, $totalEmployees - $presentCount);
}

$attendancePercent =
    $totalEmployees > 0
        ? round(($presentCount / $totalEmployees) * 100)
        : 0;

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Attendance Reports | AI FaceAttend</title>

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
            circle at 15% 15%,
            rgba(0,234,255,.15),
            transparent 35%
        ),
        radial-gradient(
            circle at 85% 85%,
            rgba(120,0,255,.15),
            transparent 35%
        ),
        #050816;
}

.navbar {
    height: 75px;

    display: flex;
    align-items: center;
    justify-content: space-between;

    padding: 0 5%;

    background: rgba(255,255,255,.04);

    border-bottom:
        1px solid rgba(255,255,255,.1);

    backdrop-filter: blur(15px);
}

.logo {
    color: #00eaff;
    font-size: 24px;
    font-weight: bold;
}

.navbar a {
    color: white;
    text-decoration: none;
    margin-left: 22px;
    font-weight: bold;
}

.container {
    width: 92%;
    max-width: 1200px;
    margin: 40px auto;
}

.heading {
    margin-bottom: 25px;
}

.heading h1 {
    font-size: 32px;
    margin-bottom: 8px;
}

.heading p {
    color: #8f9bb8;
}

/* SUMMARY */

.summary {
    display: grid;
    grid-template-columns:
        repeat(4, 1fr);

    gap: 18px;

    margin-bottom: 25px;
}

.summary-card {
    padding: 22px;

    border-radius: 18px;

    background:
        rgba(255,255,255,.06);

    border:
        1px solid rgba(255,255,255,.1);

    backdrop-filter: blur(15px);
}

.summary-card h3 {
    color: #9ba6c0;
    font-size: 14px;
    margin-bottom: 10px;
}

.summary-number {
    font-size: 30px;
    font-weight: bold;
    color: #00eaff;
}

/* FILTER */

.filter-box {
    padding: 22px;

    border-radius: 18px;

    background:
        rgba(255,255,255,.06);

    border:
        1px solid rgba(255,255,255,.1);

    margin-bottom: 25px;
}

.filters {
    display: grid;

    grid-template-columns:
        1fr 1fr auto auto;

    gap: 15px;

    align-items: end;
}

.field label {
    display: block;

    color: #9ba6c0;

    font-size: 13px;

    margin-bottom: 7px;
}

input,
select {
    width: 100%;

    padding: 13px;

    border-radius: 9px;

    border:
        1px solid rgba(255,255,255,.15);

    background: #0f172a;

    color: white;

    outline: none;
}

button,
.export-btn {
    border: none;

    padding: 13px 20px;

    border-radius: 9px;

    font-weight: bold;

    cursor: pointer;

    text-decoration: none;

    display: inline-block;
}

.filter-btn {
    background: #00eaff;
    color: #06202b;
}

.reset-btn {
    background: #374151;
    color: white;
}

.export-btn {
    background: #22c55e;
    color: white;

    margin-left: 10px;
}

/* TABLE */

.table-box {
    padding: 22px;

    border-radius: 18px;

    background:
        rgba(255,255,255,.05);

    border:
        1px solid rgba(255,255,255,.1);

    overflow-x: auto;
}

table {
    width: 100%;

    border-collapse: collapse;

    min-width: 800px;
}

th {
    text-align: left;

    padding: 15px;

    color: #00eaff;

    border-bottom:
        1px solid rgba(255,255,255,.15);
}

td {
    padding: 15px;

    color: #dbe4f5;

    border-bottom:
        1px solid rgba(255,255,255,.08);
}

tr:hover {
    background:
        rgba(0,234,255,.04);
}

.status {
    display: inline-block;

    padding: 6px 12px;

    border-radius: 20px;

    font-size: 12px;

    font-weight: bold;
}

.present {
    background:
        rgba(34,197,94,.15);

    color: #86efac;

    border:
        1px solid #22c55e;
}

.absent {
    background:
        rgba(239,68,68,.15);

    color: #fca5a5;

    border:
        1px solid #ef4444;
}

.no-data {
    text-align: center;

    padding: 45px;

    color: #8f9bb8;
}

@media(max-width:900px) {

    .summary {
        grid-template-columns:
            repeat(2,1fr);
    }

    .filters {
        grid-template-columns:
            1fr 1fr;
    }
}

@media(max-width:600px) {

    .summary {
        grid-template-columns: 1fr;
    }

    .filters {
        grid-template-columns: 1fr;
    }

    .navbar a {
        margin-left: 8px;
        font-size: 13px;
    }

    .heading h1 {
        font-size: 25px;
    }
}
.pdf-btn {
    background: #ef4444;
    color: white;

    margin-left: 10px;

    border: none;

    padding: 13px 20px;

    border-radius: 9px;

    font-weight: bold;

    cursor: pointer;

    text-decoration: none;

    display: inline-block;
}

.timing-badge {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 20px;
    background: rgba(255,255,255,0.10);
    border: 1px solid rgba(255,255,255,0.15);
    white-space: nowrap;
    font-size: 13px;
    font-weight: 600;
}
</style>

</head>

<body>

<!-- NAVBAR -->

<nav class="navbar">

    <div class="logo">
        🤖 AI FaceAttend
    </div>

    <div>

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

    <!-- HEADING -->

    <div class="heading">

        <h1>
            📊 Attendance Reports
        </h1>

        <p>
            View and export employee attendance records.
        </p>

    </div>


    <!-- SUMMARY -->

    <div class="summary">

        <div class="summary-card">

            <h3>
                Total Employees
            </h3>

            <div class="summary-number">
                <?= $totalEmployees ?>
            </div>

        </div>


        <div class="summary-card">

            <h3>
                Present
            </h3>

            <div class="summary-number">
                <?= $presentCount ?>
            </div>

        </div>


        <div class="summary-card">

            <h3>
                Absent
            </h3>

            <div class="summary-number">
                <?= $absentCount ?>
            </div>

        </div>


        <div class="summary-card">

            <h3>
                Attendance
            </h3>

            <div class="summary-number">
                <?= $attendancePercent ?>%
            </div>

        </div>

    </div>


    <!-- FILTER -->

    <div class="filter-box">

        <form method="GET">

            <div class="filters">

                <div class="field">

                    <label>
                        Select Date
                    </label>

                    <input
                        type="date"
                        name="date"
                        value="<?= htmlspecialchars($date) ?>"
                    >

                </div>


                <div class="field">

                    <label>
                        Select Employee
                    </label>

                    <select name="employee_id">

                        <option value="0">
                            All Employees
                        </option>

                        <?php foreach ($employees as $emp): ?>

                            <option
                                value="<?= $emp["id"] ?>"
                                <?= $employee_id == $emp["id"]
                                    ? "selected"
                                    : "" ?>
                            >

                                <?= htmlspecialchars(
                                    $emp["employee_code"]
                                ) ?>

                                -
                                <?= htmlspecialchars(
                                    $emp["name"]
                                ) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <button
                    type="submit"
                    class="filter-btn">

                    🔎 Filter

                </button>


                <a
                    href="attendance_reports.php"
                    class="reset-btn">

                    Reset

                </a>

            </div>

        </form>


        <div style="margin-top:18px;">

            <a
                href="?date=<?= urlencode($date) ?>&employee_id=<?= $employee_id ?>&export=csv"
                class="export-btn">

                📥 Export CSV

            </a>

        </div>

<a
    href="monthly_attendance_pdf.php?month=<?= date('Y-m') ?>"
    target="_blank"
    class="pdf-btn">

    📄 Monthly PDF Report

</a>
    </div>


    <!-- TABLE -->

    <div class="table-box">

        <table>

            <thead>

                <tr>

                    <th>
                        Employee Code
                    </th>

                    <th>
                        Employee
                    </th>

                    <th>
                        Department
                    </th>

                    <th>
                        Date
                    </th>

                    <th>
                        Check In
                    </th>
                    <th>
                        Check-In Timing
                    </th>

                    <th>
                        Check Out
                    </th>

                    <th>
                        Check-Out Timing
                    </th>

                    <th>
                        Status
                    </th>

                </tr>

            </thead>

            <tbody>

            <?php if (count($records) > 0): ?>

                <?php foreach ($records as $row): ?>

                    <tr>

                        <td>
                            <?= htmlspecialchars(
                                $row["employee_code"]
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $row["name"]
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $row["department"]
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $row["attendance_date"]
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $row["check_in"] ?? "-"
                            ) ?>
                        </td>
                       
                        <td>
    <?php
    $checkInStatus = $row['check_in_status'] ?? '';

    if ($checkInStatus === 'Early') {
        $minutes = max(
            0,
            floor(
                (
                    strtotime($row['attendance_date'] . ' 09:00:00')
                    - strtotime($row['attendance_date'] . ' ' . $row['check_in'])
                ) / 60
            )
        );

        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        if ($hours > 0 && $mins > 0) {
            $text = "🟢 Early {$hours}h {$mins}m";
        } elseif ($hours > 0) {
            $text = "🟢 Early {$hours}h";
        } else {
            $text = "🟢 Early {$mins}m";
        }

    } elseif ($checkInStatus === 'Late') {

        $minutes = max(
            0,
            floor(
                (
                    strtotime($row['attendance_date'] . ' ' . $row['check_in'])
                    - strtotime($row['attendance_date'] . ' 09:00:00')
                ) / 60
            )
        );

        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        if ($hours > 0 && $mins > 0) {
            $text = "🟠 Late {$hours}h {$mins}m";
        } elseif ($hours > 0) {
            $text = "🟠 Late {$hours}h";
        } else {
            $text = "🟠 Late {$mins}m";
        }

    } else {
        $text = "🟢 On Time";
    }
    ?>

    <span class="timing-badge">
        <?= htmlspecialchars($text) ?>
    </span>
</td>

                        <td>
                            <?= htmlspecialchars(
                                $row["check_out"] ?? "-"
                            ) ?>
                        </td>

<td>
    <?php
    $checkOutStatus = $row['check_out_status'] ?? '';

    if (empty($row['check_out'])) {

        $text = "—";

    } elseif ($checkOutStatus === 'Early Checkout') {

        $minutes = max(
            0,
            floor(
                (
                    strtotime($row['attendance_date'] . ' 17:00:00')
                    - strtotime($row['attendance_date'] . ' ' . $row['check_out'])
                ) / 60
            )
        );

        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        if ($hours > 0 && $mins > 0) {
            $text = "🔴 Early Checkout {$hours}h {$mins}m";
        } elseif ($hours > 0) {
            $text = "🔴 Early Checkout {$hours}h";
        } else {
            $text = "🔴 Early Checkout {$mins}m";
        }

    } elseif ($checkOutStatus === 'Overtime') {

        $minutes = max(
            0,
            floor(
                (
                    strtotime($row['attendance_date'] . ' ' . $row['check_out'])
                    - strtotime($row['attendance_date'] . ' 17:00:00')
                ) / 60
            )
        );

        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        if ($hours > 0 && $mins > 0) {
            $text = "🔵 Overtime {$hours}h {$mins}m";
        } elseif ($hours > 0) {
            $text = "🔵 Overtime {$hours}h";
        } else {
            $text = "🔵 Overtime {$mins}m";
        }

    } else {

        $text = "🟢 On Time";
    }
    ?>

    <span class="timing-badge">
        <?= htmlspecialchars($text) ?>
    </span>
</td>

                        <td>

                            <?php if (
                                strtolower($row["status"])
                                === "present"
                            ): ?>

                                <span class="status present">
                                    🟢 Present
                                </span>

                            <?php else: ?>

                                <span class="status absent">
                                    🔴 Absent
                                </span>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>

                    <td
                        colspan="7"
                        class="no-data">

                        📭 No attendance records found
                        for this date.

                    </td>

                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>

</html>