<?php
/**
 * logout.php
 * Destroys the session and returns the user to the login page.
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';
$_SESSION = [];
session_unset();
session_destroy();
header('Location: login.php');
exit;
