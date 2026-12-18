<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

$message = "";
$messageType = "";

/* =========================
   ADD LOCATION
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_location"])) {

    $location_name = trim($_POST["location_name"]);
    $latitude = trim($_POST["latitude"]);
    $longitude = trim($_POST["longitude"]);
    $radius_meters = (int) $_POST["radius_meters"];
    $status = $_POST["status"];

    if (
        $location_name === "" ||
        $latitude === "" ||
        $longitude === "" ||
        $radius_meters <= 0
    ) {

        $message = "Please fill all required fields.";
        $messageType = "error";

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO attendance_locations
            (location_name, latitude, longitude, radius_meters, status)
            VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "sddis",
            $location_name,
            $latitude,
            $longitude,
            $radius_meters,
            $status
        );

        if ($stmt->execute()) {

            $message = "Location added successfully.";
            $messageType = "success";

        } else {

            $message = "Failed to add location.";
            $messageType = "error";
        }

        $stmt->close();
    }
}


/* =========================
   TOGGLE LOCATION STATUS
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["toggle_status"])) {

    $id = (int) $_POST["location_id"];

    $stmt = $conn->prepare(
        "UPDATE attendance_locations
         SET status = IF(status='Active','Inactive','Active')
         WHERE id = ?"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    $message = "Location status updated.";
    $messageType = "success";
}


/* =========================
   DELETE LOCATION
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_location"])) {

    $id = (int) $_POST["location_id"];

    $stmt = $conn->prepare(
        "DELETE FROM attendance_locations WHERE id = ?"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    $message = "Location deleted successfully.";
    $messageType = "success";
}


/* =========================
   FETCH ALL LOCATIONS
========================= */

$locations = [];

$result = $conn->query(
    "SELECT *
     FROM attendance_locations
     ORDER BY id ASC"
);

