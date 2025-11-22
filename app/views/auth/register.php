// FILE: /app/views/auth/register.php
<div class="auth-box">
    <h2>Register for SplashSignAI</h2>

    <?php if (isset($errors) && !empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $field => $fieldErrors): ?>
                <?php if (is_array($fieldErrors)): ?>
                    <?php foreach ($fieldErrors as $error): ?>
                        <p><?php echo View::escape($error); ?></p>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p><?php echo View::escape($fieldErrors); ?></p>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="/auth/register">
        <?php echo View::csrfField(); ?>

        <div class="form-group">
            <label for="company_name">Company Name</label>
            <input type="text" id="company_name" name="company_name" class="form-control" required value="<?php echo View::escape($company_name ?? ''); ?>">
        </div>

        <div class="form-group">
            <label for="name">Your Name</label>
            <input type="text" id="name" name="name" class="form-control" required value="<?php echo View::escape($name ?? ''); ?>">
        </div>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" class="form-control" required value="<?php echo View::escape($email ?? ''); ?>">
        </div>

        <div class="form-group">
            <label for="password">Password (min 8 characters)</label>
            <input type="password" id="password" name="password" class="form-control" required>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary btn-block">Create Account</button>
        </div>
    </form>

    <div class="text-center mt-20">
        <p>Already have an account? <a href="/auth/login">Login here</a></p>
    </div>
</div>
