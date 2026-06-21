<?php
require_once '../config/db_connection.php';
requireLogin();

$orderId = (int)($_GET['id'] ?? 0);
$download = isset($_GET['download']) && $_GET['download'] === '1';
$userId = getCurrentUserId();

if ($orderId <= 0) {
    die('Invalid order request.');
}

$order = db_get_row("SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1", [$orderId, $userId]);
if (!$order) {
    die('Order not found.');
}

$items = db_get_rows("SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC", [$orderId]);
$user = getCurrentUser();

if ($download) {
    header('Content-Type: text/html; charset=UTF-8');
    header('Content-Disposition: attachment; filename="invoice-' . $order['order_number'] . '.html"');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?php echo htmlspecialchars($order['order_number']); ?></title>
    <style>
        body { font-family: Arial, sans-serif; color: #1f2937; margin: 0; background: #f3f4f6; }
        .invoice-wrap { max-width: 900px; margin: 30px auto; background: #fff; border-radius: 10px; padding: 28px; }
        .top { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 24px; }
        .brand h1 { margin: 0; font-size: 24px; }
        .muted { color: #6b7280; }
        .badge { display: inline-block; padding: 6px 10px; border-radius: 999px; color: #fff; font-size: 12px; text-transform: capitalize; }
        .pending { background: #f59e0b; }
        .confirmed { background: #3b82f6; }
        .processing { background: #6366f1; }
        .shipped { background: #0ea5e9; }
        .delivered { background: #16a34a; }
        .cancelled { background: #ef4444; }
        .meta { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-bottom: 22px; }
        .box { border: 1px solid #e5e7eb; border-radius: 8px; padding: 12px; background: #fafafa; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        th, td { border-bottom: 1px solid #e5e7eb; padding: 10px; text-align: left; font-size: 14px; }
        th { background: #f9fafb; }
        .right { text-align: right; }
        .totals { margin-left: auto; width: 320px; }
        .totals .row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #e5e7eb; }
        .totals .row.total { font-weight: bold; font-size: 18px; }
        .actions { margin-top: 22px; display: flex; gap: 10px; }
        .btn { display: inline-block; padding: 10px 14px; border-radius: 8px; text-decoration: none; border: 1px solid #d1d5db; color: #111827; }
        .btn.primary { background: #2563eb; color: #fff; border-color: #2563eb; }
        @media print {
            body { background: #fff; }
            .invoice-wrap { margin: 0; max-width: 100%; border-radius: 0; padding: 0; }
            .actions { display: none; }
        }
    </style>
</head>
<body>
    <div class="invoice-wrap">
        <div class="top">
            <div class="brand">
                <h1><?php echo htmlspecialchars(SITE_NAME); ?></h1>
                <div class="muted"><?php echo htmlspecialchars(SITE_EMAIL); ?> | <?php echo htmlspecialchars(SITE_PHONE); ?></div>
            </div>
            <div>
                <div><strong>Invoice:</strong> #<?php echo htmlspecialchars($order['order_number']); ?></div>
                <div class="muted">Date: <?php echo date('M d, Y h:i A', strtotime($order['created_at'])); ?></div>
                <span class="badge <?php echo htmlspecialchars($order['order_status']); ?>">
                    <?php echo htmlspecialchars($order['order_status']); ?>
                </span>
            </div>
        </div>

        <div class="meta">
            <div class="box">
                <strong>Billed To</strong><br>
                <?php echo htmlspecialchars($user['name']); ?><br>
                <?php echo htmlspecialchars($user['email']); ?>
            </div>
            <div class="box">
                <strong>Shipping Address</strong><br>
                <?php echo nl2br(htmlspecialchars((string)$order['shipping_address'])); ?>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Variation</th>
                    <th class="right">Qty</th>
                    <th class="right">Price</th>
                    <th class="right">Line Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                        <td><?php echo htmlspecialchars((string)($item['variation_details'] ?? '-')); ?></td>
                        <td class="right"><?php echo (int)$item['quantity']; ?></td>
                        <td class="right"><?php echo formatPrice($item['price']); ?></td>
                        <td class="right"><?php echo formatPrice($item['total']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="totals">
            <div class="row"><span>Subtotal</span><span><?php echo formatPrice($order['total_amount']); ?></span></div>
            <div class="row"><span>Discount</span><span>-<?php echo formatPrice($order['discount_amount']); ?></span></div>
            <div class="row"><span>Shipping</span><span><?php echo formatPrice($order['shipping_charge']); ?></span></div>
            <div class="row"><span>Tax</span><span><?php echo formatPrice($order['tax_amount']); ?></span></div>
            <div class="row total"><span>Grand Total</span><span><?php echo formatPrice($order['grand_total']); ?></span></div>
        </div>

        <div class="actions">
            <a class="btn" href="<?php echo SITE_URL; ?>customer/orders.php">Back to Orders</a>
            <a class="btn primary" href="<?php echo SITE_URL; ?>customer/generate-invoice.php?id=<?php echo (int)$order['id']; ?>&download=1">Download Invoice</a>
            <a class="btn" href="#" onclick="window.print(); return false;">Print Invoice</a>
        </div>
    </div>
</body>
</html>
