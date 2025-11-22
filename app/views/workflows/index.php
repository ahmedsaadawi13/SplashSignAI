// FILE: /app/views/workflows/index.php
<h2>Workflows</h2>

<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Description</th>
                <th>Status</th>
                <th>Created</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($workflows)): ?>
                <?php foreach ($workflows as $workflow): ?>
                    <tr>
                        <td><?php echo View::escape($workflow['name']); ?></td>
                        <td><?php echo View::escape($workflow['description']); ?></td>
                        <td><span class="badge badge-<?php echo $workflow['is_active'] ? 'completed' : 'canceled'; ?>"><?php echo $workflow['is_active'] ? 'Active' : 'Inactive'; ?></span></td>
                        <td><?php echo View::formatDate($workflow['created_at'], 'Y-m-d'); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" class="text-center">No workflows configured.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
