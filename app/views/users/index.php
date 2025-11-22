// FILE: /app/views/users/index.php
<h2>Users</h2>

<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Last Login</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($users)): ?>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo View::escape($user['name']); ?></td>
                        <td><?php echo View::escape($user['email']); ?></td>
                        <td><?php echo View::escape(ucfirst(str_replace('_', ' ', $user['role']))); ?></td>
                        <td><span class="badge badge-<?php echo $user['status'] === 'active' ? 'completed' : 'canceled'; ?>"><?php echo ucfirst($user['status']); ?></span></td>
                        <td><?php echo $user['last_login_at'] ? View::formatDate($user['last_login_at']) : 'Never'; ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" class="text-center">No users found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
