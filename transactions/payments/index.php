<?php

require_once dirname(__DIR__) . '/common.php';
require_transaction_roles(['Owner', 'Office Staff']);

$error = '';
$success = isset($_GET['recorded']) ? 'Payment recorded and the order balance updated.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please reload the page and try again.';
    } else {
        $orderId = post_positive_int($_POST['order_id'] ?? null);
        $amountCents = input_money_to_cents($_POST['amount'] ?? null);
        $method = post_string($_POST['method'] ?? null);

        if ($orderId === null || $amountCents === null || $amountCents < 1) {
            $error = 'Choose an order and enter a valid payment amount.';
        } elseif (!in_array($method, ['Cash', 'GCash', 'Bank Transfer'], true)) {
            $error = 'Choose a valid payment method.';
        } else {
            try {
                $pdo->beginTransaction();

                $orderQuery = $pdo->prepare(
                    'SELECT total_amount, amount_paid
                     FROM orders
                     WHERE order_id = ?
                     FOR UPDATE'
                );
                $orderQuery->execute([$orderId]);
                $order = $orderQuery->fetch();

                if (!$order) {
                    throw new DomainException('That order was not found.');
                }

                $totalCents = decimal_to_cents((string) $order['total_amount']);
                $paidCents = decimal_to_cents((string) $order['amount_paid']);
                $newPaidCents = $paidCents + $amountCents;
                if ($newPaidCents > $totalCents) {
                    throw new DomainException('Payment cannot exceed the remaining order balance.');
                }

                $paymentQuery = $pdo->prepare(
                    'INSERT INTO payments (order_id, recorded_by, amount, method)
                     VALUES (?, ?, ?, ?)'
                );
                $paymentQuery->execute([
                    $orderId,
                    $_SESSION['user_id'],
                    cents_to_decimal($amountCents),
                    $method,
                ]);

                $paymentStatus = $newPaidCents === $totalCents ? 'Paid' : 'Partially Paid';
                $updateQuery = $pdo->prepare(
                    'UPDATE orders SET amount_paid = ?, payment_status = ? WHERE order_id = ?'
                );
                $updateQuery->execute([
                    cents_to_decimal($newPaidCents),
                    $paymentStatus,
                    $orderId,
                ]);

                $pdo->commit();
                header('Location: index.php?recorded=1');
                exit;
            } catch (DomainException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = $e->getMessage();
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log($e->getMessage());
                $error = 'Unable to record the payment. Please try again.';
            }
        }
    }
}

$openOrders = $pdo->query(
    "SELECT order_id, customer_name, total_amount, amount_paid
     FROM orders
     WHERE payment_status <> 'Paid'
     ORDER BY created_at DESC, order_id DESC"
)->fetchAll();

$payments = $pdo->query(
    'SELECT p.payment_id, p.order_id, p.amount, p.method, p.created_at, u.full_name AS recorded_by
     FROM payments p
     JOIN users u ON u.user_id = p.recorded_by
     ORDER BY p.created_at DESC, p.payment_id DESC'
)->fetchAll();

transaction_page_header('Payments', 'payments');
show_transaction_message($success);
show_transaction_message($error, true);
?>
  <section class="content-grid">
    <div class="panel">
      <h2>Record a payment</h2>
      <?php if (!$openOrders): ?>
        <p class="empty-state">There are no unpaid orders.</p>
      <?php else: ?>
        <form method="post" class="data-form">
          <input type="hidden" name="csrf_token" value="<?php echo html_escape(csrf_token()); ?>">
          <label>
            Order
            <select name="order_id" required>
              <option value="">Select an order</option>
              <?php foreach ($openOrders as $order): ?>
                <?php
                  $dueCents = decimal_to_cents((string) $order['total_amount'])
                      - decimal_to_cents((string) $order['amount_paid']);
                ?>
                <option value="<?php echo (int) $order['order_id']; ?>">
                  #<?php echo (int) $order['order_id']; ?> — <?php echo html_escape($order['customer_name']); ?> (due <?php echo currency_label($dueCents); ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>
            Amount
            <input type="number" name="amount" min="0.01" step="0.01" required value="<?php echo html_escape(post_string($_POST['amount'] ?? null)); ?>">
          </label>
          <label>
            Payment method
            <select name="method" required>
              <option value="">Select a method</option>
              <?php foreach (['Cash', 'GCash', 'Bank Transfer'] as $method): ?>
                <option value="<?php echo html_escape($method); ?>"<?php echo post_string($_POST['method'] ?? null) === $method ? ' selected' : ''; ?>>
                  <?php echo html_escape($method); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <button type="submit" class="btn-primary">Record payment</button>
        </form>
      <?php endif; ?>
    </div>

    <div class="panel">
      <h2>Outstanding balances</h2>
      <?php if (!$openOrders): ?>
        <p class="empty-state">All orders are paid.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Order</th><th>Customer</th><th>Balance due</th></tr></thead>
            <tbody>
              <?php foreach ($openOrders as $order): ?>
                <?php $dueCents = decimal_to_cents((string) $order['total_amount']) - decimal_to_cents((string) $order['amount_paid']); ?>
                <tr>
                  <td>#<?php echo (int) $order['order_id']; ?></td>
                  <td><?php echo html_escape($order['customer_name']); ?></td>
                  <td><?php echo currency_label($dueCents); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <section class="panel">
    <h2>Payment history</h2>
    <?php if (!$payments): ?>
      <p class="empty-state">No payments recorded yet.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Payment</th><th>Order</th><th>Amount</th><th>Method</th><th>Recorded by</th><th>Date</th></tr></thead>
          <tbody>
            <?php foreach ($payments as $payment): ?>
              <tr>
                <td>#<?php echo (int) $payment['payment_id']; ?></td>
                <td>#<?php echo (int) $payment['order_id']; ?></td>
                <td><?php echo currency_label(decimal_to_cents((string) $payment['amount'])); ?></td>
                <td><?php echo html_escape($payment['method']); ?></td>
                <td><?php echo html_escape($payment['recorded_by']); ?></td>
                <td><?php echo html_escape($payment['created_at']); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
<?php transaction_page_footer(); ?>
