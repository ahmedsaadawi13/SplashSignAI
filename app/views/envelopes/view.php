// FILE: /app/views/envelopes/view.php
<div class="flex justify-between items-center mb-20">
    <h2>Envelope: <?php echo View::escape($envelope['envelope_number']); ?></h2>
    <?php if ($envelope['status'] === 'draft' && Auth::can('create_envelopes')): ?>
        <a href="/envelopes/<?php echo $envelope['id']; ?>/send" class="btn btn-success send-envelope-btn">Send Envelope</a>
    <?php endif; ?>
</div>

<div class="card">
    <h3>Details</h3>
    <p><strong>Subject:</strong> <?php echo View::escape($envelope['subject']); ?></p>
    <p><strong>Message:</strong> <?php echo View::escape($envelope['message']); ?></p>
    <p><strong>Status:</strong> <span class="badge badge-<?php echo $envelope['status']; ?>"><?php echo ucfirst(str_replace('_', ' ', $envelope['status'])); ?></span></p>
    <p><strong>Created:</strong> <?php echo View::formatDate($envelope['created_at']); ?></p>
    <?php if ($envelope['completed_at']): ?>
        <p><strong>Completed:</strong> <?php echo View::formatDate($envelope['completed_at']); ?></p>
    <?php endif; ?>
</div>

<div class="card">
    <h3>Signers</h3>
    <table class="table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Signed At</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($signers)): ?>
                <?php foreach ($signers as $signer): ?>
                    <tr>
                        <td><?php echo View::escape($signer['signer_name']); ?></td>
                        <td><?php echo View::escape($signer['signer_email']); ?></td>
                        <td><?php echo View::escape($signer['role_name']); ?></td>
                        <td><span class="badge badge-<?php echo $signer['status']; ?>"><?php echo ucfirst($signer['status']); ?></span></td>
                        <td><?php echo $signer['signed_at'] ? View::formatDate($signer['signed_at']) : '-'; ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" class="text-center">No signers yet.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if (!empty($activities)): ?>
    <div class="card">
        <h3>Activity Log</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Action</th>
                    <th>Description</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($activities as $activity): ?>
                    <tr>
                        <td><?php echo View::escape(ucfirst($activity['action'])); ?></td>
                        <td><?php echo View::escape($activity['description']); ?></td>
                        <td><?php echo View::formatDate($activity['created_at']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
