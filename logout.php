<?php
require_once 'includes/config.php';

// Destroy session
session_destroy();

// Clear any temporary session data
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Redirect to home page
redirect('index.php');
?>
