// FILE: /app/views/dashboard/index.php
<h2>Dashboard</h2>

<?php if (isset($stats) && !empty($stats)): ?>
    <div class="stats-grid">
        <div class="stat-card">
            <h4>Total Envelopes</h4>
            <div class="stat-value"><?php echo $stats['total'] ?? 0; ?></div>
        </div>
        <div class="stat-card">
            <h4>Completed</h4>
            <div class="stat-value"><?php echo $stats['completed'] ?? 0; ?></div>
        </div>
        <div class="stat-card">
            <h4>In Progress</h4>
            <div class="stat-value"><?php echo $stats['in_progress'] ?? 0; ?></div>
        </div>
        <div class="stat-card">
            <h4>Drafts</h4>
            <div class="stat-value"><?php echo $stats['draft'] ?? 0; ?></div>
        </div>
    </div>
<?php endif; ?>

<?php if (isset($usage) && isset($subscription)): ?>
    <div class="card">
        <h3>Subscription & Usage</h3>
        <p><strong>Current Plan:</strong> <?php echo $subscription['active'] ? 'Active' : 'Inactive'; ?></p>
        <?php if (isset($subscription['limits'])): ?>
            <p><strong>Envelopes This Month:</strong> <?php echo $usage['envelopes_sent_this_month']; ?> / <?php echo $subscription['limits']['max_envelopes_per_month'] == -1 ? 'Unlimited' : $subscription['limits']['max_envelopes_per_month']; ?></p>
            <p><strong>API Calls This Month:</strong> <?php echo $usage['api_calls_this_month']; ?> / <?php echo $subscription['limits']['max_api_calls_per_month'] == -1 ? 'Unlimited' : $subscription['limits']['max_api_calls_per_month']; ?></p>
            <p><strong>AI Pages Processed:</strong> <?php echo $usage['ai_pages_processed_this_month']; ?> / <?php echo $subscription['limits']['max_ai_pages_per_month'] == -1 ? 'Unlimited' : $subscription['limits']['max_ai_pages_per_month']; ?></p>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="flex justify-between items-center mb-20">
        <h3>Recent Envelopes</h3>
        <?php if (Auth::can('create_envelopes')): ?>
            <a href="/envelopes/create" class="btn btn-primary">Create New Envelope</a>
        <?php endif; ?>
    </div>

    <?php if (!empty($recentEnvelopes)): ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Envelope #</th>
                    <th>Subject</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentEnvelopes as $envelope): ?>
                    <tr>
                        <td><?php echo View::escape($envelope['envelope_number']); ?></td>
                        <td><?php echo View::escape($envelope['subject']); ?></td>
                        <td><span class="badge badge-<?php echo $envelope['status']; ?>"><?php echo ucfirst($envelope['status']); ?></span></td>
                        <td><?php echo View::formatDate($envelope['created_at'], 'Y-m-d H:i'); ?></td>
                        <td><a href="/envelopes/<?php echo $envelope['id']; ?>" class="btn btn-primary">View</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No envelopes yet. Create your first envelope to get started!</p>
    <?php endif; ?>
</div>

<?php if (!empty($templates)): ?>
    <div class="card">
        <h3>Templates</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Version</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($templates as $template): ?>
                    <tr>
                        <td><?php echo View::escape($template['name']); ?></td>
                        <td><?php echo View::escape($template['category']); ?></td>
                        <td>v<?php echo $template['version_number']; ?></td>
                        <td><a href="/templates/<?php echo $template['id']; ?>" class="btn btn-primary">View</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
