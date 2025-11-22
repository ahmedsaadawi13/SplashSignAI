// FILE: /app/controllers/TemplateController.php
<?php

require_once __DIR__ . '/../core/Controller.php';

class TemplateController extends Controller {
    public function index() {
        Auth::requirePermission('manage_templates');

        require_once __DIR__ . '/../models/DocumentTemplate.php';

        $tenantId = Auth::tenantId();
        $page = $this->request->getQuery('page', 1);

        $templateModel = new DocumentTemplate();
        $templates = $templateModel->getTenantTemplates($tenantId, $page, 20);

        return $this->view('templates/index', [
            'templates' => $templates['data'],
            'pagination' => $templates
        ]);
    }

    public function create() {
        Auth::requirePermission('manage_templates');
        return $this->view('templates/create');
    }

    public function store() {
        Auth::requirePermission('manage_templates');

        $name = $this->request->getBody('name');
        $description = $this->request->getBody('description');
        $category = $this->request->getBody('category');
        $file = $this->request->getFile('template_file');

        try {
            require_once __DIR__ . '/../helpers/FileUploadHelper.php';
            require_once __DIR__ . '/../models/DocumentTemplate.php';

            $upload = FileUploadHelper::upload($file, __DIR__ . '/../../storage/uploads/templates', ['pdf']);

            $templateModel = new DocumentTemplate();
            $templateId = $templateModel->createTemplate([
                'tenant_id' => Auth::tenantId(),
                'name' => $name,
                'description' => $description,
                'category' => $category,
                'base_file_path' => $upload['path']
            ]);

            $this->logActivity('template', $templateId, 'created', "Created template: $name");

            return $this->redirect('/templates');

        } catch (Exception $e) {
            return $this->view('templates/create', [
                'error' => $e->getMessage(),
                'name' => $name,
                'description' => $description
            ]);
        }
    }
}
