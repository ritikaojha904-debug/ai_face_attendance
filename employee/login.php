<?php

session_start();

require_once "../config/database.php";

/* If already logged in */
if (isset($_SESSION["employee_id"])) {
    header("Location: employee_dashboard.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $employee_code = trim($_POST["employee_code"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($employee_code === "" || $password === "") {

        $error = "Please enter employee code and password.";

    } else {

        $stmt = $conn->prepare("
            SELECT
                id,
                employee_code,
                name,
                email,
                department,
                password,
                status
            FROM employees
            WHERE employee_code = ?
            LIMIT 1
        ");

        $stmt->bind_param("s", $employee_code);

        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $employee = $result->fetch_assoc();

            /* Check employee active */
            if ($employee["status"] !== "Active") {

                $error = "Your employee account is inactive.";

            } else {

                /*
                 * Supports both:
                 * 1. password_hash() passwords
                 * 2. Existing plain-text passwords
                 */

                $passwordCorrect = false;

                if (
                    password_verify(
                        $password,
                        $employee["password"]
                    )
                ) {

                    $passwordCorrect = true;

                } elseif (
                    hash_equals(
                        (string)$employee["password"],
                        (string)$password
                    )
                ) {

                    $passwordCorrect = true;
                }


                if ($passwordCorrect) {

                    session_regenerate_id(true);

                    $_SESSION["employee_id"] =
                        $employee["id"];

                    $_SESSION["employee_code"] =
                        $employee["employee_code"];

                    $_SESSION["employee_name"] =
                        $employee["name"];

                    $_SESSION["employee_department"] =
                        $employee["department"];

                    header(
                        "Location: employee_dashboard.php"
                    );

                    exit;

                } else {

                    $error =
                        "Invalid employee code or password.";
                }
            }

        } else {

            $error =
                "Invalid employee code or password.";
        }

        $stmt->close();
    }
}

$conn->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Employee Login | AI FaceAttend</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {

    min-height: 100vh;

    display: flex;

    align-items: center;

    justify-content: center;

    font-family: Arial, sans-serif;

    color: white;

    background:
        radial-gradient(
            circle at 15% 20%,
            rgba(0,234,255,.20),
            transparent 35%
        ),
        radial-gradient(
            circle at 85% 80%,
            rgba(120,0,255,.20),
            transparent 35%
        ),
        #050816;
}


/* LOGIN CARD */

.login-card {

    width: 92%;

    max-width: 430px;

    padding: 35px;

    border-radius: 25px;

    background:
        rgba(255,255,255,.07);

    border:
        1px solid rgba(255,255,255,.15);

    backdrop-filter: blur(20px);

    box-shadow:
        0 25px 70px rgba(0,0,0,.5);
}


/* LOGO */

.logo {

    text-align: center;

    font-size: 27px;

    font-weight: bold;

    color: #00eaff;

    margin-bottom: 10px;
}


/* TITLE */

h1 {

    text-align: center;

    font-size: 30px;

    margin-bottom: 8px;
}

.subtitle {

    text-align: center;

    color: #94a3b8;

    margin-bottom: 30px;
}


/* INPUT */

label {

    display: block;

    margin-bottom: 8px;

    font-weight: bold;
}

input {

    width: 100%;

    padding: 15px;

    margin-bottom: 20px;

    border-radius: 10px;

    border:
        1px solid rgba(255,255,255,.15);

    background:
        rgba(15,23,42,.9);

    color: white;

    outline: none;

    font-size: 15px;
}

input:focus {

    border-color: #00eaff;

    box-shadow:
        0 0 12px rgba(0,234,255,.2);
}


/* BUTTON */

button {

    width: 100%;

    padding: 15px;

    border: none;

    border-radius: 10px;

    background: #00eaff;

    color: #02131a;

    font-size: 16px;

    font-weight: bold;

    cursor: pointer;

    transition: .3s;
}

button:hover {

    transform: translateY(-2px);

    box-shadow:
        0 8px 25px rgba(0,234,255,.25);
}


/* ERROR */

.error {

    padding: 13px;

    margin-bottom: 20px;

    border-radius: 10px;

    text-align: center;

    background:
        rgba(239,68,68,.15);

    border:
        1px solid #ef4444;

    color: #fca5a5;
}


/* BACK */

.back {

    display: block;

    margin-top: 22px;

    text-align: center;

    color: #94a3b8;

    text-decoration: none;
}

.back:hover {

    color: #00eaff;
}

</style>

</head>

<body>


<div class="login-card">

    <div class="logo">
        🤖 AI FaceAttend
    </div>

    <h1>
        Employee Login
    </h1>

    <p class="subtitle">
        Login to mark your attendance
    </p>


    <?php if ($error !== ""): ?>

        <div class="error">
            ❌ <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>


    <form method="POST">

        <label>
            Employee Code
        </label>

        <input
            type="text"
            name="employee_code"
            placeholder="e.g. EMP001"
            required
            autocomplete="username"
        >


        <label>
            Password
        </label>

        <input
            type="password"
            name="password"
            placeholder="Enter your password"
            required
            autocomplete="current-password"
        >


        <button type="submit">
            🔐 Login
        </button>

    </form>


    <a
        href="../index.php"
        class="back">

        ← Back to Home

    </a>

</div>

</body>

</html>