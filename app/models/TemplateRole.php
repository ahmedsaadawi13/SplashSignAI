// FILE: /app/models/TemplateRole.php
<?php

require_once __DIR__ . '/../core/Model.php';

class TemplateRole extends Model {
    protected $table = 'template_roles';

    public function getTemplateRoles($templateId) {
        return $this->where(
            'template_id = :template_id ORDER BY signing_order',
            ['template_id' => $templateId]
        );
    }

    public function createRole($data) {
        if (!isset($data['is_internal'])) {
            $data['is_internal'] = 0;
        }

        return $this->create($data);
    }

    public function deleteTemplateRoles($templateId) {
        $sql = "DELETE FROM {$this->table} WHERE template_id = :template_id";
        return $this->db->query($sql, ['template_id' => $templateId])->rowCount();
    }
}
