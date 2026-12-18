<?php
session_start();

/* Clear all session data */
$_SESSION = [];

/* Destroy session */
session_destroy();

/* Redirect to employee login */
header("Location: login.php");
exit;
?>