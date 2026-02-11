<?php
require_once 'functions.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $subject = $_POST['subject'];
    $rating = (int)$_POST['rating'];
    $message = $_POST['message'];
    
    if ($rating == 0) {
        $error = 'Please select a rating';
    } else {
        $uid = isLoggedIn() ? $_SESSION['user_id'] : null;
        saveFeedback($uid, $subject, $rating, $message);
        $success = 'Thank you for your feedback!';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Feedback - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <?php header_template('feedback'); ?>
    
    <main>
        <div class="form-box">
            <h1>Share Your Feedback</h1>
            
            <?php if ($error): ?>
                <div class="alert error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <label>Subject</label>
                <select name="subject">
                    <option value="general">General Feedback</option>
                    <option value="product">Product's Quality</option>
                    <option value="delivery">Delivery Service</option>
                    <option value="website">Website Experience</option>
                </select>
                
                <label>Rating</label>
                <div class="stars" id="stars">
                    <span data-value="1">☆</span>
                    <span data-value="2">☆</span>
                    <span data-value="3">☆</span>
                    <span data-value="4">☆</span>
                    <span data-value="5">☆</span>
                </div>
                <input type="hidden" name="rating" id="rating" value="0">
                
                <label>Message</label>
                <textarea name="message" rows="5" required></textarea>
                
                <button type="submit" class="btn">Submit Feedback</button>
            </form>
        </div>
    </main>

    <script>
    document.querySelectorAll('#stars span').forEach(star => {
        star.addEventListener('click', function() {
            let val = this.dataset.value;
            document.getElementById('rating').value = val;
            document.querySelectorAll('#stars span').forEach((s, i) => {
                s.textContent = i < val ? '★' : '☆';
                s.style.color = i < val ? 'rgba(231, 203, 41, 1)' : 'rgba(204, 204, 204, 1)';
            });
        });
    });
    </script>

    <?php footer_template(); ?>
</body>
</html>