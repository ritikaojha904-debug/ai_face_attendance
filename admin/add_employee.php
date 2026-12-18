<?php
session_start();

/* Admin login check */
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

/* Database connection */
require_once "../config/database.php";

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    /* Get form values */
    $employee_code = trim($_POST["employee_code"] ?? "");
    $name          = trim($_POST["name"] ?? "");
    $email         = trim($_POST["email"] ?? "");
    $phone         = trim($_POST["phone"] ?? "");
    $department    = trim($_POST["department"] ?? "");
    $password      = $_POST["password"] ?? "";
    $status        = $_POST["status"] ?? "Active";

    /* Validate required fields */
    if (
        $employee_code === "" ||
        $name === "" ||
        $email === "" ||
        $phone === "" ||
        $department === "" ||
        $password === ""
    ) {

        $message = "Please fill all required fields.";
        $messageType = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $messageType = "error";

    } else {

        /* Check duplicate employee code */
        $check = $conn->prepare(
            "SELECT id FROM employees WHERE employee_code = ?"
        );

        $check->bind_param("s", $employee_code);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $message = "Employee code already exists.";
            $messageType = "error";

        } else {

            /* Check duplicate email */
            $checkEmail = $conn->prepare(
                "SELECT id FROM employees WHERE email = ?"
            );

            $checkEmail->bind_param("s", $email);
            $checkEmail->execute();

            $emailResult = $checkEmail->get_result();

            if ($emailResult->num_rows > 0) {

                $message = "Email already exists.";
                $messageType = "error";

            } else {

                /* Hash password */
                $password_hash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                /* Insert employee */
                $stmt = $conn->prepare(
                    "INSERT INTO employees
                    (employee_code, name, email, phone, department, password, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "sssssss",
                    $employee_code,
                    $name,
                    $email,
                    $phone,
                    $department,
                    $password_hash,
                    $status
                );

                if ($stmt->execute()) {

                    header("Location: employees.php?added=1");
                    exit;

                } else {

                    $message = "Employee could not be added. " . $stmt->error;
                    $messageType = "error";
                }

                $stmt->close();
            }

            $checkEmail->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Add Employee | AI FaceAttend</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            min-height: 100vh;
            background:
                radial-gradient(circle at 20% 20%, #123b68 0%, transparent 35%),
                radial-gradient(circle at 80% 70%, #0b4965 0%, transparent 35%),
                linear-gradient(135deg, #071426, #0c1e35, #07111f);
            color: white;
        }

        .navbar {
            height: 75px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 7%;
            border-bottom: 1px solid rgba(255,255,255,0.12);
            background: rgba(5, 15, 30, 0.65);
            backdrop-filter: blur(15px);
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
            color: #18e5ff;
        }

        .logo span {
            color: white;
        }

        .nav-right {
            display: flex;
            gap: 25px;
            align-items: center;
        }

        .nav-right a {
            color: white;
            text-decoration: none;
            font-weight: 600;
        }

        .nav-right a:hover {
            color: #19e5ff;
        }

        .logout {
            color: #ff7777 !important;
        }

        .container {
            width: 90%;
            max-width: 900px;
            margin: 55px auto;
        }

        .heading {
            margin-bottom: 30px;
        }

        .heading h1 {
            font-size: 38px;
            margin-bottom: 8px;
        }

        .heading p {
            color: #aabbd0;
            font-size: 16px;
        }

        .card {
            background: rgba(22, 37, 60, 0.78);
            border: 1px solid rgba(255,255,255,0.13);
            border-radius: 25px;
            padding: 35px;
            box-shadow:
                0 20px 60px rgba(0,0,0,0.35),
                inset 0 1px 0 rgba(255,255,255,0.06);
            backdrop-filter: blur(20px);
        }

        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 22px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        label {
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: bold;
            color: #dcecff;
        }

        input,
        select {
            width: 100%;
            padding: 15px 16px;
            border-radius: 12px;
            border: 1px solid rgba(255,255,255,0.15);
            background: rgba(7, 19, 38, 0.75);
            color: white;
            outline: none;
            font-size: 15px;
        }

        input::placeholder {
            color: #71839b;
        }

        input:focus,
        select:focus {
            border-color: #16e4ff;
            box-shadow: 0 0 0 3px rgba(22,228,255,0.12);
        }

        select option {
            background: #10233d;
            color: white;
        }

        .info {
            grid-column: 1 / -1;
            padding: 18px;
            border-radius: 15px;
            background: rgba(0, 196, 255, 0.12);
            border: 1px solid rgba(0, 215, 255, 0.25);
            color: #ccefff;
            line-height: 1.6;
        }

        .info strong {
            color: #18e5ff;
        }

        .message {
            margin-bottom: 22px;
            padding: 14px 18px;
            border-radius: 12px;
            font-weight: 600;
        }

        .error {
            background: rgba(255, 70, 70, 0.14);
            border: 1px solid rgba(255, 70, 70, 0.35);
            color: #ff9d9d;
        }

        .success {
            background: rgba(40, 220, 130, 0.14);
            border: 1px solid rgba(40, 220, 130, 0.35);
            color: #8ff0bd;
        }

        .buttons {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 30px;
        }

        .btn {
            border: none;
            padding: 14px 25px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-cancel {
            background: rgba(255,255,255,0.10);
            color: white;
            border: 1px solid rgba(255,255,255,0.15);
        }

        .btn-save {
            background: linear-gradient(135deg, #12d9ff, #00b7ff);
            color: #00121c;
            box-shadow: 0 8px 25px rgba(0,200,255,0.25);
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(0,200,255,0.35);
        }

        @media (max-width: 700px) {

            .navbar {
                padding: 0 5%;
            }

            .container {
                width: 94%;
                margin: 35px auto;
            }

            .grid {
                grid-template-columns: 1fr;
            }

            .form-group.full,
            .info {
                grid-column: auto;
            }

            .heading h1 {
                font-size: 30px;
            }

            .card {
                padding: 22px;
            }

            .buttons {
                flex-direction: column;
            }

            .btn {
                text-align: center;
            }
        }

    </style>

</head>

<body>

    <!-- NAVBAR -->
    <nav class="navbar">

        <div class="logo">
            🤖 AI <span>FaceAttend</span>
        </div>

        <div class="nav-right">

            <a href="dashboard.php">
                Dashboard
            </a>

            <a href="logout.php" class="logout">
                Logout
            </a>

        </div>

    </nav>


    <!-- MAIN -->
    <main class="container">

        <div class="heading">

            <h1>👤 Add New Employee</h1>

            <p>
                Register a new employee in the AI FaceAttend system.
            </p>

        </div>


        <div class="card">

            <?php if ($message !== ""): ?>

                <div class="message <?php echo htmlspecialchars($messageType); ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>

            <?php endif; ?>


            <form method="POST"
                  action=""
                  autocomplete="off">

                <div class="grid">


                    <!-- Employee Code -->
                    <div class="form-group">

                        <label>
                            Employee Code *
                        </label>

                        <input
                            type="text"
                            name="employee_code"
                            placeholder="EMP001"
                            value="<?php echo htmlspecialchars($_POST["employee_code"] ?? ""); ?>"
                            required
                        >

                    </div>


                    <!-- Full Name -->
                    <div class="form-group">

                        <label>
                            Full Name *
                        </label>

                        <input
                            type="text"
                            name="name"
                            placeholder="Enter employee name"
                            value="<?php echo htmlspecialchars($_POST["name"] ?? ""); ?>"
                            required
                        >

                    </div>


                    <!-- Email -->
                    <div class="form-group">

                        <label>
                            Email *
                        </label>

                        <input
                            type="email"
                            name="email"
                            placeholder="employee@example.com"
                            value="<?php echo htmlspecialchars($_POST["email"] ?? ""); ?>"
                            required
                        >

                    </div>


                    <!-- Phone -->
                    <div class="form-group">

                        <label>
                            Phone *
                        </label>

                        <input
                            type="tel"
                            name="phone"
                            placeholder="Enter phone number"
                            value="<?php echo htmlspecialchars($_POST["phone"] ?? ""); ?>"
                            required
                        >

                    </div>


                    <!-- Department -->
                    <div class="form-group">

                        <label>
                            Department *
                        </label>

                        <input
                            type="text"
                            name="department"
                            placeholder="e.g. IT, HR, Finance"
                            value="<?php echo htmlspecialchars($_POST["department"] ?? ""); ?>"
                            required
                        >

                    </div>


                    <!-- Status -->
                    <div class="form-group">

                        <label>
                            Status
                        </label>

                        <select name="status">

                            <option value="Active"
                                <?php echo (($_POST["status"] ?? "Active") === "Active") ? "selected" : ""; ?>>
                                Active
                            </option>

                            <option value="Inactive"
                                <?php echo (($_POST["status"] ?? "") === "Inactive") ? "selected" : ""; ?>>
                                Inactive
                            </option>

                        </select>

                    </div>


                    <!-- Password -->
                    <div class="form-group full">

                        <label>
                            Employee Login Password *
                        </label>

                        <input
                            type="password"
                            name="password"
                            placeholder="Create employee password"
                            required
                            minlength="4"
                        >

                    </div>


                    <!-- AI Information -->
                    <div class="info">

                        🤖 <strong>AI Face Registration</strong>

                        <br>

                        Employee save hone ke baad next step mein
                        webcam se employee ka face register kiya ja sakta hai.
                        Isi face data ka use attendance ke time
                        recognition ke liye hoga.

                    </div>


                </div>


                <!-- Buttons -->
                <div class="buttons">

                    <a href="employees.php"
                       class="btn btn-cancel">
                        Cancel
                    </a>

                    <button
                        type="submit"
                        class="btn btn-save">
                        💾 Save Employee
                    </button>

                </div>

            </form>

        </div>

    </main>

</body>

</html>