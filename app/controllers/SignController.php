// FILE: /app/controllers/SignController.php
<?php

require_once __DIR__ . '/../core/Controller.php';

class SignController extends Controller {
    public function index() {
        $envelopeId = $this->request->getParam('envelope_id');
        $token = $this->request->getParam('token');

        require_once __DIR__ . '/../models/EnvelopeSigner.php';
        require_once __DIR__ . '/../models/Envelope.php';
        require_once __DIR__ . '/../models/EnvelopeDocument.php';
        require_once __DIR__ . '/../models/TemplateField.php';

        $signerModel = new EnvelopeSigner();
        $signer = $signerModel->findByToken($token);

        if (!$signer || $signer['envelope_id'] != $envelopeId) {
            http_response_code(404);
            die('Invalid signing link');
        }

        $envelopeModel = new Envelope();
        $envelope = $envelopeModel->find($envelopeId);

        if (!$envelope) {
            http_response_code(404);
            die('Envelope not found');
        }

        if ($signer['status'] === 'pending') {
            $signerModel->markAsViewed($signer['id']);

            require_once __DIR__ . '/../helpers/WebhookHelper.php';
            WebhookHelper::triggerSignerEvent($envelope['tenant_id'], $envelopeId, $signer['id'], 'viewed');
        }

        $documentModel = new EnvelopeDocument();
        $document = $documentModel->getLatestDocument($envelopeId);

        $fields = [];
        if ($envelope['template_id']) {
            $fieldModel = new TemplateField();
            $allFields = $fieldModel->getTemplateFields($envelope['template_id']);

            foreach ($allFields as $field) {
                if ($field['assigned_role'] === $signer['role_name']) {
                    $fields[] = $field;
                }
            }
        }

        $viewInstance = new View();
        $viewInstance->setLayout('layouts/sign');
        return $viewInstance->render('sign/index', [
            'envelope' => $envelope,
            'signer' => $signer,
            'document' => $document,
            'fields' => $fields
        ]);
    }

    public function submit() {
        $envelopeId = $this->request->getParam('envelope_id');
        $token = $this->request->getParam('token');

        require_once __DIR__ . '/../models/EnvelopeSigner.php';
        require_once __DIR__ . '/../models/Envelope.php';
        require_once __DIR__ . '/../models/EnvelopeFieldValue.php';

        $signerModel = new EnvelopeSigner();
        $signer = $signerModel->findByToken($token);

        if (!$signer || $signer['envelope_id'] != $envelopeId) {
            return $this->error('Invalid signing link', 404);
        }

        if ($signer['status'] === 'signed') {
            return $this->error('Document already signed');
        }

        $envelopeModel = new Envelope();
        $envelope = $envelopeModel->find($envelopeId);

        if (!$envelope) {
            return $this->error('Envelope not found', 404);
        }

        $fieldValues = $this->request->getBody('fields', []);
        $signature = $this->request->getBody('signature');

        try {
            $db = Database::getInstance();
            $db->beginTransaction();

            $fieldValueModel = new EnvelopeFieldValue();

            if (is_string($fieldValues)) {
                $fieldValues = json_decode($fieldValues, true) ?: [];
            }

            foreach ($fieldValues as $fieldId => $value) {
                $fieldValueModel->saveFieldValue([
                    'tenant_id' => $envelope['tenant_id'],
                    'envelope_id' => $envelopeId,
                    'signer_id' => $signer['id'],
                    'field_id' => $fieldId,
                    'field_key' => 'field_' . $fieldId,
                    'value_text' => $value
                ]);
            }

            if ($signature) {
                $fieldValueModel->saveFieldValue([
                    'tenant_id' => $envelope['tenant_id'],
                    'envelope_id' => $envelopeId,
                    'signer_id' => $signer['id'],
                    'field_id' => 0,
                    'field_key' => 'signature',
                    'value_text' => $signature
                ]);
            }

            $signerModel->updateSignerStatus($signer['id'], 'signed');

            require_once __DIR__ . '/../models/ActivityLog.php';
            $activityModel = new ActivityLog();
            $activityModel->create([
                'tenant_id' => $envelope['tenant_id'],
                'user_id' => null,
                'entity_type' => 'envelope',
                'entity_id' => $envelopeId,
                'action' => 'signed',
                'description' => "{$signer['signer_name']} signed the document",
                'ip_address' => $this->request->ip(),
                'user_agent' => $this->request->userAgent()
            ]);

            require_once __DIR__ . '/../helpers/WebhookHelper.php';
            WebhookHelper::triggerSignerEvent($envelope['tenant_id'], $envelopeId, $signer['id'], 'signed');

            if ($signerModel->areAllSignersSigned($envelopeId)) {
                $envelopeModel->updateStatus($envelopeId, 'completed');

                require_once __DIR__ . '/../helpers/PdfHelper.php';
                $finalDocPath = PdfHelper::generateFinalDocument($envelopeId, $fieldValues);

                WebhookHelper::triggerEnvelopeEvent($envelope['tenant_id'], $envelopeId, 'completed');
            } else {
                $envelopeModel->updateStatus($envelopeId, 'in_progress');
            }

            $db->commit();

            if ($this->request->isAjax()) {
                return $this->success([], 'Document signed successfully');
            }

            $viewInstance = new View();
            $viewInstance->setLayout('layouts/sign');
            return $viewInstance->render('sign/complete', [
                'envelope' => $envelope,
                'signer' => $signer
            ]);

        } catch (Exception $e) {
            $db->rollBack();

            require_once __DIR__ . '/../helpers/LoggerHelper.php';
            LoggerHelper::error('Sign', "Signing failed: " . $e->getMessage());

            return $this->error('Failed to sign document: ' . $e->getMessage());
        }
    }

    public function decline() {
        $envelopeId = $this->request->getParam('envelope_id');
        $token = $this->request->getParam('token');
        $reason = $this->request->getBody('reason', '');

        require_once __DIR__ . '/../models/EnvelopeSigner.php';
        require_once __DIR__ . '/../models/Envelope.php';

        $signerModel = new EnvelopeSigner();
        $signer = $signerModel->findByToken($token);

        if (!$signer || $signer['envelope_id'] != $envelopeId) {
            return $this->error('Invalid signing link', 404);
        }

        $envelopeModel = new Envelope();
        $envelope = $envelopeModel->find($envelopeId);

        $signerModel->declineSigner($signer['id'], $reason);

        require_once __DIR__ . '/../helpers/WebhookHelper.php';
        WebhookHelper::triggerSignerEvent($envelope['tenant_id'], $envelopeId, $signer['id'], 'declined');

        if ($this->request->isAjax()) {
            return $this->success([], 'Document declined');
        }

        $viewInstance = new View();
        $viewInstance->setLayout('layouts/sign');
        return $viewInstance->render('sign/declined', [
            'envelope' => $envelope,
            'signer' => $signer
        ]);
    }
}
