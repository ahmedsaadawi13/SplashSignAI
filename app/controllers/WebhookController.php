// FILE: /app/controllers/WebhookController.php
<?php

require_once __DIR__ . '/../core/Controller.php';

class WebhookController extends Controller {
    public function index() {
        Auth::requirePermission('manage_webhooks');

        require_once __DIR__ . '/../models/Webhook.php';

        $tenantId = Auth::tenantId();
        $webhookModel = new Webhook();
        $webhooks = $webhookModel->getTenantWebhooks($tenantId);

        return $this->view('webhooks/index', ['webhooks' => $webhooks]);
    }

    public function store() {
        Auth::requirePermission('manage_webhooks');

        $name = $this->request->getBody('name');
        $targetUrl = $this->request->getBody('target_url');
        $events = $this->request->getBody('events', []);

        try {
            require_once __DIR__ . '/../models/Webhook.php';

            $webhookModel = new Webhook();
            $webhookId = $webhookModel->createWebhook([
                'tenant_id' => Auth::tenantId(),
                'name' => $name,
                'target_url' => $targetUrl,
                'events_json' => json_encode($events)
            ]);

            $this->logActivity('webhook', $webhookId, 'created', "Created webhook: $name");

            return $this->redirect('/webhooks');

        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }
}
