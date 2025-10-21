<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config.php';

function check_permission($allowed_roles) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: " . BASE_URL . "/assets/pages/auth/login.php");
        exit();
    }

    if (!in_array($_SESSION['role_id'], $allowed_roles)) {
        // You can redirect to a generic 'unauthorized' page or back to the dashboard
        header("Location: " . BASE_URL . "/assets/pages/auth/unauthorized.php"); // Or a custom unauthorized page
        exit();
    }
}
?>