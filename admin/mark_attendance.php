<?php

session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

header("Content-Type: application/json");

/*
|--------------------------------------------------------------------------
| INDIA TIMEZONE
|--------------------------------------------------------------------------
*/

date_default_timezone_set("Asia/Kolkata");


/*
|--------------------------------------------------------------------------
| GET EMPLOYEE ID
|--------------------------------------------------------------------------
*/

$employee_id = isset($_POST["employee_id"])
    ? (int) $_POST["employee_id"]
    : 0;


if ($employee_id <= 0) {

    echo json_encode([
        "success" => false,
        "message" => "Invalid employee."
    ]);

    exit;
}


/*
|--------------------------------------------------------------------------
| CHECK EMPLOYEE
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare(
    "SELECT id, name, employee_code
     FROM employees
     WHERE id = ?
     AND status = 'Active'"
);

$stmt->bind_param("i", $employee_id);

$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {

    echo json_encode([
        "success" => false,
        "message" => "Employee not found."
    ]);

    exit;
}

$employee = $result->fetch_assoc();

$stmt->close();


/*
|--------------------------------------------------------------------------
| TODAY
|--------------------------------------------------------------------------
*/

$today = date("Y-m-d");
$currentTime = date("H:i:s");


/*
|--------------------------------------------------------------------------
| CHECK TODAY'S ATTENDANCE
|--------------------------------------------------------------------------
*/

$stmt = $conn->prepare(
    "SELECT id, check_in, check_out, status
     FROM attendance
     WHERE employee_id = ?
     AND attendance_date = ?
     LIMIT 1"
);

$stmt->bind_param(
    "is",
    $employee_id,
    $today
);

$stmt->execute();

$result = $stmt->get_result();


/*
|--------------------------------------------------------------------------
| FIRST TIME → CHECK IN
|--------------------------------------------------------------------------
*/

if ($result->num_rows === 0) {

    $stmt->close();

    $insert = $conn->prepare(
        "INSERT INTO attendance
        (
            employee_id,
            attendance_date,
            check_in,
            status
        )
        VALUES (?, ?, ?, 'Present')"
    );

    $insert->bind_param(
        "iss",
        $employee_id,
        $today,
        $currentTime
    );


    if ($insert->execute()) {

        echo json_encode([
            "success" => true,
            "action" => "check_in",
            "message" =>
                $employee["name"] .
                " attendance marked successfully at " .
                date("h:i A")
        ]);

    } else {

        echo json_encode([
            "success" => false,
            "message" => "Unable to mark check-in."
        ]);
    }

    $insert->close();
    $conn->close();

    exit;
}


/*
|--------------------------------------------------------------------------
| EXISTING ATTENDANCE
|--------------------------------------------------------------------------
*/

$attendance = $result->fetch_assoc();

$stmt->close();


/*
|--------------------------------------------------------------------------
| CHECK-IN EXISTS BUT CHECK-OUT EMPTY
| → CHECK OUT
|--------------------------------------------------------------------------
*/

if (
    !empty($attendance["check_in"]) &&
    empty($attendance["check_out"])
) {

    $update = $conn->prepare(
        "UPDATE attendance
         SET check_out = ?
         WHERE id = ?"
    );

    $update->bind_param(
        "si",
        $currentTime,
        $attendance["id"]
    );


    if ($update->execute()) {

        echo json_encode([
            "success" => true,
            "action" => "check_out",
            "message" =>
                $employee["name"] .
                " check-out marked successfully at " .
                date("h:i A")
        ]);

    } else {

        echo json_encode([
            "success" => false,
            "message" => "Unable to mark check-out."
        ]);
    }


    $update->close();
    $conn->close();

    exit;
}


/*
|--------------------------------------------------------------------------
| BOTH CHECK-IN AND CHECK-OUT ALREADY EXIST
|--------------------------------------------------------------------------
*/

echo json_encode([
    "success" => false,
    "action" => "completed",
    "message" =>
        $employee["name"] .
        " has already completed today's attendance."
]);


$conn->close();

?>