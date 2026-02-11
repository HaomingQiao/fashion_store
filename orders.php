<?php
require_once 'functions.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user   = getUser();
$orders = getOrders($user['user_id']);

$success         = isset($_GET['success']);           // order placed
$oid             = $_GET['oid'] ?? '';
$refunded        = isset($_GET['refund']);            // refund requested
$refundCancelled = isset($_GET['refund_cancelled']);  // refund cancelled
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>My Orders - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <?php header_template('orders'); ?>
    
    <main>
        <h1>My Orders</h1>

        <?php if ($success): ?>
            <div class="alert success">
                Order placed successfully! Order ID: <?= htmlspecialchars($oid) ?>
            </div>
        <?php endif; ?>

        <?php if ($refunded): ?>
            <div class="alert success">
                Refund requested successfully for Order ID: <?= htmlspecialchars($oid) ?>.
            </div>
        <?php endif; ?>

        <?php if ($refundCancelled): ?>
            <div class="alert success">
                Refund cancelled for Order ID: <?= htmlspecialchars($oid) ?>.
            </div>
        <?php endif; ?>
        
        <?php if (empty($orders)): ?>
            <div class="empty">
                <h3>No orders yet</h3>
                <p class="page-subtitle">When you place an order, it will appear here.</p>
                <a href="products.php" class="btn">Start Shopping</a>
            </div>
        <?php else: ?>
            <?php foreach ($orders as $order): 
                $items    = getOrderItems($order['order_id']);
                $tracking = getOrderTrackingInfo($order);
            ?>
                <div class="order-box">
                    <div class="order-header">
                        <div>
                            <strong>Order #<?= htmlspecialchars($order['order_id']) ?></strong>
                            <p><?= date('F d, Y', strtotime($order['order_date'])) ?></p>
                        </div>
                        <span class="status"><?= strtoupper(htmlspecialchars($order['status'])) ?></span>
                    </div>

                    <p class="page-subtitle" style="margin-bottom:1rem;">
                        Tracking: <?= htmlspecialchars($tracking['tracking_number']) ?> ·
                        <?= htmlspecialchars($tracking['stage']) ?> ·
                        ETA <?= htmlspecialchars($tracking['eta']) ?>
                    </p>
                    
                    <div class="order-items">
                        <?php foreach ($items as $item): ?>
                            <div class="order-item">
                                <div>
                                    <strong><?= htmlspecialchars($item['product_name']) ?></strong>
                                    <p>
                                        Size: <?= htmlspecialchars($item['size']) ?> |
                                        Color: <?= htmlspecialchars($item['color']) ?> |
                                        Qty: <?= (int)$item['quantity'] ?>
                                    </p>
                                </div>
                                <strong><?= formatPrice($item['subtotal']) ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </div>
<?php if ($order['status'] === 'paid'): ?>
    <a href="refund.php?order_id=<?= urlencode($order['order_id']) ?>" class="btn">
        Request refund
    </a>
<?php elseif ($order['status'] === 'refunded'): ?>
    <a href="cancel_refund.php?order_id=<?= urlencode($order['order_id']) ?>" class="btn">
        Cancel refund
    </a>
<?php endif; ?>

                    
                    <div class="order-summary">
                        <p><span>Subtotal</span><span><?= formatPrice($order['subtotal']) ?></span></p>
                        <p><span>Delivery</span><span><?= formatPrice($order['delivery_fee']) ?></span></p>
                        <p class="total">
                            <span>Total</span><span><?= formatPrice($order['total']) ?></span>
                        </p>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>

    <?php footer_template(); ?>
</body>
</html>
