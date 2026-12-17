# AquaTrack

A PHP and MySQL water-delivery demo with session-based authentication and three atomic workflows:

- **Orders and inventory:** creates an order, reduces stock, and queues delivery in one database transaction.
- **Payments:** records a payment and updates the order balance/status atomically.
- **Deliveries:** advances delivery status from pending to out for delivery to delivered.

## Setup

1. Import `database.sql` into MariaDB/MySQL using phpMyAdmin or the MySQL client.
2. Set database credentials in `config/database.php`.
3. Serve this folder through PHP with the PDO MySQL extension enabled.
4. Sign in with the sample account shown in `database.sql`. Change or remove that account before using real data.
5. Update the example product prices and stock in the `products` table to match your business.

## Folders

- `auth/` — login, registration, and logout pages.
- `config/` — PDO database connection.
- `includes/` — shared session, CSRF, and formatting helpers.
- `transactions/orders/` — order creation and stock updates.
- `transactions/payments/` — payment recording and history.
- `transactions/deliveries/` — delivery status changes.
