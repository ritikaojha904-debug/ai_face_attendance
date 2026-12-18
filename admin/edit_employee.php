<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

$message = "";
$messageType = "";

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: employees.php");
    exit;
}

$id = (int) $_GET["id"];

/* =========================
   UPDATE EMPLOYEE
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $employee_code = trim($_POST["employee_code"] ?? "");
    $name          = trim($_POST["name"] ?? "");
    $email         = trim($_POST["email"] ?? "");
    $phone         = trim($_POST["phone"] ?? "");
    $department    = trim($_POST["department"] ?? "");
    $designation   = trim($_POST["designation"] ?? "");
    $status        = $_POST["status"] ?? "Active";
    $password      = $_POST["password"] ?? "";

    if (
        $employee_code === "" ||
        $name === "" ||
        $email === "" ||
        $phone === "" ||
        $department === ""
    ) {
        $message = "Please fill all required fields.";
        $messageType = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $messageType = "error";
    } else {

        /* Check duplicate employee code */
        $check = $conn->prepare(
            "SELECT id FROM employees
             WHERE employee_code = ? AND id != ?"
        );

        $check->bind_param("si", $employee_code, $id);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $message = "Employee code already exists.";
            $messageType = "error";

        } else {

            /* Check duplicate email */
            $checkEmail = $conn->prepare(
                "SELECT id FROM employees
                 WHERE email = ? AND id != ?"
            );

            $checkEmail->bind_param("si", $email, $id);
            $checkEmail->execute();

            $emailResult = $checkEmail->get_result();

            if ($emailResult->num_rows > 0) {

                $message = "Email already exists.";
                $messageType = "error";

            } else {

                /*
                 * Password blank hai to old password same rahega.
                 */

                if ($password !== "") {

                    $password_hash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $stmt = $conn->prepare(
                        "UPDATE employees SET
                         employee_code = ?,
                         name = ?,
                         email = ?,
                         phone = ?,
                         department = ?,
                         designation = ?,
                         password = ?,
                         status = ?
                         WHERE id = ?"
                    );

                    $stmt->bind_param(
                        "ssssssssi",
                        $employee_code,
                        $name,
                        $email,
                        $phone,
                        $department,
                        $designation,
                        $password_hash,
                        $status,
                        $id
                    );

                } else {

                    $stmt = $conn->prepare(
                        "UPDATE employees SET
                         employee_code = ?,
                         name = ?,
                         email = ?,
                         phone = ?,
                         department = ?,
                         designation = ?,
                         status = ?
                         WHERE id = ?"
                    );

                    $stmt->bind_param(
                        "sssssssi",
                        $employee_code,
                        $name,
                        $email,
                        $phone,
                        $department,
                        $designation,
                        $status,
                        $id
                    );
                }

                if ($stmt->execute()) {

                    header("Location: employees.php?updated=1");
                    exit;

                } else {

                    $message = "Employee could not be updated.";
                    $messageType = "error";
                }

                $stmt->close();
            }

            $checkEmail->close();
        }

        $check->close();
    }
}

/* =========================
   GET EMPLOYEE DATA
========================= */

$stmt = $conn->prepare(
    "SELECT id, employee_code, name, email, phone,
            department, designation, status
     FROM employees
     WHERE id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: employees.php");
    exit;
}

$employee = $result->fetch_assoc();

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Edit Employee | AI FaceAttend</title>

<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    min-height: 100vh;
    color: white;
    background:
        radial-gradient(circle at top left, #164e63, transparent 35%),
        radial-gradient(circle at bottom right, #312e81, transparent 35%),
        #07111f;
}

.navbar {
    height: 80px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 6%;
    border-bottom: 1px solid rgba(255,255,255,0.12);
    background: rgba(10,20,35,0.7);
}

.logo {
    font-size: 25px;
    font-weight: bold;
    color: #22d3ee;
}

.nav-links a {
    color: white;
    text-decoration: none;
    margin-left: 25px;
    font-weight: 600;
}

.container {
    width: 90%;
    max-width: 950px;
    margin: 50px auto;
}

.heading {
    margin-bottom: 25px;
}

.heading h1 {
    font-size: 34px;
    margin-bottom: 8px;
}

.heading p {
    color: #a5b4fc;
}

.card {
    background: rgba(30, 41, 59, 0.82);
    border: 1px solid rgba(255,255,255,0.12);
    border-radius: 20px;
    padding: 35px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.35);
    backdrop-filter: blur(15px);
}

