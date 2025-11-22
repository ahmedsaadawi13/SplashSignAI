// FILE: /app/controllers/ApiController.php
<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../core/Auth.php';

class ApiController extends Controller {
    private $tenantId;

    public function __construct() {
        parent::__construct();

        if (!$this->authenticateApiRequest()) {
            $this->error('Unauthorized', 401);
        }
    }

    private function authenticateApiRequest() {
        $apiKey = $this->request->getHeader('X-API-KEY');

        if (!$apiKey) {
            return false;
        }

        require_once __DIR__ . '/../models/ApiKey.php';

        $apiKeyModel = new ApiKey();
        $keyData = $apiKeyModel->findByKey($apiKey);

        if (!$keyData || !$keyData['is_active']) {
            return false;
        }

        $this->tenantId = $keyData['tenant_id'];

        $this->incrementUsage('api_calls');

        return true;
    }

    public function createEnvelope() {
        try {
            $this->checkSubscriptionLimits('envelopes');

            require_once __DIR__ . '/../models/Envelope.php';
            require_once __DIR__ . '/../models/EnvelopeSigner.php';
            require_once __DIR__ . '/../models/DocumentTemplate.php';
            require_once __DIR__ . '/../models/EnvelopeDocument.php';

            $templateId = $this->request->getBody('template_id');
            $subject = $this->request->getBody('subject');
            $message = $this->request->getBody('message');
            $signers = $this->request->getBody('signers', []);
            $variables = $this->request->getBody('variables', []);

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
                require_once __DIR__ . '/../helpers/ValidationHelper.php';
                return $this->error(ValidationHelper::getFirstError());
            }

            $db = Database::getInstance();
            $db->beginTransaction();

            $envelopeModel = new Envelope();
            $envelopeId = $envelopeModel->createEnvelope([
                'tenant_id' => $this->tenantId,
                'template_id' => $templateId,
                'subject' => $subject,
                'message' => $message,
                'status' => 'sent',
                'created_by_user_id' => null
            ]);

            $envelope = $envelopeModel->find($envelopeId);

            $templateModel = new DocumentTemplate();
            $template = $templateModel->find($templateId);

            if ($template && $template['base_file_path']) {
                $documentModel = new EnvelopeDocument();
                $documentModel->createDocument([
                    'tenant_id' => $this->tenantId,
                    'envelope_id' => $envelopeId,
                    'file_path' => $template['base_file_path'],
                    'original_file_path' => $template['base_file_path']
                ]);
            }

            $signerModel = new EnvelopeSigner();
            $order = 1;

            foreach ($signers as $signer) {
                $signerModel->createSigner([
                    'tenant_id' => $this->tenantId,
                    'envelope_id' => $envelopeId,
                    'role_name' => $signer['role_name'] ?? 'Signer',
                    'signer_name' => $signer['name'],
                    'signer_email' => $signer['email'],
                    'signing_order' => $order++,
                    'auth_method' => 'email_link'
                ]);
            }

            $db->commit();

            $this->incrementUsage('envelopes');

            require_once __DIR__ . '/../helpers/WebhookHelper.php';
            WebhookHelper::triggerEnvelopeEvent($this->tenantId, $envelopeId, 'created');

            require_once __DIR__ . '/../helpers/LoggerHelper.php';
            LoggerHelper::api('POST', '/api/envelopes/create', 200);

            return $this->success([
                'envelope_id' => $envelopeId,
                'envelope_number' => $envelope['envelope_number'],
                'status' => $envelope['status']
            ], 'Envelope created successfully');

        } catch (Exception $e) {
            if (isset($db)) {
                $db->rollBack();
            }

            require_once __DIR__ . '/../helpers/LoggerHelper.php';
            LoggerHelper::api('POST', '/api/envelopes/create', 500);

            return $this->error($e->getMessage(), 500);
        }
    }

    public function getEnvelope() {
        $envelopeNumber = $this->request->getParam('envelope_number');

        require_once __DIR__ . '/../models/Envelope.php';
        require_once __DIR__ . '/../models/EnvelopeSigner.php';

        $envelopeModel = new Envelope();
        $envelope = $envelopeModel->findByEnvelopeNumber($envelopeNumber, $this->tenantId);

        if (!$envelope) {
            require_once __DIR__ . '/../helpers/LoggerHelper.php';
            LoggerHelper::api('GET', "/api/envelopes/{$envelopeNumber}", 404);

            return $this->error('Envelope not found', 404);
        }

        $signerModel = new EnvelopeSigner();
        $signers = $signerModel->getEnvelopeSigners($envelope['id']);

        require_once __DIR__ . '/../helpers/LoggerHelper.php';
        LoggerHelper::api('GET', "/api/envelopes/{$envelopeNumber}", 200);

        return $this->success([
            'envelope' => [
                'envelope_number' => $envelope['envelope_number'],
                'subject' => $envelope['subject'],
                'status' => $envelope['status'],
                'created_at' => $envelope['created_at'],
                'completed_at' => $envelope['completed_at'],
                'signers' => array_map(function($s) {
                    return [
                        'name' => $s['signer_name'],
                        'email' => $s['signer_email'],
                        'role' => $s['role_name'],
                        'status' => $s['status'],
                        'signed_at' => $s['signed_at']
                    ];
                }, $signers)
            ]
        ]);
    }

    public function listEnvelopes() {
        $status = $this->request->getQuery('status');
        $from = $this->request->getQuery('from');
        $to = $this->request->getQuery('to');
        $page = $this->request->getQuery('page', 1);

        require_once __DIR__ . '/../models/Envelope.php';

        $envelopeModel = new Envelope();
        $envelopes = $envelopeModel->getTenantEnvelopes($this->tenantId, $status, $page, 20);

        require_once __DIR__ . '/../helpers/LoggerHelper.php';
        LoggerHelper::api('GET', '/api/envelopes', 200);

        return $this->success([
            'envelopes' => array_map(function($e) {
                return [
                    'envelope_number' => $e['envelope_number'],
                    'subject' => $e['subject'],
                    'status' => $e['status'],
                    'created_at' => $e['created_at'],
                    'completed_at' => $e['completed_at']
                ];
            }, $envelopes['data']),
            'pagination' => [
                'current_page' => $envelopes['current_page'],
                'last_page' => $envelopes['last_page'],
                'per_page' => $envelopes['per_page'],
                'total' => $envelopes['total']
            ]
        ]);
    }

    public function uploadForExtraction() {
        try {
            $this->checkSubscriptionLimits('ai_pages', 1);

            $file = $this->request->getFile('file');

            if (!$file) {
                return $this->error('No file provided');
            }

            require_once __DIR__ . '/../helpers/FileUploadHelper.php';

            $upload = FileUploadHelper::upload($file, __DIR__ . '/../../storage/uploads/temp', ['pdf']);

            require_once __DIR__ . '/../helpers/AIHelper.php';

            $extractedData = AIHelper::extractDataFromPdf($this->tenantId, $upload['path']);

            require_once __DIR__ . '/../helpers/LoggerHelper.php';
            LoggerHelper::api('POST', '/api/documents/extract', 200);

            return $this->success([
                'extracted_data' => $extractedData
            ], 'Document processed successfully');

        } catch (Exception $e) {
            require_once __DIR__ . '/../helpers/LoggerHelper.php';
            LoggerHelper::api('POST', '/api/documents/extract', 500);

            return $this->error($e->getMessage(), 500);
        }
    }
}
