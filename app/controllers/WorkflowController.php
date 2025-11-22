// FILE: /app/controllers/WorkflowController.php
<?php

require_once __DIR__ . '/../core/Controller.php';

class WorkflowController extends Controller {
    public function index() {
        Auth::requirePermission('manage_workflows');

        require_once __DIR__ . '/../models/Workflow.php';

        $tenantId = Auth::tenantId();
        $workflowModel = new Workflow();
        $workflows = $workflowModel->getTenantWorkflows($tenantId);

        return $this->view('workflows/index', ['workflows' => $workflows]);
    }
}
