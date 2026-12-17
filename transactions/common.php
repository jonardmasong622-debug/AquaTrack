<?php

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/config/database.php';

require_login('../../auth/login.php');

function require_transaction_roles(array $roles): void
{
    if (!in_array($_SESSION['role'] ?? '', $roles, true)) {
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }
}

function post_positive_int($value): ?int
{
    if (!is_string($value) || !ctype_digit($value)) {
        return null;
    }

    $number = (int) $value;
    return $number > 0 ? $number : null;
}

function currency_label(int $cents): string
{
    return '₱' . number_format($cents / 100, 2);
}

function transaction_page_header(string $title, string $active): void
{
    $links = [
        'orders' => [
            'label' => 'Orders & inventory',
            'href' => $active === 'orders' ? 'index.php' : '../orders/index.php',
        ],
        'payments' => [
            'label' => 'Payments',
            'href' => $active === 'payments' ? 'index.php' : '../payments/index.php',
        ],
        'deliveries' => [
            'label' => 'Deliveries',
            'href' => $active === 'deliveries' ? 'index.php' : '../deliveries/index.php',
        ],
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo html_escape($title); ?> | AquaTrack</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body class="app-body">
  <header class="app-header">
    <a class="app-brand" href="../../dashboard.php">AquaTrack</a>
    <nav class="app-nav" aria-label="Transactions">
      <?php foreach ($links as $key => $link): ?>
        <a href="<?php echo html_escape($link['href']); ?>"<?php echo $active === $key ? ' aria-current="page"' : ''; ?>>
          <?php echo html_escape($link['label']); ?>
        </a>
      <?php endforeach; ?>
      <a href="../../auth/logout.php">Log out</a>
    </nav>
  </header>
  <main class="app-content">
    <div class="page-heading">
      <div>
        <p class="eyebrow">AquaTrack transactions</p>
        <h1><?php echo html_escape($title); ?></h1>
      </div>
      <a class="text-link" href="../../dashboard.php">Dashboard</a>
    </div>
<?php
}

function transaction_page_footer(): void
{
    ?>
  </main>
</body>
</html>
<?php
}

function show_transaction_message(string $message, bool $isError = false): void
{
    if ($message === '') {
        return;
    }
    ?>
    <div class="notice<?php echo $isError ? ' notice-error' : ' notice-success'; ?>" role="status">
      <?php echo html_escape($message); ?>
    </div>
    <?php
}
