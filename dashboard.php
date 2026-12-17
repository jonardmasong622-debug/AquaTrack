<?php
/**
 * dashboard.php
 * AquaTrack — Mineral Water Delivery Management System
 *
 * Placeholder landing page after a successful login. Build the real
 * customer / order / delivery screens starting from here — for example,
 * branch on $_SESSION['role'] to send each role to its own view.
 */

require_once __DIR__ . '/includes/bootstrap.php';

require_login('auth/login.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AquaTrack | Dashboard</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="dashboard">
  <div class="dashboard-card">
    <span class="logo-icon">
      <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M12 2.5C12 2.5 5 11.2 5 15.7C5 19.6 8.13 22.5 12 22.5C15.87 22.5 19 19.6 19 15.7C19 11.2 12 2.5 12 2.5Z" fill="currentColor"/>
      </svg>
    </span>
    <h1>Welcome, <?php echo html_escape($_SESSION['full_name']); ?></h1>
    <p class="role-badge"><?php echo html_escape($_SESSION['role']); ?></p>
    <p class="dashboard-note">
      Manage water orders, record payments, and keep delivery statuses up to date.
    </p>
    <nav class="dashboard-actions" aria-label="AquaTrack transactions">
      <?php if (in_array($_SESSION['role'], ['Owner', 'Office Staff'], true)): ?>
        <a class="btn-login" href="transactions/orders/index.php">Water Orders &amp; Inventory</a>
        <a class="btn-login" href="transactions/payments/index.php">Payments</a>
      <?php endif; ?>
      <a class="btn-login" href="transactions/deliveries/index.php">Deliveries</a>
    </nav>
    <a href="auth/logout.php" class="btn-logout">Log Out</a>
  </div>
</div>
</body>
</html>
