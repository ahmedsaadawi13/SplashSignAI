// FILE: /app/models/TenantSubscription.php
<?php

require_once __DIR__ . '/../core/Model.php';

class TenantSubscription extends Model {
    protected $table = 'tenant_subscriptions';

    public function createSubscription($data) {
        if (!isset($data['status'])) {
            $data['status'] = 'active';
        }

        return $this->create($data);
    }

    public function getActiveSubscription($tenantId) {
        return $this->first(
            'tenant_id = :tenant_id AND status = \'active\'',
            ['tenant_id' => $tenantId]
        );
    }

    public function getTenantSubscriptionHistory($tenantId) {
        return $this->where(
            'tenant_id = :tenant_id ORDER BY created_at DESC',
            ['tenant_id' => $tenantId]
        );
    }

    public function getPlanDetails($planId) {
        require_once __DIR__ . '/Plan.php';

        $planModel = new Plan();
        return $planModel->find($planId);
    }

    public function cancelSubscription($id) {
        return $this->update($id, [
            'status' => 'canceled',
            'end_date' => date('Y-m-d H:i:s')
        ]);
    }

    public function markPastDue($id) {
        return $this->update($id, ['status' => 'past_due']);
    }

    public function reactivateSubscription($id) {
        return $this->update($id, ['status' => 'active']);
    }

    public function isSubscriptionActive($tenantId) {
        $subscription = $this->getActiveSubscription($tenantId);
        return $subscription !== null;
    }

    public function checkLimits($tenantId) {
        $subscription = $this->getActiveSubscription($tenantId);

        if (!$subscription) {
            return [
                'active' => false,
                'limits' => []
            ];
        }

        $plan = $this->getPlanDetails($subscription['plan_id']);

        return [
            'active' => true,
            'limits' => [
                'max_users' => $plan['max_users'],
                'max_templates' => $plan['max_templates'],
                'max_envelopes_per_month' => $plan['max_envelopes_per_month'],
                'max_storage_bytes' => $plan['max_storage_bytes'],
                'max_api_calls_per_month' => $plan['max_api_calls_per_month'],
                'max_ai_pages_per_month' => $plan['max_ai_pages_per_month']
            ],
            'features' => json_decode($plan['features_json'], true)
        ];
    }
}
