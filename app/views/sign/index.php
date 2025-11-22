// FILE: /app/views/sign/index.php
<div class="card">
    <h2>Sign Document</h2>
    <h3><?php echo View::escape($envelope['subject']); ?></h3>
    <p><?php echo View::escape($envelope['message']); ?></p>

    <div class="alert alert-info">
        <strong>Signer:</strong> <?php echo View::escape($signer['signer_name']); ?><br>
        <strong>Email:</strong> <?php echo View::escape($signer['signer_email']); ?>
    </div>
</div>

<?php if ($signer['status'] === 'signed'): ?>
    <div class="alert alert-success">
        <strong>Document Already Signed</strong><br>
        You signed this document on <?php echo View::formatDate($signer['signed_at']); ?>
    </div>
<?php else: ?>
    <form method="POST" action="/sign/<?php echo $envelope['id']; ?>/<?php echo $signer['signing_url_token']; ?>" id="sign-form">
        <?php echo View::csrfField(); ?>

        <?php if (!empty($fields)): ?>
            <div class="card">
                <h3>Please fill in the required fields:</h3>
                <?php foreach ($fields as $field): ?>
                    <div class="form-group">
                        <label><?php echo View::escape($field['field_name']); ?><?php echo $field['required'] ? ' *' : ''; ?></label>
                        <?php if ($field['field_type'] === 'text' || $field['field_type'] === 'email'): ?>
                            <input type="<?php echo $field['field_type']; ?>" name="fields[<?php echo $field['id']; ?>]" class="form-control" <?php echo $field['required'] ? 'required' : ''; ?>>
                        <?php elseif ($field['field_type'] === 'textarea'): ?>
                            <textarea name="fields[<?php echo $field['id']; ?>]" class="form-control" <?php echo $field['required'] ? 'required' : ''; ?>></textarea>
                        <?php elseif ($field['field_type'] === 'date'): ?>
                            <input type="date" name="fields[<?php echo $field['id']; ?>]" class="form-control" <?php echo $field['required'] ? 'required' : ''; ?>>
                        <?php elseif ($field['field_type'] === 'number'): ?>
                            <input type="number" name="fields[<?php echo $field['id']; ?>]" class="form-control" <?php echo $field['required'] ? 'required' : ''; ?>>
                        <?php elseif ($field['field_type'] === 'checkbox'): ?>
                            <input type="checkbox" name="fields[<?php echo $field['id']; ?>]" value="1" <?php echo $field['required'] ? 'required' : ''; ?>>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <h3>Signature *</h3>
            <p>Please sign in the box below:</p>
            <canvas id="signature-canvas" width="600" height="200"></canvas>
            <br>
            <button type="button" id="clear-signature" class="btn btn-danger mt-20">Clear Signature</button>
            <input type="hidden" name="signature" id="signature-data" required>
        </div>

        <div class="card">
            <button type="submit" class="btn btn-success btn-block">Sign Document</button>
            <button type="button" class="btn btn-danger btn-block mt-20" onclick="if(confirm('Are you sure you want to decline?')) document.getElementById('decline-form').submit();">Decline to Sign</button>
        </div>
    </form>

    <form method="POST" action="/sign/<?php echo $envelope['id']; ?>/<?php echo $signer['signing_url_token']; ?>/decline" id="decline-form" style="display:none;">
        <?php echo View::csrfField(); ?>
        <input type="hidden" name="reason" value="Declined by signer">
    </form>

    <script>
        document.getElementById('sign-form').addEventListener('submit', function(e) {
            const canvas = document.getElementById('signature-canvas');
            const signatureData = canvas.toDataURL();
            document.getElementById('signature-data').value = signatureData;
        });
    </script>
<?php endif; ?>
