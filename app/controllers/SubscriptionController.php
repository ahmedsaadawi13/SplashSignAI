// FILE: /app/controllers/SubscriptionController.php
<?php

require_once __DIR__ . '/../core/Controller.php';

class SubscriptionController extends Controller {
    public function index() {
        Auth::requireRole(['tenant_admin']);

        require_once __DIR__ . '/../models/TenantSubscription.php';
        require_once __DIR__ . '/../models/TenantUsage.php';
        require_once __DIR__ . '/../models/Plan.php';

        $tenantId = Auth::tenantId();

        $subscriptionModel = new TenantSubscription();
        $subscription = $subscriptionModel->getActiveSubscription($tenantId);

        $usageModel = new TenantUsage();
        $usage = $usageModel->getUsage($tenantId);

        $planModel = new Plan();
        $plans = $planModel->getActivePlans();

        $limits = [];
        if ($subscription) {
            $limits = $subscriptionModel->checkLimits($tenantId);
        }

        return $this->view('subscriptions/index', [
            'subscription' => $subscription,
            'usage' => $usage,
            'plans' => $plans,
            'limits' => $limits
        ]);
    }
}
