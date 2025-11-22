// FILE: /app/models/WebhookEvent.php
<?php

require_once __DIR__ . '/../core/Model.php';

class WebhookEvent extends Model {
    protected $table = 'webhook_events';

    public function getPendingEvents($limit = 10) {
        $sql = "SELECT * FROM {$this->table}
                WHERE status IN ('pending', 'retrying')
                AND attempts_count < 5
                ORDER BY created_at ASC
                LIMIT :limit";

        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function getEventsByWebhook($webhookId, $page = 1, $perPage = 20) {
        return $this->paginate($page, $perPage,
            'webhook_id = :webhook_id ORDER BY created_at DESC',
            ['webhook_id' => $webhookId]
        );
    }

    public function getRecentEvents($tenantId, $limit = 50) {
        $sql = "SELECT we.*, w.name as webhook_name
                FROM {$this->table} we
                JOIN webhooks w ON we.webhook_id = w.id
                WHERE we.tenant_id = :tenant_id
                ORDER BY we.created_at DESC
                LIMIT :limit";

        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindValue(':tenant_id', $tenantId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
