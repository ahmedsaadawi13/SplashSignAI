// FILE: /app/controllers/DashboardController.php
<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../core/Auth.php';

class DashboardController extends Controller {
    public function index() {
        Auth::requireAuth();

        require_once __DIR__ . '/../models/Envelope.php';
        require_once __DIR__ . '/../models/DocumentTemplate.php';
        require_once __DIR__ . '/../models/User.php';
        require_once __DIR__ . '/../models/TenantUsage.php';
        require_once __DIR__ . '/../models/TenantSubscription.php';

        $tenantId = Auth::tenantId();
        $userId = Auth::id();

        $envelopeModel = new Envelope();
        $templateModel = new DocumentTemplate();

        if (Auth::can('view_all_envelopes')) {
            $recentEnvelopes = $envelopeModel->getTenantEnvelopes($tenantId, null, 1, 10);
            $envelopeStats = $envelopeModel->getEnvelopeStats($tenantId);
        } else {
            $recentEnvelopes = $envelopeModel->getUserEnvelopes($userId, null, 1, 10);
            $envelopeStats = [];
        }

        $templates = $templateModel->getTenantTemplates($tenantId, 1, 5);

        $usage = null;
        $subscription = null;
        if (Auth::can('manage_subscription')) {
            $usageModel = new TenantUsage();
            $subscriptionModel = new TenantSubscription();

            $usage = $usageModel->getUsage($tenantId);
            $subscription = $subscriptionModel->checkLimits($tenantId);
        }

        return $this->view('dashboard/index', [
            'recentEnvelopes' => $recentEnvelopes['data'] ?? [],
            'stats' => $envelopeStats,
            'templates' => $templates['data'] ?? [],
            'usage' => $usage,
            'subscription' => $subscription
        ]);
    }
}
