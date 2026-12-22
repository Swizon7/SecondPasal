<?php
session_start();

// Clear all session data
$_SESSION = [];

// Destroy the session
session_unset();
session_destroy();

// Redirect to homepage
header("Location: ../homepage/homepage.php");
exit();
?>