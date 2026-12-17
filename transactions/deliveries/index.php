<?php

require_once dirname(__DIR__) . '/common.php';
require_transaction_roles(['Owner', 'Office Staff', 'Delivery Staff']);

$error = '';
$success = isset($_GET['updated']) ? 'Delivery status updated.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please reload the page and try again.';
    } else {
        $deliveryId = post_positive_int($_POST['delivery_id'] ?? null);
        $nextStatus = post_string($_POST['status'] ?? null);

        if ($deliveryId === null) {
            $error = 'Choose a valid delivery.';
        } else {
            try {
                $pdo->beginTransaction();

                $deliveryQuery = $pdo->prepare(
                    'SELECT status FROM deliveries WHERE delivery_id = ? FOR UPDATE'
                );
                $deliveryQuery->execute([$deliveryId]);
                $delivery = $deliveryQuery->fetch();

                if (!$delivery) {
                    throw new DomainException('That delivery was not found.');
                }

                $allowedTransitions = [
                    'Pending' => 'Out for delivery',
                    'Out for delivery' => 'Delivered',
                ];
                $expectedStatus = $allowedTransitions[$delivery['status']] ?? null;
                if ($expectedStatus === null || $nextStatus !== $expectedStatus) {
                    throw new DomainException('That delivery status change is not allowed.');
                }

                $updateQuery = $pdo->prepare(
                    "UPDATE deliveries
                     SET status = ?, delivered_at = CASE WHEN ? = 'Delivered' THEN CURRENT_TIMESTAMP ELSE NULL END
                     WHERE delivery_id = ?"
                );
                $updateQuery->execute([$nextStatus, $nextStatus, $deliveryId]);

                $pdo->commit();
                header('Location: index.php?updated=1');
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
                $error = 'Unable to update the delivery. Please try again.';
            }
        }
    }
}

$deliveries = $pdo->query(
    "SELECT d.delivery_id, d.status, d.updated_at, d.delivered_at,
            o.order_id, o.customer_name, o.customer_contact, o.delivery_address
     FROM deliveries d
     JOIN orders o ON o.order_id = d.order_id
     ORDER BY
       CASE d.status WHEN 'Pending' THEN 1 WHEN 'Out for delivery' THEN 2 ELSE 3 END,
       d.updated_at DESC"
)->fetchAll();

transaction_page_header('Deliveries', 'deliveries');
show_transaction_message($success);
show_transaction_message($error, true);
?>
  <section class="panel">
    <h2>Delivery queue</h2>
    <?php if (!$deliveries): ?>
      <p class="empty-state">No deliveries are queued yet. Create an order to add one.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>Order</th><th>Customer</th><th>Address</th><th>Status</th><th>Last updated</th><th>Action</th></tr>
          </thead>
          <tbody>
            <?php foreach ($deliveries as $delivery): ?>
              <?php
                $nextStatus = [
                    'Pending' => 'Out for delivery',
                    'Out for delivery' => 'Delivered',
                ][$delivery['status']] ?? null;
              ?>
              <tr>
                <td>#<?php echo (int) $delivery['order_id']; ?></td>
                <td><?php echo html_escape($delivery['customer_name']); ?><small><?php echo html_escape($delivery['customer_contact']); ?></small></td>
                <td><?php echo html_escape($delivery['delivery_address']); ?></td>
                <td><span class="status-badge"><?php echo html_escape($delivery['status']); ?></span></td>
                <td>
                  <?php echo html_escape($delivery['delivered_at'] ?? $delivery['updated_at']); ?>
                </td>
                <td>
                  <?php if ($nextStatus !== null): ?>
                    <form method="post" class="inline-form">
                      <input type="hidden" name="csrf_token" value="<?php echo html_escape(csrf_token()); ?>">
                      <input type="hidden" name="delivery_id" value="<?php echo (int) $delivery['delivery_id']; ?>">
                      <input type="hidden" name="status" value="<?php echo html_escape($nextStatus); ?>">
                      <button type="submit" class="btn-secondary">Mark <?php echo html_escape($nextStatus); ?></button>
                    </form>
                  <?php else: ?>
                    <span class="muted-text">Complete</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
<?php transaction_page_footer(); ?>
