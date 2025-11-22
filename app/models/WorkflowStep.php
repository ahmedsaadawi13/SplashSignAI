// FILE: /app/models/WorkflowStep.php
<?php

require_once __DIR__ . '/../core/Model.php';

class WorkflowStep extends Model {
    protected $table = 'workflow_steps';

    public function getWorkflowSteps($workflowId) {
        return $this->where(
            'workflow_id = :workflow_id ORDER BY step_order',
            ['workflow_id' => $workflowId]
        );
    }

    public function createStep($data) {
        return $this->create($data);
    }

    public function deleteWorkflowSteps($workflowId) {
        $sql = "DELETE FROM {$this->table} WHERE workflow_id = :workflow_id";
        return $this->db->query($sql, ['workflow_id' => $workflowId])->rowCount();
    }
}
