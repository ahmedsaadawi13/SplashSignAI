// FILE: /app/views/envelopes/create.php
<h2>Create New Envelope</h2>

<?php if (isset($error)): ?>
    <div class="alert alert-error"><?php echo View::escape($error); ?></div>
<?php endif; ?>

<div class="card">
    <form method="POST" action="/envelopes" id="envelope-form">
        <?php echo View::csrfField(); ?>

        <div class="form-group">
            <label for="template_id">Select Template</label>
            <select name="template_id" id="template_id" class="form-control" required>
                <option value="">-- Select a template --</option>
                <?php if (isset($templates)): ?>
                    <?php foreach ($templates as $template): ?>
                        <option value="<?php echo $template['id']; ?>">
                            <?php echo View::escape($template['name']); ?> (<?php echo View::escape($template['category']); ?>)
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="subject">Subject</label>
            <input type="text" name="subject" id="subject" class="form-control" required>
        </div>

        <div class="form-group">
            <label for="message">Message</label>
            <textarea name="message" id="message" class="form-control" rows="4" required></textarea>
        </div>

        <h3>Signers</h3>
        <div id="signers-container">
            <div class="card signer-item">
                <h4>Signer 1</h4>
                <div class="form-group">
                    <label>Name</label>
                    <input type="text" name="signers[0][name]" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="signers[0][email]" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <input type="text" name="signers[0][role_name]" class="form-control" value="Signer">
                </div>
            </div>
        </div>

        <button type="button" id="add-signer-btn" class="btn btn-success mb-20">Add Another Signer</button>

        <div class="form-group">
            <button type="submit" class="btn btn-primary">Create & Save as Draft</button>
        </div>
    </form>
</div>
