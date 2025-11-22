// FILE: /app/models/Webhook.php
<?php

require_once __DIR__ . '/../core/Model.php';

class Webhook extends Model {
    protected $table = 'webhooks';

    public function createWebhook($data) {
        if (!isset($data['is_active'])) {
            $data['is_active'] = 1;
        }

        if (!isset($data['secret_token'])) {
            $data['secret_token'] = bin2hex(random_bytes(32));
        }

        return $this->create($data);
    }

    public function getTenantWebhooks($tenantId) {
        return $this->where('tenant_id = :tenant_id', ['tenant_id' => $tenantId]);
    }

    public function getActiveWebhooksForEvent($tenantId, $eventType) {
        $sql = "SELECT * FROM {$this->table}
                WHERE tenant_id = :tenant_id
                AND is_active = 1
                AND JSON_CONTAINS(events_json, :event_type, '$')";

        return $this->db->fetchAll($sql, [
            'tenant_id' => $tenantId,
            'event_type' => json_encode($eventType)
        ]);
    }

    public function deactivate($id) {
        return $this->update($id, ['is_active' => 0]);
    }

    public function activate($id) {
        return $this->update($id, ['is_active' => 1]);
    }

    public function regenerateSecret($id) {
        return $this->update($id, [
            'secret_token' => bin2hex(random_bytes(32))
        ]);
    }
}