if ($result) {

    while ($row = $result->fetch_assoc()) {
        $locations[] = $row;
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Location Management | AI FaceAttend</title>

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
        radial-gradient(
            circle at 10% 10%,
            rgba(0,234,255,.12),
            transparent 30%
        ),
        radial-gradient(
            circle at 90% 90%,
            rgba(120,0,255,.12),
            transparent 30%
        ),
        #050816;

    color:white;
}


/* =========================
   NAVBAR
========================= */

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

.nav-links{

    display:flex;

    gap:25px;

    align-items:center;
}

.nav-links a{

    color:white;

    text-decoration:none;

    font-weight:bold;

    font-size:14px;
}

.nav-links a:hover{

    color:#00eaff;
}

.logout{

    color:#ff7b7b !important;
}


/* =========================
   CONTAINER
========================= */

.container{

    width:90%;

    max-width:1200px;

    margin:40px auto;
}

.header{

    margin-bottom:25px;
}

.header h1{

    font-size:32px;

    margin-bottom:8px;
}

.header p{

    color:#8f9bb8;
}


/* =========================
   MESSAGE
========================= */

.message{

    padding:14px 18px;

    border-radius:10px;

    margin-bottom:20px;

    font-weight:bold;
}

.success{

    background:rgba(34,197,94,.15);

    border:1px solid rgba(34,197,94,.5);

    color:#86efac;
}

.error{

    background:rgba(239,68,68,.15);

    border:1px solid rgba(239,68,68,.5);

    color:#fca5a5;
}


/* =========================
   ADD FORM
========================= */

.form-box{

    padding:25px;

    border-radius:18px;

    background:rgba(255,255,255,.06);

    border:1px solid rgba(255,255,255,.1);

    backdrop-filter:blur(15px);

    margin-bottom:30px;
}

.form-title{

    color:#00eaff;

    font-size:21px;

    margin-bottom:20px;
}

.form-grid{

    display:grid;

    grid-template-columns:2fr 1fr 1fr 1fr 1fr;

    gap:15px;

    align-items:end;
}

.field label{

    display:block;

    color:#9ba6c0;

    font-size:13px;

    margin-bottom:7px;
}

.field input,
.field select{

    width:100%;

    padding:12px;

    border-radius:8px;

    border:1px solid rgba(255,255,255,.15);

    background:#11182b;

    color:white;

    outline:none;
}

.field input:focus,
.field select:focus{

    border-color:#00eaff;
}

.add-btn{

    padding:12px;

    border:none;

    border-radius:8px;

    background:#00eaff;

    color:#031016;

    font-weight:bold;

    cursor:pointer;
}

.add-btn:hover{

    box-shadow:0 0 20px rgba(0,234,255,.4);
}


/* =========================
   LOCATION LIST
========================= */

.list-box{

    padding:25px;

    border-radius:18px;

    background:rgba(255,255,255,.06);

    border:1px solid rgba(255,255,255,.1);

    backdrop-filter:blur(15px);
}

.list-title{

    color:#00eaff;

    font-size:21px;

    margin-bottom:20px;
}

.location-grid{

    display:grid;

    grid-template-columns:repeat(3,1fr);

    gap:20px;
}

.location-card{

    padding:22px;

    border-radius:16px;

    background:rgba(255,255,255,.05);

    border:1px solid rgba(255,255,255,.1);

    transition:.3s;
}

.location-card:hover{

    transform:translateY(-5px);

    border-color:rgba(0,234,255,.4);

    box-shadow:0 0 25px rgba(0,234,255,.08);
}

.location-icon{

    font-size:30px;

    margin-bottom:12px;
}

.location-name{

    font-size:18px;

    font-weight:bold;

    margin-bottom:15px;

    color:white;
}

.info{

    margin:8px 0;

    font-size:13px;

    color:#9ba6c0;
}

.info strong{

    color:#dbe4ff;
}

.status{

    display:inline-block;

    margin-top:10px;

    padding:6px 12px;

    border-radius:20px;

    font-size:12px;

    font-weight:bold;
}

.active{

    background:rgba(34,197,94,.15);

    color:#86efac;

    border:1px solid rgba(34,197,94,.4);
}

.inactive{

    background:rgba(239,68,68,.15);

    color:#fca5a5;

    border:1px solid rgba(239,68,68,.4);
}

.actions{

    display:flex;

    gap:10px;

    margin-top:18px;
}

.small-btn{

    padding:9px 13px;

    border-radius:7px;

    border:none;

    cursor:pointer;

    font-size:12px;

    font-weight:bold;
}

.toggle-btn{

    background:#2563eb;

    color:white;
}

.delete-btn{

    background:#dc2626;

    color:white;
}

.small-btn:hover{

    opacity:.85;
}


/* =========================
   EMPTY
========================= */

.empty{

    text-align:center;

    padding:35px;

    color:#8f9bb8;
}


/* =========================
   RESPONSIVE
========================= */

@media(max-width:1000px){

    .form-grid{

        grid-template-columns:repeat(2,1fr);
    }

    .location-grid{

        grid-template-columns:repeat(2,1fr);
    }
}

@media(max-width:650px){

    .navbar{

        padding:0 20px;
    }

    .nav-links{

        gap:10px;
    }

    .nav-links a{

        font-size:12px;
    }

    .container{

        width:94%;
    }

    .form-grid{

        grid-template-columns:1fr;
    }

    .location-grid{

        grid-template-columns:1fr;
    }

    .header h1{

        font-size:25px;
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

        <a href="attendance_reports.php">
            Reports
        </a>

        <a href="logout.php" class="logout">
            Logout
        </a>

    </div>

</nav>


<div class="container">


    <div class="header">

        <h1>
            📍 Location Management
        </h1>

        <p>
            Add and manage permitted attendance locations.
        </p>

    </div>


    <?php if ($message !== ""): ?>

        <div class="message <?php echo $messageType; ?>">

            <?php echo htmlspecialchars($message); ?>

        </div>

    <?php endif; ?>


    <!-- =========================
         ADD LOCATION
    ========================== -->

    <div class="form-box">

        <div class="form-title">
            ➕ Add New Location
        </div>


        <form method="POST">

            <input
                type="hidden"
                name="add_location"
                value="1"
            >


            <div class="form-grid">


                <div class="field">

                    <label>
                        Location Name
                    </label>

                    <input
                        type="text"
                        name="location_name"
                        placeholder="Example: DDU Gorakhpur University"
                        required
                    >

                </div>


                <div class="field">

                    <label>
                        Latitude
                    </label>

                    <input
                        type="number"
                        name="latitude"
                        step="0.0000001"
                        placeholder="26.7480000"
                        required
                    >

                </div>


                <div class="field">

                    <label>
                        Longitude
                    </label>

                    <input
                        type="number"
                        name="longitude"
                        step="0.0000001"
                        placeholder="83.3812000"
                        required
                    >

                </div>


                <div class="field">

                    <label>
                        Radius (meters)
                    </label>

                    <input
                        type="number"
                        name="radius_meters"
                        value="500"
                        min="1"
                        required
                    >

                </div>


                <div class="field">

                    <label>
                        Status
                    </label>

                    <select name="status">

                        <option value="Active">
                            Active
                        </option>

                        <option value="Inactive">
                            Inactive
                        </option>

                    </select>

                </div>


                <div>

                    <button
                        type="submit"
                        class="add-btn"
                    >
                        ➕ Add Location
                    </button>

                </div>


            </div>

        </form>

    </div>


    <!-- =========================
         EXISTING LOCATIONS
    ========================== -->

    <div class="list-box">

        <div class="list-title">
            📍 Added Attendance Locations
        </div>


        <?php if (count($locations) > 0): ?>

            <div class="location-grid">

                <?php foreach ($locations as $location): ?>

                    <div class="location-card">


                        <div class="location-icon">
                            📍
                        </div>


                        <div class="location-name">

                            <?php
                            echo htmlspecialchars(
                                $location["location_name"]
                            );
                            ?>

                        </div>


                        <div class="info">

                            <strong>Latitude:</strong>

                            <?php
                            echo htmlspecialchars(
                                $location["latitude"]
                            );
                            ?>

                        </div>


                        <div class="info">

                            <strong>Longitude:</strong>

                            <?php
                            echo htmlspecialchars(
                                $location["longitude"]
                            );
                            ?>

                        </div>


                        <div class="info">

                            <strong>Radius:</strong>

                            <?php
                            echo htmlspecialchars(
                                $location["radius_meters"]
                            );
                            ?>

                            meters

                        </div>


                        <div class="info">

                            <strong>ID:</strong>

                            <?php
                            echo htmlspecialchars(
                                $location["id"]
                            );
                            ?>

                        </div>


                        <?php if ($location["status"] === "Active"): ?>

                            <span class="status active">
                                🟢 Active
                            </span>

                        <?php else: ?>

                            <span class="status inactive">
                                🔴 Inactive
                            </span>

                        <?php endif; ?>


                        <div class="actions">


                            <form method="POST">

                                <input
                                    type="hidden"
                                    name="location_id"
                                    value="<?php echo $location["id"]; ?>"
                                >

                                <button
                                    type="submit"
                                    name="toggle_status"
                                    class="small-btn toggle-btn"
                                >

                                    <?php
                                    echo $location["status"] === "Active"
                                        ? "Disable"
                                        : "Enable";
                                    ?>

                                </button>

                            </form>


                            <form
                                method="POST"
                                onsubmit="return confirm('Delete this location?');"
                            >

                                <input
                                    type="hidden"
                                    name="location_id"
                                    value="<?php echo $location["id"]; ?>"
                                >

                                <button
                                    type="submit"
                                    name="delete_location"
                                    class="small-btn delete-btn"
                                >
                                    🗑️ Delete
                                </button>

                            </form>


                        </div>


                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="empty">

                📍 No attendance locations added yet.

            </div>

        <?php endif; ?>


    </div>


</div>

</body>

</html>