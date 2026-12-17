<?php

require_once dirname(__DIR__) . '/common.php';
require_transaction_roles(['Owner', 'Office Staff']);

$error = '';
$success = isset($_GET['created']) ? 'Order created and inventory updated.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please reload the page and try again.';
    } else {
        $customerName = trim(post_string($_POST['customer_name'] ?? null));
        $customerContact = trim(post_string($_POST['customer_contact'] ?? null));
        $deliveryAddress = trim(post_string($_POST['delivery_address'] ?? null));
        $productId = post_positive_int($_POST['product_id'] ?? null);
        $quantity = post_positive_int($_POST['quantity'] ?? null);

        if ($customerName === '' || strlen($customerName) > 100) {
            $error = 'Enter a customer name (up to 100 characters).';
        } elseif ($customerContact === '' || strlen($customerContact) > 30) {
            $error = 'Enter a contact number (up to 30 characters).';
        } elseif ($deliveryAddress === '' || strlen($deliveryAddress) > 255) {
            $error = 'Enter a delivery address (up to 255 characters).';
        } elseif ($productId === null || $quantity === null || $quantity > 10000) {
            $error = 'Choose a product and enter a valid quantity.';
        } else {
            try {
                $pdo->beginTransaction();

                $productQuery = $pdo->prepare(
                    'SELECT product_name, unit_price, stock_quantity
                     FROM products
                     WHERE product_id = ? AND is_active = 1
                     FOR UPDATE'
                );
                $productQuery->execute([$productId]);
                $product = $productQuery->fetch();

                if (!$product) {
                    throw new DomainException('That product is no longer available.');
                }
                if ((int) $product['stock_quantity'] < $quantity) {
                    throw new DomainException('There is not enough stock to fulfill this order.');
                }

                $unitPriceCents = decimal_to_cents((string) $product['unit_price']);
                $totalCents = $unitPriceCents * $quantity;
                if ($totalCents > 9999999999) {
                    throw new DomainException('The order total is too large.');
                }

                $orderQuery = $pdo->prepare(
                    'INSERT INTO orders
                        (created_by, customer_name, customer_contact, delivery_address, total_amount)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $orderQuery->execute([
                    $_SESSION['user_id'],
                    $customerName,
                    $customerContact,
                    $deliveryAddress,
                    cents_to_decimal($totalCents),
                ]);
                $orderId = (int) $pdo->lastInsertId();

                $itemQuery = $pdo->prepare(
                    'INSERT INTO order_items (order_id, product_id, quantity, unit_price)
                     VALUES (?, ?, ?, ?)'
                );
                $itemQuery->execute([
                    $orderId,
                    $productId,
                    $quantity,
                    cents_to_decimal($unitPriceCents),
                ]);

                $stockQuery = $pdo->prepare(
                    'UPDATE products
                     SET stock_quantity = stock_quantity - ?
                     WHERE product_id = ? AND stock_quantity >= ?'
                );
                $stockQuery->execute([$quantity, $productId, $quantity]);
                if ($stockQuery->rowCount() !== 1) {
                    throw new DomainException('Stock changed while creating the order. Please try again.');
                }

                $deliveryQuery = $pdo->prepare(
                    'INSERT INTO deliveries (order_id, status) VALUES (?, ?)'
                );
                $deliveryQuery->execute([$orderId, 'Pending']);

                $pdo->commit();
                header('Location: index.php?created=1');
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
                $error = 'Unable to save the order. Please try again.';
            }
        }
    }
}

$products = $pdo->query(
    'SELECT product_id, product_name, unit_price, stock_quantity
     FROM products
     WHERE is_active = 1
     ORDER BY product_name'
)->fetchAll();

