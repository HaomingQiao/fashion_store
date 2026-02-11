<?php
require_once 'functions.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error   = '';
$success = '';

$first   = '';
$last    = '';
$email   = '';
$address = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email   = trim($_POST['email']   ?? '');
    $pass    = $_POST['password']    ?? '';
    $pass2   = $_POST['password2']   ?? '';
    $first   = trim($_POST['first']  ?? '');
    $last    = trim($_POST['last']   ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($first === '' || $last === '' || $email === '' || $pass === '' || $pass2 === '') {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($pass !== $pass2) {
        $error = 'Passwords do not match.';
    } elseif (strlen($pass) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        try {
            if (register($email, $pass, $first, $last, $address)) {
                $success = 'Registration successful! You can now log in.';
                $first = $last = $email = $address = '';
            } else {
                $error = 'Could not complete registration. Please try again.';
            }
        } catch (Exception $e) {
            $error = 'An account with that email already exists.';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Register - <?= SITE_NAME ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <?php header_template(); ?>
    
    <main>
        <div class="form-box">
            <h1>Create Account</h1>
            <p class="page-subtitle">
                Create your <?= SITE_NAME ?> account to enjoy faster checkout and easy order tracking.
            </p>
            
            <?php if ($error): ?>
                <div class="alert error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <form method="POST" novalidate>
                <label for="first">First Name</label>
                <input
                    type="text"
                    id="first"
                    name="first"
                    value="<?= htmlspecialchars($first) ?>"
                    required
                >
                
                <label for="last">Last Name</label>
                <input
                    type="text"
                    id="last"
                    name="last"
                    value="<?= htmlspecialchars($last) ?>"
                    required
                >
                
                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= htmlspecialchars($email) ?>"
                    required
                >
                
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                >
                
                <label for="password2">Confirm Password</label>
                <input
                    type="password"
                    id="password2"
                    name="password2"
                    required
                >
                
                <label for="address">Address</label>
                <textarea
                    id="address"
                    name="address"
                    rows="3"
                ><?= htmlspecialchars($address) ?></textarea>
                
                <button type="submit" class="btn">Register</button>
            </form>
            
            <p style="margin-top:1rem;">
                Already have an account? <a href="login.php">Login here</a>
            </p>
        </div>
    </main>

    <?php footer_template(); ?>
</body>
</html>
