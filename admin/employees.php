<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

$message = "";
$messageType = "";

/* DELETE EMPLOYEE */
if (isset($_GET["delete"])) {

    $id = intval($_GET["delete"]);

    $stmt = $conn->prepare("DELETE FROM employees WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $message = "Employee deleted successfully.";
        $messageType = "success";
    } else {
        $message = "Unable to delete employee.";
        $messageType = "error";
    }

    $stmt->close();
}

/* SEARCH */
$search = "";

if (isset($_GET["search"])) {
    $search = trim($_GET["search"]);
}

if ($search !== "") {

    $stmt = $conn->prepare(
        "SELECT * FROM employees
         WHERE employee_code LIKE ?
         OR name LIKE ?
         OR email LIKE ?
         OR department LIKE ?
         ORDER BY id DESC"
    );

    $like = "%" . $search . "%";

    $stmt->bind_param(
        "ssss",
        $like,
        $like,
        $like,
        $like
    );

    $stmt->execute();

    $employees = $stmt->get_result();

} else {

    $employees = $conn->query(
        "SELECT * FROM employees ORDER BY id DESC"
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Employees | AI FaceAttend</title>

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
        radial-gradient(circle at 10% 10%,rgba(0,234,255,.12),transparent 30%),
        radial-gradient(circle at 90% 90%,rgba(120,0,255,.12),transparent 30%),
        #050816;
    color:white;
}

.navbar{
    height:75px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:0 5%;
    border-bottom:1px solid rgba(255,255,255,.1);
    background:rgba(255,255,255,.04);
    backdrop-filter:blur(15px);
}

.logo{
    color:#00eaff;
    font-size:24px;
    font-weight:bold;
}

.nav-links{
    display:flex;
    gap:15px;
}

.nav-links a{
    color:#b7c0d7;
    text-decoration:none;
}

.nav-links a:hover{
    color:#00eaff;
}

.container{
    width:92%;
    max-width:1250px;
    margin:35px auto;
}

.header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:20px;
    margin-bottom:25px;
}

.header h1{
    font-size:30px;
}

.header p{
    color:#8f9bb8;
    margin-top:7px;
}

.add-btn{
    text-decoration:none;
    color:#031018;
    background:#00eaff;
    padding:13px 20px;
    border-radius:10px;
    font-weight:bold;
    box-shadow:0 0 20px rgba(0,234,255,.2);
}

.add-btn:hover{
    box-shadow:0 0 30px rgba(0,234,255,.45);
}

.search-box{
    padding:18px;
    border-radius:16px;
    background:rgba(255,255,255,.05);
    border:1px solid rgba(255,255,255,.1);
    margin-bottom:20px;
}

.search-box form{
    display:flex;
    gap:10px;
}

.search-input{
    flex:1;
    padding:13px;
    border-radius:9px;
    border:1px solid rgba(255,255,255,.12);
    background:#0b1022;
    color:white;
    outline:none;
}

.search-input:focus{
    border-color:#00eaff;
}

.search-btn{
    padding:13px 22px;
    border:none;
    border-radius:9px;
    background:#00eaff;
    cursor:pointer;
    font-weight:bold;
}

.clear-btn{
    padding:13px 18px;
    border-radius:9px;
    color:white;
    text-decoration:none;
    background:#252b40;
}

.message{
    padding:13px;
    border-radius:10px;
    margin-bottom:20px;
}

.success{
    background:rgba(0,255,150,.1);
    border:1px solid rgba(0,255,150,.25);
    color:#65ffc1;
}

.error{
    background:rgba(255,60,60,.1);
    border:1px solid rgba(255,60,60,.25);
    color:#ff8d8d;
}

.table-box{
    overflow-x:auto;
    border-radius:18px;
    background:rgba(255,255,255,.05);
    border:1px solid rgba(255,255,255,.1);
    backdrop-filter:blur(15px);
}

table{
    width:100%;
    border-collapse:collapse;
    min-width:900px;
}

th{
    text-align:left;
    padding:17px;
    color:#00eaff;
    background:rgba(0,234,255,.05);
    font-size:14px;
}

