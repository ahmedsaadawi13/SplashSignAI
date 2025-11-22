// FILE: /app/views/auth/login.php
<div class="auth-box">
    <h2>Login to SplashSignAI</h2>

    <?php if (isset($errors) && !empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <p><?php echo View::escape($error); ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="/auth/login">
        <?php echo View::csrfField(); ?>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" class="form-control" required autofocus value="<?php echo View::escape($email ?? ''); ?>">
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" class="form-control" required>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary btn-block">Login</button>
        </div>
    </form>

    <div class="text-center mt-20">
        <p>Don't have an account? <a href="/auth/register">Register here</a></p>
    </div>

    <div class="alert alert-info mt-20">
        <strong>Demo Credentials:</strong><br>
        <strong>Acme Legal:</strong> john@acmelegal.com / admin123<br>
        <strong>Skyline Realty:</strong> emily@skylinerealty.com / admin123
    </div>
</div>
