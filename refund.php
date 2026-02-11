<?php
require_once 'functions.php';

// ---------------------------------------------------------------------
// Local fallback implementation of requestRefund if it's not defined.
// This guarantees the function exists even if functions.php doesn't have it.
// ---------------------------------------------------------------------
if (!function_exists('requestRefund')) {
    function requestRefund($user_id, $order_id, $reason = '')
    {
        global $pdo; // comes from config.php included via functions.php

        $user_id  = (int)$user_id;
        $order_id = trim($order_id);

        if ($user_id <= 0 || $order_id === '') {
            return false;
        }

        try {
            $pdo->beginTransaction();

            // Lock the order row
            $stmt = $pdo->prepare("
                SELECT * 
                FROM orders 
                WHERE order_id = ? 
                FOR UPDATE
            ");
            $stmt->execute([$order_id]);
            $order = $stmt->fetch();

            // Order must exist
            if (!$order) {
                $pdo->rollBack();
                return false;
            }

            // Order must belong to this user
            if ((int)$order['user_id'] !== $user_id) {
                $pdo->rollBack();
                return false;
            }

            // Only allow refunds on 'paid' orders
            if ($order['status'] !== 'paid') {
                $pdo->rollBack();
                return false;
            }

            // Mark status as 'refunded' (refund requested)
            // (We ignore $reason here since your table has no refund_reason column)
            $stmt = $pdo->prepare("
                UPDATE orders
                SET status = 'refunded'
                WHERE order_id = ?
            ");
            $stmt->execute([$order_id]);

            if ($stmt->rowCount() < 1) {
                $pdo->rollBack();
                return false;
            }

            $pdo->commit();
            return true;

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            // Optionally: error_log($e->getMessage());
            return false;
        }
    }
}

// ---------------------------------------------------------------------
// Page logic
// ---------------------------------------------------------------------

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = getUser();
if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Order ID from query string (first time you land on the page)
$order_id = isset($_GET['order_id']) ? trim($_GET['order_id']) : '';
$error    = '';
$reason   = '';

// If user hits page without order_id, send them back
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $order_id === '') {
    header('Location: orders.php');
    exit;
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id   = trim($_POST['order_id'] ?? '');
    $reason     = trim($_POST['reason'] ?? '');
    $post_token = $_POST['csrf_token'] ?? '';

    if ($order_id === '') {
        $error = 'Invalid order.';
    } elseif (!hash_equals($_SESSION['csrf_token'], $post_token)) {
        $error = 'Invalid request. Please try again.';
    } else {
        if (requestRefund($user['user_id'], $order_id, $reason)) {
            header('Location: orders.php?refund=1&oid=' . urlencode($order_id));
            exit;
        } else {
            $error = 'We could not process a refund for this order.';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Request a Refund - <?= htmlspecialchars(SITE_NAME, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <?php header_template('orders'); ?>
    
    <main>
        <div class="form-box">
            <h1>Request a Refund</h1>

            <?php if ($error): ?>
                <div class="alert error">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="order_id"
                       value="<?= htmlspecialchars($order_id, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                <p style="margin-bottom:1rem;">
                    Order ID:
                    <strong><?= htmlspecialchars($order_id, ENT_QUOTES, 'UTF-8') ?></strong>
                </p>

                <label for="reason">Reason for refund (optional)</label>
                <textarea id="reason" name="reason" rows="4"
                          placeholder="Tell us why you’d like a refund (size, fit, change of mind, etc.)"><?= htmlspecialchars($reason, ENT_QUOTES, 'UTF-8') ?></textarea>

                <button type="submit" class="btn">Submit Refund Request</button>
            </form>
        </div>
    </main>

    <?php footer_template(); ?>
</body>
</html>
