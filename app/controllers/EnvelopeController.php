// FILE: /app/controllers/EnvelopeController.php
<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../core/Auth.php';

class EnvelopeController extends Controller {
    public function index() {
        Auth::requirePermission('view_all_envelopes');

        require_once __DIR__ . '/../models/Envelope.php';

        $tenantId = Auth::tenantId();
        $page = $this->request->getQuery('page', 1);
        $status = $this->request->getQuery('status');

        $envelopeModel = new Envelope();
        $envelopes = $envelopeModel->getTenantEnvelopes($tenantId, $status, $page, 20);

        return $this->view('envelopes/index', [
            'envelopes' => $envelopes['data'],
            'pagination' => $envelopes,
            'currentStatus' => $status
        ]);
    }

    public function create() {
        Auth::requirePermission('create_envelopes');

        require_once __DIR__ . '/../models/DocumentTemplate.php';

        $tenantId = Auth::tenantId();
        $templateModel = new DocumentTemplate();
        $templates = $templateModel->getTenantTemplates($tenantId, 1, 100);

        return $this->view('envelopes/create', [
            'templates' => $templates['data']
        ]);
    }

    public function store() {
        Auth::requirePermission('create_envelopes');

        try {
            $this->checkSubscriptionLimits('envelopes');

            require_once __DIR__ . '/../models/Envelope.php';
            require_once __DIR__ . '/../models/EnvelopeSigner.php';
            require_once __DIR__ . '/../models/DocumentTemplate.php';
            require_once __DIR__ . '/../models/EnvelopeDocument.php';

            $tenantId = Auth::tenantId();
            $templateId = $this->request->getBody('template_id');
            $subject = $this->request->getBody('subject');
            $message = $this->request->getBody('message');
            $signers = $this->request->getBody('signers', []);

            $validation = $this->validate([
                'template_id' => $templateId,
                'subject' => $subject,
                'message' => $message
            ], [
                'template_id' => 'required|numeric',
                'subject' => 'required|min:3',
                'message' => 'required'
            ]);

            if (!$validation) {
                throw new Exception('Validation failed');
            }

            $db = Database::getInstance();
            $db->beginTransaction();

            $envelopeModel = new Envelope();
            $envelopeId = $envelopeModel->createEnvelope([
                'tenant_id' => $tenantId,
                'template_id' => $templateId,
                'subject' => $subject,
                'message' => $message,
                'status' => 'draft'
            ]);

            $envelope = $envelopeModel->find($envelopeId);

            $templateModel = new DocumentTemplate();
            $template = $templateModel->find($templateId);

            if ($template && $template['base_file_path']) {
                $documentModel = new EnvelopeDocument();
                $documentModel->createDocument([
                    'tenant_id' => $tenantId,
                    'envelope_id' => $envelopeId,
                    'file_path' => $template['base_file_path'],
                    'original_file_path' => $template['base_file_path']
                ]);
            }

            $signerModel = new EnvelopeSigner();
            $order = 1;

            if (is_string($signers)) {
                $signers = json_decode($signers, true) ?: [];
            }

            foreach ($signers as $signer) {
                $signerModel->createSigner([
                    'tenant_id' => $tenantId,
                    'envelope_id' => $envelopeId,
                    'role_name' => $signer['role_name'] ?? 'Signer',
                    'signer_name' => $signer['name'],
                    'signer_email' => $signer['email'],
                    'signing_order' => $order++,
                    'auth_method' => 'email_link'
                ]);
            }

            $this->logActivity('envelope', $envelopeId, 'created', "Created envelope: {$envelope['envelope_number']}");

            $db->commit();

            $this->incrementUsage('envelopes');

            if ($this->request->isAjax()) {
                return $this->success([
                    'envelope_id' => $envelopeId,
                    'envelope_number' => $envelope['envelope_number']
                ], 'Envelope created successfully');
            }

            return $this->redirect("/envelopes/{$envelopeId}");

        } catch (Exception $e) {
            if (isset($db)) {
                $db->rollBack();
            }

            if ($this->request->isAjax()) {
                return $this->error($e->getMessage());
            }

            return $this->view('envelopes/create', [
                'error' => $e->getMessage()
            ]);
        }
    }

    public function show() {
        Auth::requireAuth();

        $envelopeId = $this->request->getParam('id');

        require_once __DIR__ . '/../models/Envelope.php';
        require_once __DIR__ . '/../models/EnvelopeSigner.php';
        require_once __DIR__ . '/../models/EnvelopeDocument.php';
        require_once __DIR__ . '/../models/ActivityLog.php';

        $envelopeModel = new Envelope();
        $envelope = $envelopeModel->find($envelopeId);

        if (!$envelope || $envelope['tenant_id'] != Auth::tenantId()) {
            return $this->error('Envelope not found', 404);
        }

        $signerModel = new EnvelopeSigner();
        $signers = $signerModel->getEnvelopeSigners($envelopeId);

        $documentModel = new EnvelopeDocument();
        $documents = $documentModel->getEnvelopeDocuments($envelopeId);

        $activityModel = new ActivityLog();
        $activities = $activityModel->getEntityLogs('envelope', $envelopeId);

        return $this->view('envelopes/view', [
            'envelope' => $envelope,
            'signers' => $signers,
            'documents' => $documents,
            'activities' => $activities
        ]);
    }

    public function send() {
        Auth::requirePermission('create_envelopes');

        $envelopeId = $this->request->getParam('id');

        require_once __DIR__ . '/../models/Envelope.php';
        require_once __DIR__ . '/../models/EnvelopeSigner.php';
        require_once __DIR__ . '/../helpers/WebhookHelper.php';

        $envelopeModel = new Envelope();
        $envelope = $envelopeModel->find($envelopeId);

        if (!$envelope || $envelope['tenant_id'] != Auth::tenantId()) {
            return $this->error('Envelope not found', 404);
        }

        if ($envelope['status'] !== 'draft') {
            return $this->error('Envelope already sent');
        }

        $envelopeModel->updateStatus($envelopeId, 'sent');

        $signerModel = new EnvelopeSigner();
        $signers = $signerModel->getEnvelopeSigners($envelopeId);

        foreach ($signers as $signer) {
            $signingUrl = View::url("sign/{$envelopeId}/{$signer['signing_url_token']}");

            require_once __DIR__ . '/../helpers/LoggerHelper.php';
            LoggerHelper::info('Email', "Signing URL for {$signer['signer_email']}: $signingUrl");
        }

        WebhookHelper::triggerEnvelopeEvent(Auth::tenantId(), $envelopeId, 'sent');

        $this->logActivity('envelope', $envelopeId, 'sent', 'Envelope sent to signers');

        if ($this->request->isAjax()) {
            return $this->success([], 'Envelope sent successfully');
        }

        return $this->redirect("/envelopes/{$envelopeId}");
    }
}
