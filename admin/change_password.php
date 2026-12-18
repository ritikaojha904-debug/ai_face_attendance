<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once("../config/database.php");

$admin_id = (int)$_SESSION["admin_id"];

$message = "";
$messageType = "";

/* =========================
   CHANGE PASSWORD
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $current_password = $_POST["current_password"] ?? "";
    $new_password = $_POST["new_password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    if ($current_password === "" || $new_password === "" || $confirm_password === "") {

        $message = "⚠️ Please fill all fields.";
        $messageType = "error";

    } elseif ($new_password !== $confirm_password) {

        $message = "❌ New password and confirm password do not match.";
        $messageType = "error";

    } elseif (strlen($new_password) < 6) {

        $message = "⚠️ New password must be at least 6 characters.";
        $messageType = "error";

    } else {

        /* Get current admin password */

        $stmt = $conn->prepare("
            SELECT password
            FROM admin
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->bind_param("i", $admin_id);
        $stmt->execute();

        $result = $stmt->get_result();
        $admin = $result->fetch_assoc();

        $stmt->close();

        if (!$admin) {

            $message = "❌ Admin account not found.";
            $messageType = "error";

        } elseif ($current_password !== $admin["password"]) {

            $message = "❌ Current password is incorrect.";
            $messageType = "error";

        } else {

            /* Update password */

            $update = $conn->prepare("
                UPDATE admin
                SET password = ?
                WHERE id = ?
            ");

            $update->bind_param("si", $new_password, $admin_id);

            if ($update->execute()) {

                $message = "✅ Password changed successfully!";
                $messageType = "success";

            } else {

                $message = "❌ Failed to change password.";
                $messageType = "error";
            }

            $update->close();
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Change Password | AI FaceAttend</title>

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

    display:flex;

    justify-content:center;

    align-items:center;

    padding:20px;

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

.container{

    width:100%;

    max-width:480px;

    padding:35px;

    border-radius:25px;

    background:
    linear-gradient(
        145deg,
        rgba(255,255,255,.12),
        rgba(255,255,255,.04)
    );

    border:1px solid rgba(255,255,255,.15);

    box-shadow:
        0 25px 60px rgba(0,0,0,.45),
        inset 0 1px rgba(255,255,255,.15);

    backdrop-filter:blur(18px);
}

.icon{

    width:70px;
    height:70px;

    margin:0 auto 18px;

    display:flex;
    align-items:center;
    justify-content:center;

    border-radius:20px;

    font-size:35px;

    background:
    linear-gradient(
        135deg,
        rgba(0,234,255,.25),
        rgba(100,70,255,.25)
    );

    box-shadow:
        0 0 25px rgba(0,220,255,.20);
}

h1{

    text-align:center;

    font-size:28px;

    margin-bottom:8px;
}

.subtitle{

    text-align:center;

    color:#94a3b8;

    margin-bottom:28px;
}

.form-group{

    margin-bottom:20px;
}

label{

    display:block;

    margin-bottom:8px;

    color:#cbd5e1;

    font-size:14px;

    font-weight:bold;
}

.password-box{

    position:relative;
}

input{

    width:100%;

    padding:14px 48px 14px 15px;

    border-radius:12px;

    border:1px solid rgba(255,255,255,.15);

    outline:none;

    background:rgba(15,23,42,.8);

    color:white;

    font-size:15px;
}

input:focus{

    border-color:#00eaff;

    box-shadow:
        0 0 15px rgba(0,234,255,.15);
}

.toggle{

    position:absolute;

    right:14px;

    top:50%;

    transform:translateY(-50%);

    cursor:pointer;

    color:#94a3b8;

    font-size:18px;
}

button{

    width:100%;

    padding:15px;

    border:none;

    border-radius:13px;

    cursor:pointer;

    font-size:16px;

    font-weight:bold;

    color:white;

    background:
    linear-gradient(
        135deg,
        #00d9ff,
        #5666ff
    );

    box-shadow:
        0 10px 25px rgba(0,150,255,.30);

    transition:.3s ease;
}

button:hover{

    transform:translateY(-3px);

    box-shadow:
        0 15px 30px rgba(0,150,255,.45);
}

.message{

    padding:13px;

    margin-bottom:20px;

    border-radius:12px;

    text-align:center;

    font-weight:bold;
}

.success{

    background:rgba(34,197,94,.15);

    border:1px solid rgba(34,197,94,.35);

    color:#86efac;
}

.error{

    background:rgba(239,68,68,.15);

    border:1px solid rgba(239,68,68,.35);

    color:#fca5a5;
}

.back{

    display:block;

    text-align:center;

    margin-top:20px;

    color:#00eaff;

    text-decoration:none;

    font-weight:bold;
}

.back:hover{

    text-decoration:underline;
}

</style>

</head>

<body>

<div class="container">

    <div class="icon">
        🔐
    </div>

    <h1>Change Password</h1>

    <p class="subtitle">
        Update your Admin account password
    </p>

    <?php if ($message !== ""): ?>

        <div class="message <?= $messageType ?>">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>

    <form method="POST">

        <div class="form-group">

            <label>
                Current Password
            </label>

            <div class="password-box">

                <input
                    type="password"
                    name="current_password"
                    id="current_password"
                    placeholder="Enter current password"
                    required
                >

                <span
                    class="toggle"
                    onclick="togglePassword('current_password', this)"
                >
                    👁️
                </span>

            </div>

        </div>


        <div class="form-group">

            <label>
                New Password
            </label>

            <div class="password-box">

                <input
                    type="password"
                    name="new_password"
                    id="new_password"
                    placeholder="Enter new password"
                    required
                >

                <span
                    class="toggle"
                    onclick="togglePassword('new_password', this)"
                >
                    👁️
                </span>

            </div>

        </div>


        <div class="form-group">

            <label>
                Confirm New Password
            </label>

            <div class="password-box">

                <input
                    type="password"
                    name="confirm_password"
                    id="confirm_password"
                    placeholder="Confirm new password"
                    required
                >

                <span
                    class="toggle"
                    onclick="togglePassword('confirm_password', this)"
                >
                    👁️
                </span>

            </div>

        </div>


        <button type="submit">
            🔐 Change Password
        </button>

    </form>


    <a href="dashboard.php" class="back">
        ← Back to Admin Dashboard
    </a>

</div>


<script>

function togglePassword(id, element){

    const input = document.getElementById(id);

    if(input.type === "password"){

        input.type = "text";

        element.innerHTML = "🙈";

    }else{

        input.type = "password";

        element.innerHTML = "👁️";
    }
}

</script>

</body>

</html>