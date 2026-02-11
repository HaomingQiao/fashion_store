<?php
require_once 'functions.php';

$error = '';
$success = '';
$name = '';
$email = '';
$subject = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    if ($name === '' || $email === '' || $message === '') {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        saveContact($name, $email, $subject, $message);
        $success = 'Thank you, your message has been sent. Our team will get back to you as soon as possible.';
        $name = $email = $subject = $message = '';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Contact Us - <?= SITE_NAME ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <?php header_template('contact'); ?>
    
    <main>
        <div class="form-box">
            <h1>Contact Us</h1>
            <p class="page-subtitle">
                Have a question about your order, delivery or sizing? Our team is here to help.
            </p>
            
            <?php if ($error): ?>
                <div class="alert error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <form method="POST" novalidate>
                <label for="name">Name *</label>
                <input type="text" id="name" name="name" value="<?= htmlspecialchars($name) ?>" required>
                
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
                
                <label for="subject">Subject</label>
                <input type="text" id="subject" name="subject" value="<?= htmlspecialchars($subject) ?>">
                
                <label for="message">Message *</label>
                <textarea id="message" name="message" rows="5" required><?= htmlspecialchars($message) ?></textarea>
                
                <button type="submit" class="btn">Send Message</button>
            </form>
            
            <div style="margin-top: 2rem; text-align: center;">
                <h3>Other Ways to Reach Us</h3>
                <p class="helper-text">
                    Our support team is available Monday to Friday, 9am–5pm AEST.
                </p>
                <p>Email: support@beya.com</p>
                <p>Phone: 1-800-FASHION</p>
                <p>Address: 123 Saint Bueno Aires St, Sydney NSW 2002</p>
            </div>
        </div>
    </main>

    <?php footer_template(); ?>
</body>
</html>
