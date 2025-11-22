// FILE: /app/views/layouts/sign.php
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Document - SplashSignAI</title>
    <link rel="stylesheet" href="<?php echo View::asset('css/style.css'); ?>">
</head>
<body>
    <header>
        <div class="container">
            <h1>SplashSignAI</h1>
        </div>
    </header>

    <main class="container">
        <?php echo $content; ?>
    </main>

    <script src="<?php echo View::asset('js/main.js'); ?>"></script>
</body>
</html>
