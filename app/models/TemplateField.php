// FILE: /app/models/TemplateField.php
<?php

require_once __DIR__ . '/../core/Model.php';

class TemplateField extends Model {
    protected $table = 'template_fields';

    public function getTemplateFields($templateId) {
        return $this->where('template_id = :template_id ORDER BY page_number, position_y, position_x', [
            'template_id' => $templateId
        ]);
    }

    public function getFieldsByRole($templateId, $role) {
        return $this->where(
            'template_id = :template_id AND assigned_role = :role',
            ['template_id' => $templateId, 'role' => $role]
        );
    }

    public function createField($data) {
        if (!isset($data['required'])) {
            $data['required'] = 0;
        }

        return $this->create($data);
    }

    public function bulkCreateFields($fields) {
        $ids = [];
        foreach ($fields as $field) {
            $ids[] = $this->createField($field);
        }
        return $ids;
    }

    public function deleteTemplateFields($templateId) {
        $sql = "DELETE FROM {$this->table} WHERE template_id = :template_id";
        return $this->db->query($sql, ['template_id' => $templateId])->rowCount();
    }
}