td{
    padding:16px;
    border-top:1px solid rgba(255,255,255,.07);
    color:#c8d0e2;
}

tr:hover td{
    background:rgba(255,255,255,.03);
}

.status{
    display:inline-block;
    padding:6px 10px;
    border-radius:20px;
    font-size:12px;
}

.active{
    background:rgba(0,255,150,.12);
    color:#5dffbc;
}

.inactive{
    background:rgba(255,80,80,.12);
    color:#ff8b8b;
}

.actions{
    display:flex;
    gap:8px;
}

.edit{
    padding:7px 11px;
    border-radius:7px;
    background:#172f50;
    color:#6ecbff;
    text-decoration:none;
}

.delete{
    padding:7px 11px;
    border-radius:7px;
    background:#3a171d;
    color:#ff7d88;
    text-decoration:none;
}

.empty{
    text-align:center;
    padding:50px;
    color:#8994ad;
}

@media(max-width:650px){

    .header{
        flex-direction:column;
        align-items:flex-start;
    }

    .search-box form{
        flex-direction:column;
    }

    .nav-links{
        display:none;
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

        &nbsp;

        <a href="logout.php">
            Logout
        </a>

    </div>

</nav>


<div class="container">

    <div class="header">

        <div>

            <h1>
                👥 Employee Management
            </h1>

            <p>
                Manage registered employees
            </p>

        </div>

        <a href="add_employee.php"
           class="add-btn">

            + Add Employee

        </a>

    </div>


    <?php if($message): ?>

        <div class="message <?php echo $messageType; ?>">

            <?php echo htmlspecialchars($message); ?>

        </div>

    <?php endif; ?>


    <div class="search-box">

        <form method="GET">

            <input
                type="text"
                name="search"
                class="search-input"
                placeholder="Search by ID, name, email or department..."
                value="<?php echo htmlspecialchars($search); ?>"
            >

            <button
                type="submit"
                class="search-btn">

                🔍 Search

            </button>

            <a
                href="employees.php"
                class="clear-btn">

                Clear

            </a>

        </form>

    </div>


    <div class="table-box">

        <table>

            <thead>

                <tr>

                    <th>ID</th>

                    <th>Employee Code</th>

                    <th>Name</th>

                    <th>Email</th>

                    <th>Phone</th>

                    <th>Department</th>

                    <th>Status</th>

                    <th>Actions</th>

                </tr>

            </thead>


            <tbody>

            <?php if($employees && $employees->num_rows > 0): ?>

                <?php while($employee = $employees->fetch_assoc()): ?>

                    <tr>

                        <td>
                            <?php echo $employee["id"]; ?>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars(
                                $employee["employee_code"]
                            );
                            ?>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars(
                                $employee["name"]
                            );
                            ?>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars(
                                $employee["email"] ?? ""
                            );
                            ?>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars(
                                $employee["phone"] ?? ""
                            );
                            ?>
                        </td>

                        <td>
                            <?php
                            echo htmlspecialchars(
                                $employee["department"] ?? ""
                            );
                            ?>
                        </td>

                        <td>

                            <?php if($employee["status"] === "Active"): ?>

                                <span class="status active">
                                    ● Active
                                </span>

                            <?php else: ?>

                                <span class="status inactive">
                                    ● Inactive
                                </span>

                            <?php endif; ?>

                        </td>

                        <td>

                            <div class="actions">

                                <a
                                    class="edit"
                                    href="edit_employee.php?id=<?php echo $employee["id"]; ?>">

                                    Edit

                                </a>

                                <a
                                    class="delete"
                                    href="employees.php?delete=<?php echo $employee["id"]; ?>"
                                    onclick="return confirm('Delete this employee?');">

                                    Delete

                                </a>

                            </div>

                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>

                    <td colspan="8">

                        <div class="empty">

                            👤 No employees found.

                            <br><br>

                            Click
                            <b>+ Add Employee</b>
                            to register your first employee.

                        </div>

                    </td>

                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>

</html>