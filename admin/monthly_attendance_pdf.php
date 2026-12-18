<?php

session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

$month = $_GET["month"] ?? date("Y-m");

$monthStart = $month . "-01";
$monthEnd = date(
    "Y-m-t",
    strtotime($monthStart)
);

$monthName = date(
    "F Y",
    strtotime($monthStart)
);


/* =========================
   EMPLOYEES
========================= */

$employees = [];

$employeeResult = $conn->query("
    SELECT
        id,
        employee_code,
        name,
        department
    FROM employees
    WHERE status = 'Active'
    ORDER BY name ASC
");

while ($row = $employeeResult->fetch_assoc()) {
    $employees[] = $row;
}


/* =========================
   MONTHLY ATTENDANCE
========================= */

$attendance = [];

$stmt = $conn->prepare("
    SELECT
        employee_id,
        attendance_date,
        check_in,
        check_out,
        status
    FROM attendance
    WHERE attendance_date BETWEEN ? AND ?
    ORDER BY attendance_date ASC
");

$stmt->bind_param(
    "ss",
    $monthStart,
    $monthEnd
);

$stmt->execute();

$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {

    $attendance[
        (int)$row["employee_id"]
    ][
        $row["attendance_date"]
    ] = $row;
}

$stmt->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<title>
AI FaceAttend - Monthly Attendance Report
</title>

<style>

* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #ffffff;
    color: #111827;
    margin: 0;
    padding: 30px;
}

.report-header {
    text-align: center;
    margin-bottom: 30px;
}

.report-header h1 {
    margin: 0;
    font-size: 28px;
}

.report-header h2 {
    margin: 8px 0;
    color: #2563eb;
}

.report-header p {
    margin: 5px 0;
    color: #6b7280;
}

.employee-report {
    margin-bottom: 40px;
    page-break-inside: avoid;
}

.employee-header {
    background: #f1f5f9;
    border: 1px solid #d1d5db;
    padding: 15px;
    border-radius: 8px 8px 0 0;
}

.employee-header h3 {
    margin: 0 0 8px;
    font-size: 20px;
}

.employee-info {
    display: flex;
    gap: 30px;
    flex-wrap: wrap;
    font-size: 14px;
}

.summary {
    margin-top: 10px;
    font-weight: bold;
}

.present-text {
    color: #15803d;
}

.no-record {
    padding: 15px;
    border: 1px solid #d1d5db;
    border-top: none;
    color: #6b7280;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th {
    background: #1e293b;
    color: white;
    padding: 10px;
    text-align: left;
    font-size: 13px;
}

td {
    padding: 9px 10px;
    border: 1px solid #d1d5db;
    font-size: 13px;
}

.present {
    color: #15803d;
    font-weight: bold;
}

.absent {
    color: #dc2626;
    font-weight: bold;
}

.footer {
    text-align: center;
    margin-top: 30px;
    padding-top: 15px;
    border-top: 1px solid #d1d5db;
    color: #6b7280;
    font-size: 12px;
}

.print-button {
    position: fixed;
    top: 20px;
    right: 20px;

    background: #2563eb;
    color: white;

    border: none;
    padding: 12px 20px;

    border-radius: 8px;
    cursor: pointer;

    font-weight: bold;
}

@media print {

    body {
        padding: 10px;
    }

    .print-button {
        display: none;
    }

    .employee-report {
        page-break-inside: avoid;
    }

}

</style>

</head>

<body>

<button
    class="print-button"
    onclick="window.print()">

    📄 Save / Print PDF

</button>


<div class="report-header">

    <h1>
        🤖 AI FaceAttend
    </h1>

    <h2>
        Monthly Attendance Report
    </h2>

    <p>
        <?= htmlspecialchars($monthName) ?>
    </p>

    <p>
        Generated on
        <?= date("d-m-Y h:i A") ?>
    </p>

</div>


<?php foreach ($employees as $employee): ?>

<?php

$employeeId =
    (int)$employee["id"];

$employeeAttendance =
    $attendance[$employeeId] ?? [];

$presentDays = 0;

foreach ($employeeAttendance as $record) {

    if (
        strtolower($record["status"])
        === "present"
    ) {
        $presentDays++;
    }

}

?>


<div class="employee-report">

    <div class="employee-header">

        <h3>
            <?= htmlspecialchars(
                $employee["name"]
            ) ?>
        </h3>

        <div class="employee-info">

            <span>
                <strong>Employee Code:</strong>
                <?= htmlspecialchars(
                    $employee["employee_code"]
                ) ?>
            </span>

            <span>
                <strong>Department:</strong>
                <?= htmlspecialchars(
                    $employee["department"] ?? "-"
                ) ?>
            </span>

        </div>

        <div class="summary">

            Present Days:
            <span class="present-text">
                <?= $presentDays ?>
            </span>

        </div>

    </div>


    <?php if ($presentDays > 0): ?>

    <table>

        <thead>

            <tr>

                <th>Date</th>

                <th>Check In</th>

                <th>Check Out</th>

                <th>Status</th>

            </tr>

        </thead>

        <tbody>

        <?php foreach (
            $employeeAttendance
            as $date => $record
        ): ?>

            <tr>

                <td>
                    <?= date(
                        "d-m-Y",
                        strtotime($date)
                    ) ?>
                </td>

                <td>
                    <?= htmlspecialchars(
                        $record["check_in"] ?? "-"
                    ) ?>
                </td>

                <td>
                    <?= htmlspecialchars(
                        $record["check_out"] ?? "-"
                    ) ?>
                </td>

                <td>

                    <?php if (
                        strtolower(
                            $record["status"]
                        ) === "present"
                    ): ?>

                        <span class="present">
                            🟢 Present
                        </span>

                    <?php else: ?>

                        <span class="absent">
                            🔴
                            <?= htmlspecialchars(
                                $record["status"]
                            ) ?>
                        </span>

                    <?php endif; ?>

                </td>

            </tr>

        <?php endforeach; ?>

        </tbody>

    </table>

    <?php else: ?>

        <div class="no-record">
            No attendance records found
            for this employee in this month.
        </div>

    <?php endif; ?>

</div>

<?php endforeach; ?>


<div class="footer">

    AI FaceAttend —
    AI Based Face Recognition Attendance System

</div>

</body>

</html>