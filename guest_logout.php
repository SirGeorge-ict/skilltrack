<?php
session_start();

// Clear guest session
unset($_SESSION['guest_access']);
unset($_SESSION['guest_expires']);
unset($_SESSION['guest_name']);

// Redirect to login page
header("Location: guest_access.php");
exit();
?>