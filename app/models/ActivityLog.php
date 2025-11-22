// FILE: /app/models/ActivityLog.php
<?php

require_once __DIR__ . '/../core/Model.php';

class ActivityLog extends Model {
    protected $table = 'activity_logs';

    public function log($entityType, $entityId, $action, $description = '') {
        return $this->create([
            'tenant_id' => Auth::tenantId(),
            'user_id' => Auth::id(),
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'description' => $description,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    }

    public function getEntityLogs($entityType, $entityId, $limit = 50) {
        $sql = "SELECT al.*, u.name as user_name
                FROM {$this->table} al
                LEFT JOIN users u ON al.user_id = u.id
                WHERE al.entity_type = :entity_type
                AND al.entity_id = :entity_id
                ORDER BY al.created_at DESC
                LIMIT :limit";

        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindValue(':entity_type', $entityType, PDO::PARAM_STR);
        $stmt->bindValue(':entity_id', $entityId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function getTenantLogs($tenantId, $page = 1, $perPage = 50) {
        $sql = "SELECT al.*, u.name as user_name
                FROM {$this->table} al
                LEFT JOIN users u ON al.user_id = u.id
                WHERE al.tenant_id = :tenant_id
                ORDER BY al.created_at DESC";

        return $this->paginate($page, $perPage, 'tenant_id = :tenant_id', ['tenant_id' => $tenantId]);
    }

    public function getUserLogs($userId, $limit = 50) {
        return $this->where(
            'user_id = :user_id ORDER BY created_at DESC LIMIT ' . $limit,
            ['user_id' => $userId]
        );
    }
}
