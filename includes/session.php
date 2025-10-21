<?php
// Set session cookie to expire when the browser is closed.
ini_set('session.cookie_lifetime', 0);

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>