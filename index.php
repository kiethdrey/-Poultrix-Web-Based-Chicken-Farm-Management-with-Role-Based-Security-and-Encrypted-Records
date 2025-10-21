<?php
require_once __DIR__ . '/config.php';
// Redirect to the login page
header("Location: " . BASE_URL . "/assets/pages/auth/login.php");
exit();
?>