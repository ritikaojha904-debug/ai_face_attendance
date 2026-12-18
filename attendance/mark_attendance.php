<?php

session_start();
header('Content-Type: application/json');

date_default_timezone_set('Asia/Kolkata');

require_once "../config/database.php";

/* =========================
   BASIC VALIDATION
========================= */

if (!isset($_SESSION['employee_id'])) {
    echo json_encode([
        "success" => false,
        "message" => "❌ Employee session not found. Please login again."
    ]);
    exit;
}

$employeeId = (int) $_SESSION['employee_id'];

$latitude  = isset($_POST['latitude']) ? (float) $_POST['latitude'] : 0;
$longitude = isset($_POST['longitude']) ? (float) $_POST['longitude'] : 0;

if ($latitude == 0 || $longitude == 0) {
    echo json_encode([
        "success" => false,
        "message" => "❌ Location not available. Please allow GPS permission."
    ]);
    exit;
}

/* =========================
   CURRENT DATE & TIME
========================= */

$today = date("Y-m-d");
$currentTime = date("H:i:s");
$displayTime = date("h:i A");

/* Office timing */
$officeCheckIn = "09:00:00";
$officeCheckOut = "17:00:00";

/* =========================
   GPS LOCATION VALIDATION
========================= */

$locationStmt = $conn->prepare("
    SELECT id, location_name, latitude, longitude, radius_meters
    FROM attendance_locations
    WHERE status = 'Active'
");

$locationStmt->execute();
$locationResult = $locationStmt->get_result();

$insideLocation = false;
$matchedLocation = "";

while ($location = $locationResult->fetch_assoc()) {

    $earthRadius = 6371000;

    $lat1 = deg2rad($latitude);
    $lat2 = deg2rad((float)$location['latitude']);

    $latDiff = deg2rad(
        (float)$location['latitude'] - $latitude
    );

    $lonDiff = deg2rad(
        (float)$location['longitude'] - $longitude
    );

    $a =
        sin($latDiff / 2) * sin($latDiff / 2)
        +
        cos($lat1) *
        cos($lat2) *
        sin($lonDiff / 2) *
        sin($lonDiff / 2);

    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

    $distance = $earthRadius * $c;

    if ($distance <= (int)$location['radius_meters']) {
        $insideLocation = true;
        $matchedLocation = $location['location_name'];
        break;
    }
}

$locationStmt->close();

if (!$insideLocation) {

    echo json_encode([
        "success" => false,
        "message" => "❌ You are outside the allowed attendance location."
    ]);

    exit;
}

/* =========================
   CHECK TODAY'S ATTENDANCE
========================= */

$attendanceStmt = $conn->prepare("
    SELECT id, check_in, check_in_status, check_out, check_out_status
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

$result = $attendanceStmt->get_result();
$attendance = $result->fetch_assoc();

/* =====================================================
   FIRST SCAN = CHECK-IN
===================================================== */

if (!$attendance) {

    /* Determine Check-In Timing */

    if ($currentTime < $officeCheckIn) {

        $checkInStatus = "Early";

        $diffSeconds =
            strtotime($today . " " . $officeCheckIn)
            -
            strtotime($today . " " . $currentTime);

        $minutes = (int) floor($diffSeconds / 60);

        if ($minutes > 0) {
            $timingMessage = "🟢 Early by " . $minutes . " minutes";
        } else {
            $timingMessage = "🟢 Early";
        }

    } elseif ($currentTime == $officeCheckIn) {

        $checkInStatus = "On Time";
        $timingMessage = "🟢 On Time";

    } else {

        $checkInStatus = "Late";

        $diffSeconds =
            strtotime($today . " " . $currentTime)
            -
            strtotime($today . " " . $officeCheckIn);

        $minutes = (int) floor($diffSeconds / 60);

        if ($minutes > 0) {
            $timingMessage = "🟠 Late by " . $minutes . " minutes";
        } else {
            $timingMessage = "🟠 Late";
        }
    }

    /* Insert Check-In */

    $insertStmt = $conn->prepare("
        INSERT INTO attendance
        (
            employee_id,
            attendance_date,
            check_in,
            check_in_status,
            check_out,
            check_out_status,
            status
        )
        VALUES
        (
            ?,
            ?,
            ?,
            ?,
            NULL,
            NULL,
            'Present'
        )
    ");

    $insertStmt->bind_param(
        "isss",
        $employeeId,
        $today,
        $currentTime,
        $checkInStatus
    );

    if ($insertStmt->execute()) {

        echo json_encode([
            "success" => true,
            "type" => "check_in",
            "message" => "✅ Check-In successful!",
            "time" => $displayTime,
            "timing_status" => $checkInStatus,
            "timing_message" => $timingMessage,
            "location" => $matchedLocation
        ]);

    } else {

        echo json_encode([
            "success" => false,
            "message" => "❌ Check-In failed. Please try again."
        ]);
    }

    $insertStmt->close();
    $attendanceStmt->close();
    $conn->close();

    exit;
}

/* =====================================================
   SECOND SCAN = CHECK-OUT
===================================================== */

if (
    !empty($attendance['check_in']) &&
    empty($attendance['check_out'])
) {

    /* Determine Check-Out Timing */

    if ($currentTime < $officeCheckOut) {

        $checkOutStatus = "Early Checkout";

        $diffSeconds =
            strtotime($today . " " . $officeCheckOut)
            -
            strtotime($today . " " . $currentTime);

        $minutes = (int) floor($diffSeconds / 60);

        if ($minutes > 0) {
            $timingMessage =
                "🔴 Early Checkout by " . $minutes . " minutes";
        } else {
            $timingMessage = "🔴 Early Checkout";
        }

    } elseif ($currentTime == $officeCheckOut) {

        $checkOutStatus = "On Time";
        $timingMessage = "🟢 On Time";

    } else {

        $checkOutStatus = "Overtime";

        $diffSeconds =
            strtotime($today . " " . $currentTime)
            -
            strtotime($today . " " . $officeCheckOut);

        $minutes = (int) floor($diffSeconds / 60);

        if ($minutes > 0) {
            $timingMessage =
                "🔵 Overtime by " . $minutes . " minutes";
        } else {
            $timingMessage = "🔵 Overtime";
        }
    }

    /* Update Check-Out */

    $updateStmt = $conn->prepare("
        UPDATE attendance
        SET
            check_out = ?,
            check_out_status = ?
        WHERE id = ?
    ");

    $updateStmt->bind_param(
        "ssi",
        $currentTime,
        $checkOutStatus,
        $attendance['id']
    );

    if ($updateStmt->execute()) {

        echo json_encode([
            "success" => true,
            "type" => "check_out",
            "message" => "✅ Check-Out successful!",
            "time" => $displayTime,
            "timing_status" => $checkOutStatus,
            "timing_message" => $timingMessage,
            "location" => $matchedLocation
        ]);

    } else {

        echo json_encode([
            "success" => false,
            "message" => "❌ Check-Out failed. Please try again."
        ]);
    }

    $updateStmt->close();
    $attendanceStmt->close();
    $conn->close();

    exit;
}

/* =====================================================
   THIRD SCAN = COMPLETED
===================================================== */

if (
    !empty($attendance['check_in']) &&
    !empty($attendance['check_out'])
) {

    echo json_encode([
        "success" => false,
        "type" => "completed",
        "message" => "⚠️ Today's attendance is already completed."
    ]);

    $attendanceStmt->close();
    $conn->close();

    exit;
}

/* =========================
   FALLBACK
========================= */

echo json_encode([
    "success" => false,
    "message" => "❌ Unable to process attendance."
]);

$attendanceStmt->close();
$conn->close();

?>