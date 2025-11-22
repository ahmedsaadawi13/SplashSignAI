// FILE: /app/views/layouts/auth.php
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($title) ? View::escape($title) : 'SplashSignAI - Login'; ?></title>
    <link rel="stylesheet" href="<?php echo View::asset('css/style.css'); ?>">
</head>
<body>
    <div class="auth-container">
        <?php echo $content; ?>
    </div>
</body>
</html>
