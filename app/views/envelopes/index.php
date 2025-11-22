// FILE: /app/views/envelopes/index.php
<div class="flex justify-between items-center mb-20">
    <h2>Envelopes</h2>
    <a href="/envelopes/create" class="btn btn-primary">Create New Envelope</a>
</div>

<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>Envelope #</th>
                <th>Subject</th>
                <th>Status</th>
                <th>Created</th>
                <th>Completed</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($envelopes)): ?>
                <?php foreach ($envelopes as $envelope): ?>
                    <tr>
                        <td><?php echo View::escape($envelope['envelope_number']); ?></td>
                        <td><?php echo View::escape($envelope['subject']); ?></td>
                        <td><span class="badge badge-<?php echo $envelope['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $envelope['status'])); ?></span></td>
                        <td><?php echo View::formatDate($envelope['created_at'], 'Y-m-d H:i'); ?></td>
                        <td><?php echo $envelope['completed_at'] ? View::formatDate($envelope['completed_at'], 'Y-m-d H:i') : '-'; ?></td>
                        <td>
                            <a href="/envelopes/<?php echo $envelope['id']; ?>" class="btn btn-primary">View</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" class="text-center">No envelopes found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
