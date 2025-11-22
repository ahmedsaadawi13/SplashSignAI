// FILE: /app/views/tenants/index.php
<h2>Tenants</h2>

<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Code</th>
                <th>Contact</th>
                <th>Email</th>
                <th>Status</th>
                <th>Created</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($tenants)): ?>
                <?php foreach ($tenants as $tenant): ?>
                    <tr>
                        <td><?php echo View::escape($tenant['name']); ?></td>
                        <td><?php echo View::escape($tenant['code']); ?></td>
                        <td><?php echo View::escape($tenant['primary_contact_name']); ?></td>
                        <td><?php echo View::escape($tenant['primary_contact_email']); ?></td>
                        <td><span class="badge badge-<?php echo $tenant['status'] === 'active' ? 'completed' : 'canceled'; ?>"><?php echo ucfirst($tenant['status']); ?></span></td>
                        <td><?php echo View::formatDate($tenant['created_at'], 'Y-m-d'); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" class="text-center">No tenants found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
