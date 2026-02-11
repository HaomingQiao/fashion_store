<?php
require_once 'config.php';

/**
 * PRODUCTS & CATALOG
 */
function getProducts($category = null, $search = null, $sort = 'newest') {
    global $pdo;

    $sql    = "SELECT * FROM products WHERE 1";
    $params = [];

    if ($category && $category !== 'all') {
        $sql      .= " AND category = ?";
        $params[] = $category;
    }

    if ($search) {
        $sql .= " AND (name LIKE ? OR description LIKE ?)";
        $like      = '%' . $search . '%';
        $params[]  = $like;
        $params[]  = $like;
    }

    switch ($sort) {
        case 'price_asc':
            $sql .= " ORDER BY price ASC";
            break;
        case 'price_desc':
            $sql .= " ORDER BY price DESC";
            break;
        case 'newest':
        default:
            $sql .= " ORDER BY created_at DESC";
            break;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getLatestProducts($limit = 4) {
    global $pdo;
    $limit = (int)$limit;
    if ($limit < 1) $limit = 4;
    $sql  = "SELECT * FROM products ORDER BY created_at DESC LIMIT {$limit}";
    $stmt = $pdo->query($sql);
    return $stmt->fetchAll();
}

/**
 * AUTH & USER
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function getUser() {
    global $pdo;
    if (!isLoggedIn()) {
        return null;
    }
    $userId = (int)$_SESSION['user_id'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user) {
        return null;
    }
    if (!array_key_exists('loyalty_points', $user) || $user['loyalty_points'] === null) {
        $user['loyalty_points'] = 0;
    }
    return $user;
}

function register($email, $password, $first, $last, $address) {
    global $pdo;
    $email = trim(strtolower($email));
    $hash  = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("
        INSERT INTO users (email, password_hash, first_name, last_name, address) 
        VALUES (?, ?, ?, ?, ?)
    ");
    return $stmt->execute([$email, $hash, $first, $last, $address]);
}

function login($email, $password) {
    global $pdo;
    $email = trim(strtolower($email));
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['user_id'];
        return true;
    }
    return false;
}

/**
 * CART
 */
function getCart() {
    global $pdo;
    if (!isLoggedIn()) return [];
    $stmt = $pdo->prepare("
        SELECT c.*, p.name, p.price, p.icon 
        FROM cart c 
        JOIN products p ON c.product_id = p.product_id 
        WHERE c.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetchAll();
}

function getCartCount() {
    global $pdo;
    if (!isLoggedIn()) return 0;
    $stmt = $pdo->prepare("SELECT SUM(quantity) AS total FROM cart WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $result = $stmt->fetch();
    return !empty($result['total']) ? (int)$result['total'] : 0;
}

function addToCart($product_id, $size, $color, $qty = 1) {
    global $pdo;
    if (!isLoggedIn()) return false;
    $product_id = (int)$product_id;
    $qty        = max(1, (int)$qty);

    $stmt = $pdo->prepare("
        SELECT * FROM cart 
        WHERE user_id = ? AND product_id = ? AND size = ? AND color = ?
        LIMIT 1
    ");
    $stmt->execute([$_SESSION['user_id'], $product_id, $size, $color]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        $stmt = $pdo->prepare("UPDATE cart SET quantity = quantity + ? WHERE cart_id = ? AND user_id = ?");
        return $stmt->execute([$qty, $existing['cart_id'], $_SESSION['user_id']]);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO cart (user_id, product_id, size, color, quantity) 
            VALUES (?, ?, ?, ?, ?)
        ");
        return $stmt->execute([$_SESSION['user_id'], $product_id, $size, $color, $qty]);
    }
}

function updateCart($cart_id, $qty) {
    global $pdo;
    if (!isLoggedIn()) return false;
    $cart_id = (int)$cart_id;
    $qty     = (int)$qty;

    if ($qty <= 0) {
        $stmt = $pdo->prepare("DELETE FROM cart WHERE cart_id = ? AND user_id = ?");
        return $stmt->execute([$cart_id, $_SESSION['user_id']]);
    }
    $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE cart_id = ? AND user_id = ?");
    return $stmt->execute([$qty, $cart_id, $_SESSION['user_id']]);
}

function removeFromCart($cart_id) {
    global $pdo;
    if (!isLoggedIn()) return false;
    $cart_id = (int)$cart_id;
    $stmt = $pdo->prepare("DELETE FROM cart WHERE cart_id = ? AND user_id = ?");
    return $stmt->execute([$cart_id, $_SESSION['user_id']]);
}

function getCartTotal() {
    global $pdo;
    if (!isLoggedIn()) return 0.0;
    $stmt = $pdo->prepare("
        SELECT SUM(c.quantity * p.price) AS total 
        FROM cart c 
        JOIN products p ON c.product_id = p.product_id 
        WHERE c.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $result = $stmt->fetch();
    return isset($result['total']) ? (float)$result['total'] : 0.0;
}

/**
 * ORDERS
 */
function createOrder($user_id, $delivery_option, $delivery_fee) {
    global $pdo;
    if (!isLoggedIn() || (int)$_SESSION['user_id'] !== (int)$user_id) return false;

    $delivery_fee = (float)$delivery_fee;
    $pdo->beginTransaction();

    try {
        $items = getCart();
        if (empty($items)) {
            $pdo->rollBack();
            return false;
        }

        $subtotal = getCartTotal();
        if ($subtotal <= 0) {
            $pdo->rollBack();
            return false;
        }

        $total = $subtotal + $delivery_fee;
        $order_id = 'ORD' . time() . rand(100, 999);
        $pointsEarned = (int)floor($total);

        $stmt = $pdo->prepare("
            INSERT INTO orders (
                order_id, user_id, subtotal, delivery_option, delivery_fee, total, points_earned
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $order_id,
            $user_id,
            $subtotal,
            $delivery_option,
            $delivery_fee,
            $total,
            $pointsEarned
        ]);

        foreach ($items as $item) {
            $price    = (float)$item['price'];
            $quantity = (int)$item['quantity'];
            $lineSub  = $price * $quantity;

            $stmt = $pdo->prepare("
                INSERT INTO order_items 
                    (order_id, product_id, product_name, size, color, quantity, price, subtotal) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $order_id,
                $item['product_id'],
                $item['name'],
                $item['size'],
                $item['color'],
                $quantity,
                $price,
                $lineSub
            ]);
        }

        $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->execute([$user_id]);

        $stmt = $pdo->prepare("
            UPDATE users 
            SET loyalty_points = loyalty_points + ? 
            WHERE user_id = ?
        ");
        $stmt->execute([$pointsEarned, $user_id]);

        $pdo->commit();
        return $order_id;

    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}

function markOrderPaid($order_id) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE orders SET status = 'paid' WHERE order_id = ?");
    $stmt->execute([$order_id]);
}

function getOrders($user_id) {
    global $pdo;
    $user_id = (int)$user_id;
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

function getOrderItems($order_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $stmt->execute([$order_id]);
    return $stmt->fetchAll();
}

/**
 * SIMPLE DELIVERY TRACKING
 */
function getOrderTrackingInfo(array $order) {
    $option = $order['delivery_option'] ?? 'free';
    $days   = 7;
    switch ($option) {
        case 'free':     $days = 10; break;
        case 'standard': $days = 5;  break;
        case 'express':  $days = 2;  break;
        case 'next':     $days = 1;  break;
    }

    $orderDate = $order['order_date'] ?? date('Y-m-d H:i:s');
    $orderTs   = strtotime($orderDate);
    if ($orderTs === false) $orderTs = time();

    $etaTs = strtotime("+$days days", $orderTs);
    $eta   = date('F d, Y', $etaTs);

    $now = time();
    if ($now < $orderTs + 24 * 60 * 60) {
        $stage = 'Processing';
    } elseif ($now < $etaTs) {
        $stage = 'In transit';
    } else {
        $stage = 'Delivered (estimated)';
    }

    $numericId = preg_replace('/\D/', '', (string)$order['order_id']);
    $numericId = $numericId !== '' ? $numericId : '0';
    $trackingNumber = 'BEYA' . str_pad(substr($numericId, -6), 6, '0', STR_PAD_LEFT);

    return [
        'stage'           => $stage,
        'eta'             => $eta,
        'tracking_number' => $trackingNumber,
    ];
}

/**
 * ADMIN REPORTING
 */
function getRevenueOverview() {
    global $pdo;
    $sql = "
        SELECT 
            COALESCE(SUM(total), 0) AS total_revenue,
            COALESCE(SUM(CASE WHEN DATE(order_date) = CURDATE() THEN total ELSE 0 END), 0) AS today_revenue,
            COALESCE(SUM(CASE 
                WHEN YEAR(order_date) = YEAR(CURDATE()) 
                 AND MONTH(order_date) = MONTH(CURDATE())
                THEN total ELSE 0 END), 0) AS month_revenue,
            COALESCE(SUM(CASE 
                WHEN YEAR(order_date) = YEAR(CURDATE())
                THEN total ELSE 0 END), 0) AS year_revenue
        FROM orders
        WHERE status IN ('paid', 'completed')
    ";
    $stmt = $pdo->query($sql);
    $row  = $stmt->fetch();
    return [
        'total'      => isset($row['total_revenue']) ? (float)$row['total_revenue'] : 0,
        'today'      => isset($row['today_revenue']) ? (float)$row['today_revenue'] : 0,
        'this_month' => isset($row['month_revenue']) ? (float)$row['month_revenue'] : 0,
        'this_year'  => isset($row['year_revenue']) ? (float)$row['year_revenue'] : 0,
    ];
}

function getDailyRevenue($days = 7) {
    global $pdo;
    $days = max(1, (int)$days);
    $interval = max($days - 1, 0);
    $sql = "
        SELECT DATE(order_date) AS day, SUM(total) AS revenue
        FROM orders
        WHERE status IN ('paid','completed')
          AND order_date >= DATE_SUB(CURDATE(), INTERVAL {$interval} DAY)
        GROUP BY DATE(order_date)
        ORDER BY day DESC
    ";
    $stmt = $pdo->query($sql);
    return $stmt->fetchAll();
}

function getMonthlyRevenue($months = 6) {
    global $pdo;
    $months = max(1, (int)$months);
    $interval = max($months - 1, 0);
    $sql = "
        SELECT DATE_FORMAT(order_date, '%Y-%m') AS month, SUM(total) AS revenue
        FROM orders
        WHERE status IN ('paid','completed')
          AND order_date >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL {$interval} MONTH)
        GROUP BY DATE_FORMAT(order_date, '%Y-%m')
        ORDER BY month DESC
    ";
    $stmt = $pdo->query($sql);
    return $stmt->fetchAll();
}

function getYearlyRevenue($years = 5) {
    global $pdo;
    $years = max(1, (int)$years);
    $interval = max($years - 1, 0);
    $sql = "
        SELECT YEAR(order_date) AS year, SUM(total) AS revenue
        FROM orders
        WHERE status IN ('paid','completed')
          AND order_date >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-01-01'), INTERVAL {$interval} YEAR)
        GROUP BY YEAR(order_date)
        ORDER BY year DESC
    ";
    $stmt = $pdo->query($sql);
    return $stmt->fetchAll();
}

function getTopCustomers($limit = 5) {
    global $pdo;
    $limit = max(1, (int)$limit);
    $sql = "
        SELECT 
            u.user_id,
            u.first_name,
            u.last_name,
            u.email,
            SUM(o.total) AS total_spent,
            COUNT(o.order_id) AS orders_count
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        WHERE o.status IN ('paid','completed')
        GROUP BY u.user_id, u.first_name, u.last_name, u.email
        ORDER BY total_spent DESC, orders_count DESC, u.first_name ASC
        LIMIT {$limit}
    ";
    $stmt = $pdo->query($sql);
    return $stmt->fetchAll();
}

/**
 * HELPERS
 */
function formatPrice($price) {
    return CURRENCY . number_format((float)$price, 2);
}

/**
 * LAYOUT
 */
function header_template($page = '') {
    $user      = getUser();
    $cartCount = getCartCount();
    ?>
    <header>
        <div class="container">
            <a href="index.php" class="logo">
                <?= htmlspecialchars(SITE_NAME, ENT_QUOTES, 'UTF-8'); ?>
            </a>
            <nav>
                <a href="index.php" <?= $page === 'home' ? 'class="active"' : ''; ?>>Home</a>
                <a href="products.php?cat=male" <?= $page === 'male' ? 'class="active"' : ''; ?>>Men</a>
                <a href="products.php?cat=female" <?= $page === 'female' ? 'class="active"' : ''; ?>>Women</a>
                <a href="products.php?cat=children" <?= $page === 'children' ? 'class="active"' : ''; ?>>Kids</a>
                <a href="products.php?cat=sport" <?= $page === 'sport' ? 'class="active"' : ''; ?>>Sport</a>
                <a href="about.php" <?= $page === 'about' ? 'class="active"' : ''; ?>>About</a>
                <a href="feedback.php" <?= $page === 'feedback' ? 'class="active"' : ''; ?>>Feedback</a>
                <a href="contact.php" <?= $page === 'contact' ? 'class="active"' : ''; ?>>Contact</a>
                <a href="cart.php" <?= $page === 'cart' ? 'class="active"' : ''; ?>>
                    Bag (<?= (int)$cartCount; ?>)
                </a>
                <?php if ($user && (int)$user['user_id'] === 1): ?>
                    <a href="admin_dashboard.php" <?= $page === 'admin' ? 'class="active"' : ''; ?>>
                        Dashboard
                    </a>
                <?php endif; ?>
                <?php if ($user): ?>
                    <a href="orders.php" <?= $page === 'orders' ? 'class="active"' : ''; ?>>Orders</a>
                <?php endif; ?>
            </nav>
            <div class="user-area">
                <?php if ($user): ?>
                    <?php $points = isset($user['loyalty_points']) ? (int)$user['loyalty_points'] : 0; ?>
                    <span>
                        Hi, <?= htmlspecialchars($user['first_name'], ENT_QUOTES, 'UTF-8'); ?>
                        (<?= $points; ?> pts)
                    </span>
                    <a href="logout.php" class="btn">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </header>
    <?php
}

function footer_template() {
    ?>
    <footer>
        <p>&copy; <?= date('Y'); ?> 
            <?= htmlspecialchars(SITE_NAME, ENT_QUOTES, 'UTF-8'); ?>. 
            All rights reserved.
        </p>
    </footer>
    <?php
}
