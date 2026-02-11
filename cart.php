<?php
require_once 'functions.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user  = getUser();
$cart  = getCart();
$total = getCartTotal();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['update'])) {
        if (!empty($_POST['cid']) && isset($_POST['qty'])) {
            updateCart((int)$_POST['cid'], (int)$_POST['qty']);
        }
        header('Location: cart.php');
        exit;
    }

    if (isset($_POST['remove'])) {
        if (!empty($_POST['cid'])) {
            removeFromCart((int)$_POST['cid']);
        }
        header('Location: cart.php');
        exit;
    }

    if (isset($_POST['checkout'])) {
        $delivery = $_POST['delivery'] ?? 'free';
        $fee = 0;
        if ($delivery === 'standard') {
            $fee = 5.99;
        } elseif ($delivery === 'express') {
            $fee = 12.99;
        } elseif ($delivery === 'next') {
            $fee = 19.99;
        }

        $card_name   = trim($_POST['card_name']   ?? '');
        $card_number = preg_replace('/\D/', '', $_POST['card_number'] ?? '');
        $card_exp    = trim($_POST['card_exp']    ?? '');
        $card_cvv    = trim($_POST['card_cvv']    ?? '');

        if (
            $card_name === '' ||
            strlen($card_number) < 12 ||
            strlen($card_number) > 19 ||
            $card_cvv === ''
        ) {
            $error = "Please enter valid payment details (demo only).";
        } else {
            $order_id = createOrder($user['user_id'], $delivery, $fee);
            if ($order_id) {
                markOrderPaid($order_id);
                header('Location: orders.php?success=1&oid=' . urlencode($order_id));
                exit;
            } else {
                $error = "Could not create your order. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Shopping Bag - <?= SITE_NAME ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <?php header_template('cart'); ?>
    
    <main>
        <h1>Shopping Bag</h1>
        <p class="page-subtitle">
            Review your items, choose delivery and complete your order securely.
        </p>

        <?php if (!empty($error)): ?>
            <div class="alert error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if (empty($cart)): ?>
            <div class="empty">
                <h3>Your bag is currently empty</h3>
                <p style="margin: 0.5rem 0 1.5rem;">Browse the latest arrivals and add your favourite pieces.</p>
                <a href="products.php?cat=all" class="btn">Continue Shopping</a>
            </div>
        <?php else: ?>
            <div class="cart-layout">
                <div class="cart-items">
                    <?php foreach ($cart as $item): ?>
                        <div class="cart-item">
                            <div class="item-icon"><?= htmlspecialchars($item['icon']) ?></div>
                            <div class="item-info">
                                <h3><?= htmlspecialchars($item['name']) ?></h3>
                                <p>Size: <?= htmlspecialchars($item['size']) ?> &nbsp;|&nbsp; Color: <?= htmlspecialchars($item['color']) ?></p>
                                <p class="price"><?= formatPrice($item['price']) ?> each</p>
                            </div>

                            <form method="POST" class="qty-form">
                                <input type="hidden" name="cid" value="<?= (int)$item['cart_id'] ?>">
                                <button type="button" onclick="changeQty(this, -1)">−</button>
                                <input type="number" name="qty" value="<?= (int)$item['quantity'] ?>" min="1">
                                <button type="button" onclick="changeQty(this, 1)">+</button>
                                <input type="hidden" name="update" value="1">
                            </form>

                            <div class="item-total">
                                <?= formatPrice($item['price'] * $item['quantity']) ?>
                            </div>

                            <form method="POST">
                                <input type="hidden" name="cid" value="<?= (int)$item['cart_id'] ?>">
                                <button type="submit" name="remove" class="btn-remove">Remove</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="cart-summary">
                    <h2>Order Summary</h2>
                    
                    <form method="POST" id="checkoutForm">
                        <p>Subtotal: <strong><?= formatPrice($total) ?></strong></p>
                        
                        <h4>Delivery Options</h4>
                        <label><input type="radio" name="delivery" value="free" required> Free (7–10 days)</label>
                        <label><input type="radio" name="delivery" value="standard"> Standard – $5.99 (3–5 days)</label>
                        <label><input type="radio" name="delivery" value="express"> Express – $12.99 (1–2 days)</label>
                        <label><input type="radio" name="delivery" value="next"> Next Day – $19.99</label>
                        
                        <p style="margin-top: 1rem; font-size: 0.9rem;">
                            Delivery to:<br>
                            <?= nl2br(htmlspecialchars($user['address'])) ?>
                        </p>
                        
                        <p class="total">
                            <span>Estimated Total</span>
                            <strong id="finalTotal"><?= formatPrice($total) ?></strong>
                        </p>

                        <hr class="divider">

                        <h4>Payment Details</h4>
                        
                        <label for="card_name">Name on Card</label>
                        <input type="text" id="card_name" name="card_name" required>

                        <label for="card_number">Card Number</label>
                        <input type="text" id="card_number" name="card_number" maxlength="19" placeholder="1111 2222 3333 4444" required>

                        <div class="payment-row" style="display:flex; gap:0.75rem;">
                            <div class="payment-col" style="flex:1;">
                                <label for="card_exp">Expiry (MM/YY)</label>
                                <input type="text" id="card_exp" name="card_exp" placeholder="12/30" required>
                            </div>
                            <div class="payment-col" style="flex:1;">
                                <label for="card_cvv">CVV</label>
                                <input type="text" id="card_cvv" name="card_cvv" maxlength="4" required>
                            </div>
                        </div>

                        <small class="helper-text" style="display:block; margin-top:0.75rem;">
                            This is a demo checkout for your project. No real payment will be processed.
                        </small>
                        <br><br>
                        
                        <button type="submit" name="checkout" class="btn">Pay &amp; Place Order</button>
                    </form>
                </div>

            </div>
        <?php endif; ?>
    </main>

    <script>
    function changeQty(button, delta) {
        const form = button.closest('form');
        const input = form.querySelector('input[name="qty"]');
        let value = parseInt(input.value || '1', 10);
        if (isNaN(value)) value = 1;
        value += delta;
        if (value < 1) value = 1;
        input.value = value;
        form.submit();
    }

    document.querySelectorAll('input[name="delivery"]').forEach(radio => {
        radio.addEventListener('change', function() {
            let fee = 0;
            if (this.value === 'standard') fee = 5.99;
            else if (this.value === 'express') fee = 12.99;
            else if (this.value === 'next') fee = 19.99;
            
            const subtotal = <?= json_encode((float)$total) ?>;
            const total = subtotal + fee;
            document.getElementById('finalTotal').textContent = '$' + total.toFixed(2);
        });
    });
    </script>

    <?php footer_template(); ?>
</body>
</html>
