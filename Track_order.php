<?php
require_once 'functions.php';

$order = null;
$error = '';

if (isset($_GET['oid']) && $_GET['oid'] !== '') {
    // Coming from "Track this order" button
    $order_id = $_GET['oid'];
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ?");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();
    if (!$order) {
        $error = 'Order not found.';
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = trim($_POST['order_id'] ?? '');
    if ($order_id === '') {
        $error = 'Please enter an order ID.';
    } else {
        global $pdo;
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ?");
        $stmt->execute([$order_id]);
        $order = $stmt->fetch();
        if (!$order) {
            $error = 'Order not found.';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Track Order - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <?php header_template(); ?>

    <main>
        <div class="form-box">
            <h1>Track Your Order</h1>

            <?php if ($error): ?>
                <div class="alert error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" style="margin-bottom:1.5rem;">
                <label>Order ID</label>
                <input type="text" name="order_id" required placeholder="e.g. ORD170984123456">
                <button type="submit" class="btn">Check Status</button>
            </form>

            <?php if ($order): ?>
                <?php
                    $deliveryStatus = $order['delivery_status'] ?? 'processing';
                    $trackingCode   = $order['tracking_code']   ?? '';
                ?>
                <div>
                    <p><strong>Order:</strong> <?= htmlspecialchars($order['order_id']) ?></p>
                    <p><strong>Placed on:</strong> <?= date('F d, Y', strtotime($order['order_date'])) ?></p>
                    <p><strong>Payment status:</strong> <?= htmlspecialchars(strtoupper($order['status'])) ?></p>
                    <p><strong>Delivery status:</strong> <?= htmlspecialchars(ucfirst($deliveryStatus)) ?></p>
                    <?php if (!empty($trackingCode)): ?>
                        <p><strong>Tracking code:</strong> <?= htmlspecialchars($trackingCode) ?></p>
                    <?php endif; ?>
                    <p><strong>Total:</strong> <?= formatPrice($order['total']) ?></p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php footer_template(); ?>
</body>
</html>
