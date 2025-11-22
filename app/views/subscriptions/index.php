// FILE: /app/views/subscriptions/index.php
<h2>Subscription & Usage</h2>

<div class="card">
    <h3>Current Plan</h3>
    <?php if ($subscription): ?>
        <p><strong>Status:</strong> <span class="badge badge-<?php echo $subscription['status']; ?>"><?php echo ucfirst($subscription['status']); ?></span></p>
        <p><strong>Renewal Date:</strong> <?php echo View::formatDate($subscription['renewal_date'], 'Y-m-d'); ?></p>
    <?php else: ?>
        <p>No active subscription.</p>
    <?php endif; ?>
</div>

<?php if ($usage && isset($limits['limits'])): ?>
    <div class="card">
        <h3>Usage This Month</h3>
        <p><strong>Envelopes:</strong> <?php echo $usage['envelopes_sent_this_month']; ?> / <?php echo $limits['limits']['max_envelopes_per_month'] == -1 ? 'Unlimited' : $limits['limits']['max_envelopes_per_month']; ?></p>
        <p><strong>API Calls:</strong> <?php echo $usage['api_calls_this_month']; ?> / <?php echo $limits['limits']['max_api_calls_per_month'] == -1 ? 'Unlimited' : $limits['limits']['max_api_calls_per_month']; ?></p>
        <p><strong>AI Pages Processed:</strong> <?php echo $usage['ai_pages_processed_this_month']; ?> / <?php echo $limits['limits']['max_ai_pages_per_month'] == -1 ? 'Unlimited' : $limits['limits']['max_ai_pages_per_month']; ?></p>
    </div>
<?php endif; ?>

<?php if (!empty($plans)): ?>
    <div class="card">
        <h3>Available Plans</h3>
        <div class="stats-grid">
            <?php foreach ($plans as $plan): ?>
                <div class="card">
                    <h4><?php echo View::escape($plan['name']); ?></h4>
                    <p class="stat-value">$<?php echo number_format($plan['price'], 2); ?>/<?php echo $plan['billing_cycle']; ?></p>
                    <p><?php echo View::escape($plan['description']); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>
