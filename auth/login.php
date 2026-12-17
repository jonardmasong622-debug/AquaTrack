<?php
/**
 * login.php
 * AquaTrack — Mineral Water Delivery Management System
 *
 * Authenticates against the `users` table (user_id, full_name, username,
 * password, role, contact_no) and starts a session on success.
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/config/database.php';

// Already logged in? Skip straight to the dashboard.
if (isset($_SESSION['user_id'])) {
    header('Location: ../dashboard.php');
    exit;
}

$error = '';
$success = isset($_GET['registered']) && $_GET['registered'] === '1'
    ? 'Account created successfully. Please log in.'
    : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } else {
        $username = trim(post_string($_POST['username'] ?? null));
        $password = post_string($_POST['password'] ?? null);

        if ($username === '' || $password === '') {
            $error = 'Please enter both your username and password.';
        } else {
            $stmt = $pdo->prepare(
                'SELECT user_id, full_name, username, password, role
                 FROM users
                 WHERE username = ?
                 LIMIT 1'
            );
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);

                $_SESSION['user_id']   = $user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['username']  = $user['username'];
                $_SESSION['role']      = $user['role'];

                header('Location: ../dashboard.php');
                exit;
            } else {
                $error = 'Incorrect username or password. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AquaTrack | Sign In</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="page">
  <div class="login-wrapper">

    <!-- Brand panel -->
    <aside class="brand-panel">
      <div class="blob blob-1"></div>
      <div class="blob blob-2"></div>

      <div class="brand-content">
        <div class="logo">
          <span class="logo-icon">
            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M12 2.5C12 2.5 5 11.2 5 15.7C5 19.6 8.13 22.5 12 22.5C15.87 22.5 19 19.6 19 15.7C19 11.2 12 2.5 12 2.5Z" fill="currentColor"/>
            </svg>
          </span>
          <span class="logo-text">AquaTrack</span>
        </div>

        <h1>Never Lose Track of a Delivery Again</h1>
        <p class="tagline">
          Customer addresses, order details, and delivery status — all in
          one place, so nothing gets lost on the way.
        </p>

        <ul class="feature-list">
          <li><span class="check">&#10003;</span> Customer addresses, saved and searchable</li>
          <li><span class="check">&#10003;</span> Delivery status updated in real time</li>
          <li><span class="check">&#10003;</span> No more paper notes or guesswork</li>
        </ul>
      </div>

      <svg class="wave" viewBox="0 0 500 120" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M0,60 C120,110 280,10 500,60 L500,120 L0,120 Z" fill="rgba(255,255,255,0.08)"/>
        <path d="M0,80 C150,30 320,110 500,50 L500,120 L0,120 Z" fill="rgba(255,255,255,0.14)"/>
      </svg>
    </aside>

    <!-- Login form panel -->
    <main class="form-panel">
      <div class="login-card">
        <div class="mobile-logo">
          <span class="logo-icon small">
            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M12 2.5C12 2.5 5 11.2 5 15.7C5 19.6 8.13 22.5 12 22.5C15.87 22.5 19 19.6 19 15.7C19 11.2 12 2.5 12 2.5Z" fill="currentColor"/>
            </svg>
          </span>
          <span>AquaTrack</span>
        </div>

        <h2>Welcome back</h2>
        <p class="subtitle">Sign in to manage customers and deliveries.</p>

        <?php if ($error !== ''): ?>
          <div class="alert" role="alert"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
          <div class="alert success" role="status"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="login-form" novalidate>
          <input type="hidden" name="csrf_token" value="<?php echo html_escape(csrf_token()); ?>">
          <div class="form-group">
            <label for="username">Username</label>
            <div class="input-wrapper">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 12C14.7614 12 17 9.76142 17 7C17 4.23858 14.7614 2 12 2C9.23858 2 7 4.23858 7 7C7 9.76142 9.23858 12 12 12Z" stroke="currentColor" stroke-width="1.6"/>
                <path d="M3 21C3 16.5817 7.02944 13 12 13C16.9706 13 21 16.5817 21 21" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
              </svg>
              <input
                type="text"
                id="username"
                name="username"
                placeholder="Enter your username"
                value="<?php echo html_escape(post_string($_POST['username'] ?? null)); ?>"
                autocomplete="username"
                autofocus
                required
              >
            </div>
          </div>

          <div class="form-group">
            <label for="password">Password</label>
            <div class="input-wrapper">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="5" y="10" width="14" height="10" rx="2" stroke="currentColor" stroke-width="1.6"/>
                <path d="M8 10V7C8 4.79086 9.79086 3 12 3C14.2091 3 16 4.79086 16 7V10" stroke="currentColor" stroke-width="1.6"/>
              </svg>
              <input
                type="password"
                id="password"
                name="password"
                placeholder="Enter your password"
                autocomplete="current-password"
                required
              >
              <button type="button" class="toggle-password" id="togglePassword" aria-label="Show password">
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path d="M1 12S5 4 12 4S23 12 23 12S19 20 12 20S1 12 1 12Z" stroke="currentColor" stroke-width="1.6"/>
                  <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.6"/>
                </svg>
              </button>
            </div>
          </div>

          <button type="submit" class="btn-login">Log In</button>
        </form>

        <p class="register-link">Don't have an account? <a href="register.php">Create one</a></p>

        <p class="footer-note">&copy; <?php echo date('Y'); ?> AquaTrack. All rights reserved.</p>
      </div>
    </main>

  </div>
</div>

<script>
  const toggleBtn = document.getElementById('togglePassword');
  const passwordInput = document.getElementById('password');
  toggleBtn.addEventListener('click', () => {
    const isHidden = passwordInput.type === 'password';
    passwordInput.type = isHidden ? 'text' : 'password';
    toggleBtn.classList.toggle('is-visible', isHidden);
    toggleBtn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
  });
</script>

</body>
</html>
