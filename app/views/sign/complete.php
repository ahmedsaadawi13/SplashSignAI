// FILE: /app/views/sign/complete.php
<div class="card text-center">
    <h2>Thank You!</h2>
    <div class="alert alert-success">
        <strong>Document Signed Successfully</strong>
    </div>
    <p>Your signature has been recorded for:</p>
    <h3><?php echo View::escape($envelope['subject']); ?></h3>
    <p>You will receive a confirmation email shortly.</p>
</div>
