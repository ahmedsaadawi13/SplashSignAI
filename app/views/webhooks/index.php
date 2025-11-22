// FILE: /app/views/webhooks/index.php
<h2>Webhooks</h2>

<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>Name</th>
                <th>URL</th>
                <th>Events</th>
                <th>Status</th>
                <th>Created</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($webhooks)): ?>
                <?php foreach ($webhooks as $webhook): ?>
                    <tr>
                        <td><?php echo View::escape($webhook['name']); ?></td>
                        <td><?php echo View::escape($webhook['target_url']); ?></td>
                        <td><?php echo count(json_decode($webhook['events_json'], true)); ?> events</td>
                        <td><span class="badge badge-<?php echo $webhook['is_active'] ? 'completed' : 'canceled'; ?>"><?php echo $webhook['is_active'] ? 'Active' : 'Inactive'; ?></span></td>
                        <td><?php echo View::formatDate($webhook['created_at'], 'Y-m-d'); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" class="text-center">No webhooks configured.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
