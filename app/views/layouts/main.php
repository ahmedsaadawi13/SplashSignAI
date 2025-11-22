// FILE: /app/views/layouts/main.php
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($title) ? View::escape($title) : 'SplashSignAI'; ?></title>
    <link rel="stylesheet" href="<?php echo View::asset('css/style.css'); ?>">
</head>
<body>
    <header>
        <div class="container">
            <h1>SplashSignAI</h1>
            <nav>
                <a href="/dashboard">Dashboard</a>
                <?php if (Auth::can('view_all_envelopes')): ?>
                    <a href="/envelopes">Envelopes</a>
                <?php endif; ?>
                <?php if (Auth::can('manage_templates')): ?>
                    <a href="/templates">Templates</a>
                <?php endif; ?>
                <?php if (Auth::can('manage_users')): ?>
                    <a href="/users">Users</a>
                <?php endif; ?>
                <?php if (Auth::can('manage_webhooks')): ?>
                    <a href="/webhooks">Webhooks</a>
                <?php endif; ?>
                <?php if (Auth::isTenantAdmin()): ?>
                    <a href="/subscription">Subscription</a>
                    <a href="/billing">Billing</a>
                <?php endif; ?>
                <?php if (Auth::isPlatformAdmin()): ?>
                    <a href="/tenants">Tenants</a>
                <?php endif; ?>
                <a href="/auth/logout">Logout (<?php echo View::escape(Auth::user()['name']); ?>)</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <?php echo $content; ?>
    </main>

    <script src="<?php echo View::asset('js/main.js'); ?>"></script>
</body>
</html>