.form-grid {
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
    font-weight: bold;
}

input,
select {
    width: 100%;
    padding: 14px 16px;
    border-radius: 10px;
    border: 1px solid rgba(255,255,255,0.15);
    outline: none;
    background: rgba(15,23,42,0.8);
    color: white;
    font-size: 15px;
}

input:focus,
select:focus {
    border-color: #22d3ee;
}

select option {
    background: #0f172a;
}

.password-note {
    margin-top: 7px;
    color: #94a3b8;
    font-size: 12px;
}

.buttons {
    margin-top: 30px;
    display: flex;
    gap: 15px;
    justify-content: flex-end;
}

.btn {
    border: none;
    padding: 14px 25px;
    border-radius: 10px;
    font-weight: bold;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
}

.btn-save {
    background: #06d6f0;
    color: #06121f;
}

.btn-cancel {
    background: #475569;
    color: white;
}

.message {
    padding: 14px 18px;
    border-radius: 10px;
    margin-bottom: 20px;
}

.error {
    background: rgba(239,68,68,0.18);
    border: 1px solid #ef4444;
    color: #fecaca;
}

@media(max-width: 700px) {

    .form-grid {
        grid-template-columns: 1fr;
    }

    .form-group.full {
        grid-column: auto;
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

<div class="navbar">

    <div class="logo">
        🤖 AI FaceAttend
    </div>

    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="employees.php">Employees</a>
        <a href="logout.php">Logout</a>
    </div>

</div>

<div class="container">

    <div class="heading">

        <h1>✏️ Edit Employee</h1>

        <p>
            Update employee information
        </p>

    </div>

    <div class="card">

        <?php if ($message !== ""): ?>

            <div class="message <?= htmlspecialchars($messageType) ?>">
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <div class="form-grid">

                <div class="form-group">

                    <label>Employee Code *</label>

                    <input
                        type="text"
                        name="employee_code"
                        value="<?= htmlspecialchars($employee['employee_code']) ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Full Name *</label>

                    <input
                        type="text"
                        name="name"
                        value="<?= htmlspecialchars($employee['name']) ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Email *</label>

                    <input
                        type="email"
                        name="email"
                        value="<?= htmlspecialchars($employee['email']) ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Phone *</label>

                    <input
                        type="text"
                        name="phone"
                        value="<?= htmlspecialchars($employee['phone']) ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Department *</label>

                    <input
                        type="text"
                        name="department"
                        value="<?= htmlspecialchars($employee['department']) ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Designation</label>

                    <input
                        type="text"
                        name="designation"
                        value="<?= htmlspecialchars($employee['designation'] ?? '') ?>"
                    >

                </div>

                <div class="form-group">

                    <label>Status</label>

                    <select name="status">

                        <option value="Active"
                            <?= $employee['status'] === 'Active' ? 'selected' : '' ?>>
                            Active
                        </option>

                        <option value="Inactive"
                            <?= $employee['status'] === 'Inactive' ? 'selected' : '' ?>>
                            Inactive
                        </option>

                    </select>

                </div>

                <div class="form-group">

                    <label>New Password</label>

                    <input
                        type="password"
                        name="password"
                        placeholder="Leave blank to keep old password"
                    >

                    <div class="password-note">
                        Password change optional
                    </div>

                </div>

            </div>

            <div class="buttons">

                <a
                    href="employees.php"
                    class="btn btn-cancel"
                >
                    Cancel
                </a>

                <button
                    type="submit"
                    class="btn btn-save"
                >
                    💾 Update Employee
                </button>

            </div>

        </form>

    </div>

</div>

</body>
</html>