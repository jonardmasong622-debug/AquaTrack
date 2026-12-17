<?php
/**
 * logout.php
 * Destroys the session and returns the user to the login page.
 */

session_start();
$_SESSION = [];
session_unset();
session_destroy();
header('Location: login.php');
exit;
