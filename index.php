<?php require_once 'functions.php'; ?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_NAME ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <?php header_template('home'); ?>
    
    <main>
        <div class="hero">
            <h1>New Season. Beya Collection.</h1>
            <p>Modern essentials inspired by classic style. Shop the latest looks for him, her, kids and sport.</p>
            <a href="products.php?cat=all" class="btn">Shop All Products</a>
        </div>

        <h2 style="text-align:center; margin: 2rem 0; letter-spacing:0.12em; text-transform:uppercase; font-size:0.95rem;">
            Shop by Category
        </h2>
        <div class="categories">
            <a href="products.php?cat=male" class="cat-card">
                <div class="cat-icon">👔</div>
                <h3>Menswear</h3>
                <p>Shirts, denim and everyday essentials for him.</p>
            </a>
            <a href="products.php?cat=female" class="cat-card">
                <div class="cat-icon">👗</div>
                <h3>Womenswear</h3>
                <p>Effortless dresses, outerwear and wardrobe favourites for her.</p>
            </a>
            <a href="products.php?cat=children" class="cat-card">
                <div class="cat-icon">🎒</div>
                <h3>Kids</h3>
                <p>Comfortable everyday pieces for the little ones.</p>
            </a>
            <a href="products.php?cat=sport" class="cat-card">
                <div class="cat-icon">⚽</div>
                <h3>Sport</h3>
                <p>Activewear designed for movement and performance.</p>
            </a>
        </div>
    </main>

    <?php footer_template(); ?>
</body>
</html>
