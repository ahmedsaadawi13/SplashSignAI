// FILE: /app/models/Workflow.php
<?php

require_once __DIR__ . '/../core/Model.php';

class Workflow extends Model {
    protected $table = 'workflows';

    public function createWorkflow($data) {
        if (!isset($data['is_active'])) {
            $data['is_active'] = 1;
        }

        $data['created_by_user_id'] = Auth::id();

        return $this->create($data);
    }

    public function getTenantWorkflows($tenantId, $activeOnly = true) {
        $where = 'tenant_id = :tenant_id';
        $params = ['tenant_id' => $tenantId];

        if ($activeOnly) {
            $where .= ' AND is_active = 1';
        }

        return $this->where($where, $params);
    }

    public function deactivate($id) {
        return $this->update($id, ['is_active' => 0]);
    }

    public function activate($id) {
        return $this->update($id, ['is_active' => 1]);
    }
}
