// FILE: /app/views/templates/create.php
<h2>Create New Template</h2>

<?php if (isset($error)): ?>
    <div class="alert alert-error"><?php echo View::escape($error); ?></div>
<?php endif; ?>

<div class="card">
    <form method="POST" action="/templates" enctype="multipart/form-data">
        <?php echo View::csrfField(); ?>

        <div class="form-group">
            <label for="name">Template Name</label>
            <input type="text" name="name" id="name" class="form-control" required value="<?php echo View::escape($name ?? ''); ?>">
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea name="description" id="description" class="form-control" rows="3"><?php echo View::escape($description ?? ''); ?></textarea>
        </div>

        <div class="form-group">
            <label for="category">Category</label>
            <input type="text" name="category" id="category" class="form-control" required value="<?php echo View::escape($category ?? ''); ?>">
        </div>

        <div class="form-group">
            <label for="template_file">Upload Template (PDF)</label>
            <input type="file" name="template_file" id="template_file" class="form-control" accept=".pdf" required>
        </div>

        <div class="form-group">
            <button type="submit" class="btn btn-primary">Create Template</button>
            <a href="/templates" class="btn">Cancel</a>
        </div>
    </form>
</div>
