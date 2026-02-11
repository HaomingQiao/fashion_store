<?php require_once 'functions.php'; ?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>About Us - <?= SITE_NAME ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <?php header_template('about'); ?>
    
    <main>
        <div class="content-box">
            <h1>About Us</h1>
            <p class="page-subtitle">
                Modern essentials, considered details and everyday comfort – welcome to <?= SITE_NAME ?>.
            </p>
            
            <h2>Welcome to <?= SITE_NAME ?></h2>
            <p>
                <?= SITE_NAME ?> is your destination for modern, everyday style. 
                We bring together menswear, womenswear, kids and sport pieces in one easy-to-shop place,
                delivered straight to your door.
            </p>
            
            <h3>Our Story</h3>
            <p>
                Founded in 2023, <?= SITE_NAME ?> was created with a simple mission: 
                to make online fashion shopping effortless, fun and affordable, 
                without compromising on quality or service.
            </p>
            
            <h3>What We Offer</h3>
            <ul>
                <li>A wide selection of fashion for the whole family</li>
                <li>Everyday pricing with great value</li>
                <li>Fast and reliable delivery across Australia</li>
                <li>Secure payments for peace of mind</li>
                <li>Simple, hassle-free returns</li>
            </ul>
            
            <h3>Contact Us</h3>
            <p>
                Email: support@beya.com<br>
                Phone: 1-800-FASHION<br>
                Address: 123 Saint Bueno Aires St, Sydney NSW 2002
            </p>
        </div>
    </main>

    <?php footer_template(); ?>
</body>
</html>