$orders = $pdo->query(
    'SELECT o.order_id, o.customer_name, o.customer_contact, o.delivery_address,
            o.total_amount, o.amount_paid, o.payment_status, o.created_at,
            i.quantity, i.unit_price, p.product_name, d.status AS delivery_status
     FROM orders o
     JOIN order_items i ON i.order_id = o.order_id
     JOIN products p ON p.product_id = i.product_id
     LEFT JOIN deliveries d ON d.order_id = o.order_id
     ORDER BY o.created_at DESC, o.order_id DESC'
)->fetchAll();

transaction_page_header('Water orders & inventory', 'orders');
show_transaction_message($success);
show_transaction_message($error, true);
?>
  <section class="content-grid">
    <div class="panel">
      <h2>Create a water order</h2>
      <?php if (!$products): ?>
        <p class="empty-state">No active products are available. Add products to the catalog in the database first.</p>
      <?php else: ?>
        <form method="post" class="data-form">
          <input type="hidden" name="csrf_token" value="<?php echo html_escape(csrf_token()); ?>">
          <label>
            Customer name
            <input name="customer_name" maxlength="100" required value="<?php echo html_escape(post_string($_POST['customer_name'] ?? null)); ?>">
          </label>
          <label>
            Contact number
            <input name="customer_contact" maxlength="30" required value="<?php echo html_escape(post_string($_POST['customer_contact'] ?? null)); ?>">
          </label>
          <label>
            Delivery address
            <textarea name="delivery_address" maxlength="255" rows="3" required><?php echo html_escape(post_string($_POST['delivery_address'] ?? null)); ?></textarea>
          </label>
          <label>
            Product
            <select name="product_id" required>
              <option value="">Select a product</option>
              <?php foreach ($products as $product): ?>
                <option value="<?php echo (int) $product['product_id']; ?>"<?php echo post_string($_POST['product_id'] ?? null) === (string) $product['product_id'] ? ' selected' : ''; ?><?php echo (int) $product['stock_quantity'] < 1 ? ' disabled' : ''; ?>>
                  <?php echo html_escape($product['product_name']); ?> — <?php echo currency_label(decimal_to_cents((string) $product['unit_price'])); ?> (stock: <?php echo (int) $product['stock_quantity']; ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>
            Quantity
            <input type="number" name="quantity" min="1" max="10000" required value="<?php echo html_escape(post_string($_POST['quantity'] ?? '1')); ?>">
          </label>
          <button type="submit" class="btn-primary">Create order</button>
        </form>
      <?php endif; ?>
    </div>

    <div class="panel">
      <h2>Inventory</h2>
      <?php if (!$products): ?>
        <p class="empty-state">No products in the catalog.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Product</th><th>Unit price</th><th>In stock</th></tr></thead>
            <tbody>
              <?php foreach ($products as $product): ?>
                <tr>
                  <td><?php echo html_escape($product['product_name']); ?></td>
                  <td><?php echo currency_label(decimal_to_cents((string) $product['unit_price'])); ?></td>
                  <td><?php echo (int) $product['stock_quantity']; ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <section class="panel">
    <h2>Recent orders</h2>
    <?php if (!$orders): ?>
      <p class="empty-state">No orders yet.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>Order</th><th>Customer</th><th>Item</th><th>Total</th><th>Payment</th><th>Delivery</th></tr>
          </thead>
          <tbody>
            <?php foreach ($orders as $order): ?>
              <tr>
                <td>#<?php echo (int) $order['order_id']; ?><small><?php echo html_escape($order['created_at']); ?></small></td>
                <td><?php echo html_escape($order['customer_name']); ?><small><?php echo html_escape($order['customer_contact']); ?></small></td>
                <td><?php echo html_escape($order['product_name']); ?> × <?php echo (int) $order['quantity']; ?></td>
                <td><?php echo currency_label(decimal_to_cents((string) $order['total_amount'])); ?></td>
                <td><span class="status-badge"><?php echo html_escape($order['payment_status']); ?></span></td>
                <td><span class="status-badge"><?php echo html_escape($order['delivery_status'] ?? 'Pending'); ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
<?php transaction_page_footer(); ?>
