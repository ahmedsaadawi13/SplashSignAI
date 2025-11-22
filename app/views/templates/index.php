// FILE: /app/views/templates/index.php
<div class="flex justify-between items-center mb-20">
    <h2>Document Templates</h2>
    <a href="/templates/create" class="btn btn-primary">Create New Template</a>
</div>

<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Category</th>
                <th>Version</th>
                <th>Status</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($templates)): ?>
                <?php foreach ($templates as $template): ?>
                    <tr>
                        <td><?php echo View::escape($template['name']); ?></td>
                        <td><?php echo View::escape($template['category']); ?></td>
                        <td>v<?php echo $template['version_number']; ?></td>
                        <td><?php echo $template['is_active'] ? '<span class="badge badge-completed">Active</span>' : '<span class="badge badge-canceled">Inactive</span>'; ?></td>
                        <td><?php echo View::formatDate($template['created_at'], 'Y-m-d'); ?></td>
                        <td><a href="/templates/<?php echo $template['id']; ?>" class="btn btn-primary">View</a></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" class="text-center">No templates found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
