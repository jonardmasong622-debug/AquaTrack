<?php
/**
 * register.php
 * AquaTrack — Mineral Water Delivery Management System
 *
 * Creates a new user account using only: full name, username, password.
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/config/database.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ../dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } else {
        $full_name = trim(post_string($_POST['full_name'] ?? null));
        $username = trim(post_string($_POST['username'] ?? null));
        $password = post_string($_POST['password'] ?? null);

        if ($full_name === '' || $username === '' || $password === '') {
            $error = 'Please fill in all fields.';
        } else {
            $username = preg_replace('/\s+/', '', $username);

            if (strlen($username) < 3) {
                $error = 'Username must be at least 3 characters long.';
            } else {
                $check = $pdo->prepare('SELECT user_id FROM users WHERE username = ? LIMIT 1');
                $check->execute([$username]);
                $existingUser = $check->fetchColumn();

                if ($existingUser !== false) {
                    $error = 'That username is already taken. Please choose another one.';
                } else {
                    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare(
                        'INSERT INTO users (full_name, username, password, role)
                         VALUES (?, ?, ?, "Office Staff")'
                    );

                    try {
                        $stmt->execute([$full_name, $username, $passwordHash]);
                        header('Location: login.php?registered=1');
                        exit;
                    } catch (PDOException $e) {
                        if ($e->getCode() === '23000') {
                            $error = 'That username is already taken. Please choose another one.';
                        } else {
                            error_log($e->getMessage());
                            $error = 'Unable to create account right now. Please try again.';
                        }
                    }
                }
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
<title>AquaTrack | Create Account</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="page">
  <div class="login-wrapper">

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

        <h1>Create your AquaTrack account</h1>
        <p class="tagline">
          Add a new user login with only the details needed to sign in and manage delivery work.
        </p>
      </div>

      <svg class="wave" viewBox="0 0 500 120" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M0,60 C120,110 280,10 500,60 L500,120 L0,120 Z" fill="rgba(255,255,255,0.08)"/>
        <path d="M0,80 C150,30 320,110 500,50 L500,120 L0,120 Z" fill="rgba(255,255,255,0.14)"/>
      </svg>
    </aside>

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

        <h2>Create account</h2>
        <p class="subtitle">Add a new user with full name, username, and password.</p>

        <?php if ($error !== ''): ?>
          <div class="alert" role="alert"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="register.php" class="login-form" novalidate>
          <input type="hidden" name="csrf_token" value="<?php echo html_escape(csrf_token()); ?>">
          <div class="form-group">
            <label for="full_name">Full Name</label>
            <div class="input-wrapper">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 12C14.7614 12 17 9.76142 17 7C17 4.23858 14.7614 2 12 2C9.23858 2 7 4.23858 7 7C7 9.76142 9.23858 12 12 12Z" stroke="currentColor" stroke-width="1.6"/>
                <path d="M3 21C3 16.5817 7.02944 13 12 13C16.9706 13 21 16.5817 21 21" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
              </svg>
              <input
                type="text"
                id="full_name"
                name="full_name"
                placeholder="Enter full name"
                value="<?php echo html_escape(post_string($_POST['full_name'] ?? null)); ?>"
                autocomplete="name"
                autofocus
                required
              >
            </div>
          </div>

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
                placeholder="Enter username"
                value="<?php echo html_escape(post_string($_POST['username'] ?? null)); ?>"
                autocomplete="username"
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
                placeholder="Enter password"
                autocomplete="new-password"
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

          <button type="submit" class="btn-login">Create Account</button>
        </form>

        <p class="register-link">
          Already have an account? <a href="login.php">Log in</a>
        </p>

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
