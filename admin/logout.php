<?php

session_start();

/* Destroy admin session */
session_unset();
session_destroy();

/* Go to main page */
header("Location: ../index.php");
exit;

?>