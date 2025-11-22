// FILE: /app/models/DocumentTemplate.php
<?php

require_once __DIR__ . '/../core/Model.php';

class DocumentTemplate extends Model {
    protected $table = 'document_templates';

    public function getTenantTemplates($tenantId, $page = 1, $perPage = 20) {
        return $this->paginate($page, $perPage,
            'tenant_id = :tenant_id AND is_active = 1',
            ['tenant_id' => $tenantId]
        );
    }

    public function getTemplatesByCategory($tenantId, $category) {
        return $this->where(
            'tenant_id = :tenant_id AND category = :category AND is_active = 1',
            ['tenant_id' => $tenantId, 'category' => $category]
        );
    }

    public function createTemplate($data) {
        if (!isset($data['version_number'])) {
            $data['version_number'] = 1;
        }

        if (!isset($data['is_active'])) {
            $data['is_active'] = 1;
        }

        $data['created_by_user_id'] = Auth::id();

        return $this->create($data);
    }

    public function deactivateTemplate($id) {
        return $this->update($id, ['is_active' => 0]);
    }

    public function activateTemplate($id) {
        return $this->update($id, ['is_active' => 1]);
    }

    public function incrementVersion($id) {
        $template = $this->find($id);
        if ($template) {
            return $this->update($id, [
                'version_number' => $template['version_number'] + 1
            ]);
        }
        return false;
    }
}
