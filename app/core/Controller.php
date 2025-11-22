// FILE: /app/core/Controller.php
<?php

class Controller {
    protected $request;
    protected $response;

    public function __construct() {
        $this->request = new Request();
        $this->response = new Response();
    }

    protected function view($view, $data = []) {
        $viewInstance = new View();
        return $viewInstance->render($view, $data);
    }

    protected function json($data, $statusCode = 200) {
        return $this->response->json($data, $statusCode);
    }

    protected function redirect($url) {
        return $this->response->redirect($url);
    }

    protected function error($message, $statusCode = 400) {
        return Response::error($message, $statusCode);
    }

    protected function success($data = [], $message = 'Success') {
        return Response::success($data, $message);
    }

    protected function validate($data, $rules) {
        require_once __DIR__ . '/../helpers/ValidationHelper.php';
        return ValidationHelper::validate($data, $rules);
    }

    protected function logActivity($entityType, $entityId, $action, $description = '') {
        require_once __DIR__ . '/../models/ActivityLog.php';

        $log = new ActivityLog();
        $log->create([
            'tenant_id' => Auth::tenantId(),
            'user_id' => Auth::id(),
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'description' => $description,
            'ip_address' => $this->request->ip(),
            'user_agent' => $this->request->userAgent()
        ]);
    }

    protected function checkSubscriptionLimits($limitType, $incrementBy = 1) {
        if (Auth::isPlatformAdmin()) {
            return true;
        }

        require_once __DIR__ . '/../models/TenantUsage.php';
        require_once __DIR__ . '/../models/TenantSubscription.php';

        $tenantId = Auth::tenantId();
        $usageModel = new TenantUsage();
        $subscriptionModel = new TenantSubscription();

        $subscription = $subscriptionModel->getActiveSubscription($tenantId);
        if (!$subscription) {
            throw new Exception('No active subscription found');
        }

        $plan = $subscriptionModel->getPlanDetails($subscription['plan_id']);
        $usage = $usageModel->getUsage($tenantId);

        switch ($limitType) {
            case 'envelopes':
                if ($usage['envelopes_sent_this_month'] + $incrementBy > $plan['max_envelopes_per_month']) {
                    throw new Exception('Monthly envelope limit reached. Please upgrade your plan.');
                }
                break;
            case 'api_calls':
                if ($usage['api_calls_this_month'] + $incrementBy > $plan['max_api_calls_per_month']) {
                    throw new Exception('Monthly API call limit reached. Please upgrade your plan.');
                }
                break;
            case 'ai_pages':
                if ($usage['ai_pages_processed_this_month'] + $incrementBy > $plan['max_ai_pages_per_month']) {
                    throw new Exception('Monthly AI page processing limit reached. Please upgrade your plan.');
                }
                break;
            case 'storage':
                if ($usage['storage_bytes_used'] + $incrementBy > $plan['max_storage_bytes']) {
                    throw new Exception('Storage limit reached. Please upgrade your plan.');
                }
                break;
        }

        return true;
    }

    protected function incrementUsage($usageType, $amount = 1) {
        if (Auth::isPlatformAdmin()) {
            return;
        }

        require_once __DIR__ . '/../models/TenantUsage.php';

        $tenantId = Auth::tenantId();
        $usageModel = new TenantUsage();
        $usageModel->increment($tenantId, $usageType, $amount);
    }
}
