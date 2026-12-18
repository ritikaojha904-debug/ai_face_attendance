<?php
session_start();
require_once "../config/database.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    $stmt = $conn->prepare(
        "SELECT id, name, email, password FROM admin WHERE email = ? LIMIT 1"
    );

    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows === 1) {

        $admin = $result->fetch_assoc();

        if ($password === $admin["password"]) {

            $_SESSION["admin_id"] = $admin["id"];
            $_SESSION["admin_name"] = $admin["name"];

            header("Location: dashboard.php");
            exit;

        } else {
            $error = "Invalid password!";
        }

    } else {
        $error = "Admin account not found!";
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Admin Login | AI FaceAttend</title>

<style>

*{
    box-sizing:border-box;
    margin:0;
    padding:0;
    font-family:Arial,sans-serif;
}

body{
    min-height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    background:
        radial-gradient(circle at 20% 20%,#003b4a,transparent 35%),
        radial-gradient(circle at 80% 80%,#26004a,transparent 35%),
        #050816;
    color:white;
}

.login-box{
    width:380px;
    padding:40px;
    border-radius:22px;
    background:rgba(255,255,255,.07);
    border:1px solid rgba(255,255,255,.15);
    backdrop-filter:blur(15px);
    box-shadow:0 0 50px rgba(0,234,255,.12);
}

.logo{
    text-align:center;
    font-size:28px;
    font-weight:bold;
    color:#00eaff;
    margin-bottom:10px;
}

.subtitle{
    text-align:center;
    color:#9da8c2;
    margin-bottom:30px;
}

.input{
    width:100%;
    padding:14px;
    margin-bottom:18px;
    border-radius:10px;
    border:1px solid rgba(255,255,255,.15);
    background:rgba(0,0,0,.25);
    color:white;
    outline:none;
}

.input:focus{
    border-color:#00eaff;
    box-shadow:0 0 10px rgba(0,234,255,.2);
}

.login-btn{
    width:100%;
    padding:14px;
    border:none;
    border-radius:10px;
    background:#00eaff;
    color:#031018;
    font-size:16px;
    font-weight:bold;
    cursor:pointer;
}

.login-btn:hover{
    box-shadow:0 0 25px rgba(0,234,255,.5);
}

.error{
    background:rgba(255,50,50,.12);
    border:1px solid rgba(255,80,80,.3);
    color:#ff8b8b;
    padding:10px;
    border-radius:8px;
    margin-bottom:18px;
    text-align:center;
}

.back{
    display:block;
    text-align:center;
    margin-top:20px;
    color:#8e9ab5;
    text-decoration:none;
}

.back:hover{
    color:#00eaff;
}

</style>
</head>

<body>

<div class="login-box">

    <div class="logo">
        🤖 AI FaceAttend
    </div>

    <div class="subtitle">
        Administrator Login
    </div>

    <?php if($error): ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <input
            type="email"
            name="email"
            class="input"
            placeholder="Admin Email"
            required
        >

        <input
            type="password"
            name="password"
            class="input"
            placeholder="Password"
            required
        >

        <button type="submit" class="login-btn">
            🔐 Login to Admin Panel
        </button>

    </form>

    <a href="../index.php" class="back">
        ← Back to Home
    </a>

</div>

</body>
</html>