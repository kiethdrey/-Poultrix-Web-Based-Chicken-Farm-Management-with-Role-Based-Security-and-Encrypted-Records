<?php
require_once __DIR__ . '/../config.php';

function log_audit($user_id, $action) {
    global $conn;
    $stmt = $conn->prepare("INSERT INTO AUDIT_LOG (UserID, Action) VALUES (?, ?)");
    $stmt->bind_param("is", $user_id, $action);
    $stmt->execute();
    $stmt->close();
}
?>