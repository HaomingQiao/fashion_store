<?php 
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'functions.php';

$cat = $_GET['cat'] ?? 'all';
$products = getProducts($cat);

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add'])) {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
    addToCart($_POST['pid'], $_POST['size'], $_POST['color']);
    $msg = 'Added to cart!';
}

$catNames = [
    'all'      => 'All Products',
    'male'     => "Male's Collection",
    'female'   => "Female's Collection",
    'children' => "Children's Collection",
    'sport'    => 'Sports Collection'
];

// Fallback for weird/unknown ?cat values
$titleCat = $catNames[$cat] ?? 'All Products';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($titleCat) ?> - <?= htmlspecialchars(SITE_NAME) ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <?php header_template($cat); ?>
    
    <main>
        <h1><?= htmlspecialchars($titleCat) ?></h1>
        
        <?php if (isset($msg)): ?>
            <div class="alert success"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>
        
        <div class="filters">
            <a href="products.php?cat=all" class="filter-btn <?= $cat=='all'?'active':'' ?>">All</a>
            <a href="products.php?cat=male" class="filter-btn <?= $cat=='male'?'active':'' ?>">Male</a>
            <a href="products.php?cat=female" class="filter-btn <?= $cat=='female'?'active':'' ?>">Female</a>
            <a href="products.php?cat=children" class="filter-btn <?= $cat=='children'?'active':'' ?>">Children</a>
            <a href="products.php?cat=sport" class="filter-btn <?= $cat=='sport'?'active':'' ?>">Sport</a>
        </div>
        
        <div class="products">
            <?php if (empty($products)): ?>
                <p>No products found in this category.</p>
            <?php else: ?>
                <?php foreach ($products as $p): 
                    $sizes  = !empty($p['sizes'])  ? explode(',', $p['sizes'])  : [];
                    $colors = !empty($p['colors']) ? explode(',', $p['colors']) : [];
                ?>
                    <div class="product-card">
                        <div class="p-img">
                            <!-- icon is an emoji from the DB (👕, 👗, etc.) -->
                            <?= htmlspecialchars($p['icon']) ?>
                        </div>
                        <div class="p-info">
                            <h3><?= htmlspecialchars($p['name']) ?></h3>
                            <p><?= htmlspecialchars($p['description']) ?></p>
                            <div class="price"><?= formatPrice($p['price']) ?></div>
                            
                            <form method="POST">
                                <input type="hidden" name="pid" value="<?= (int)$p['product_id'] ?>">
                                
                                <?php if (!empty($sizes)): ?>
                                    <select name="size" required>
                                        <option value="">Size</option>
                                        <?php foreach ($sizes as $s): 
                                            $s = trim($s);
                                            if ($s === '') continue;
                                        ?>
                                            <option value="<?= htmlspecialchars($s) ?>"><?= htmlspecialchars($s) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php endif; ?>
                                
                                <?php if (!empty($colors)): ?>
                                    <select name="color" required>
                                        <option value="">Color</option>
                                        <?php foreach ($colors as $c): 
                                            $c = trim($c);
                                            if ($c === '') continue;
                                        ?>
                                            <option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php endif; ?>
                                
                                <button type="submit" name="add" class="btn">Add to Cart</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <?php footer_template(); ?>
</body>
</html>
