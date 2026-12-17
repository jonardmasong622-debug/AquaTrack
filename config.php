<?php
/**
 * config.php
 * AquaTrack — Mineral Water Delivery Management System
 *
 * Central database connection. Every page that needs the database should
 * start with: require_once 'config.php';
 *
 * Defaults below match a stock XAMPP / WAMP / Laragon install
 * (host=localhost, user=root, password=""). Change them if yours differ.
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'water_db');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}

mysqli_set_charset($conn, 'utf8mb4');
