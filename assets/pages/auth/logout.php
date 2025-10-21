<?php
require_once __DIR__ . '/../../../includes/session.php';
session_unset();
session_destroy();
header("Location: /Poultrix/assets/pages/auth/login.php");
exit();
?>