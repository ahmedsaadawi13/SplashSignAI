// FILE: /app/helpers/WebhookHelper.php
<?php

class WebhookHelper {
    /**
     * Queue a webhook event for delivery
     *
     * @param int $tenantId
     * @param string $eventType
     * @param array $payload
     */
    public static function queueEvent($tenantId, $eventType, $payload) {
        require_once __DIR__ . '/../models/Webhook.php';
        require_once __DIR__ . '/../models/WebhookEvent.php';
        require_once __DIR__ . '/LoggerHelper.php';

        $webhookModel = new Webhook();
        $webhooks = $webhookModel->getActiveWebhooksForEvent($tenantId, $eventType);

        if (empty($webhooks)) {
            LoggerHelper::log('Webhook', "No active webhooks found for event: $eventType");
            return;
        }

        $eventModel = new WebhookEvent();

        foreach ($webhooks as $webhook) {
            $eventId = $eventModel->create([
                'tenant_id' => $tenantId,
                'webhook_id' => $webhook['id'],
                'event_type' => $eventType,
                'payload_json' => json_encode($payload),
                'status' => 'pending',
                'attempts_count' => 0
            ]);

            LoggerHelper::log('Webhook', "Queued webhook event $eventId for webhook {$webhook['id']}");
        }
    }

    /**
     * Process pending webhook events
     *
     * @param int $limit Maximum number of events to process
     */
    public static function processPendingEvents($limit = 10) {
        require_once __DIR__ . '/../models/WebhookEvent.php';
        require_once __DIR__ . '/LoggerHelper.php';

        $eventModel = new WebhookEvent();
        $events = $eventModel->getPendingEvents($limit);

        foreach ($events as $event) {
            self::deliverEvent($event);
        }

        LoggerHelper::log('Webhook', "Processed " . count($events) . " webhook events");
    }

    /**
     * Deliver a webhook event
     *
     * @param array $event
     */
    private static function deliverEvent($event) {
        require_once __DIR__ . '/../models/Webhook.php';
        require_once __DIR__ . '/../models/WebhookEvent.php';
        require_once __DIR__ . '/LoggerHelper.php';

        $webhookModel = new Webhook();
        $webhook = $webhookModel->find($event['webhook_id']);

        if (!$webhook || !$webhook['is_active']) {
            self::markEventFailed($event['id'], 'Webhook is inactive or not found');
            return;
        }

        $eventModel = new WebhookEvent();
        $eventModel->update($event['id'], [
            'attempts_count' => $event['attempts_count'] + 1,
            'last_attempt_at' => date('Y-m-d H:i:s')
        ]);

        $payload = json_decode($event['payload_json'], true);
        $signature = self::generateSignature($payload, $webhook['secret_token']);

        $ch = curl_init($webhook['target_url']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'X-Webhook-Signature: ' . $signature,
            'X-Webhook-Event: ' . $event['event_type'],
            'X-Webhook-ID: ' . $event['id'],
            'User-Agent: SplashSignAI-Webhook/1.0'
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($httpCode >= 200 && $httpCode < 300) {
            $eventModel->update($event['id'], [
                'status' => 'sent'
            ]);
            LoggerHelper::log('Webhook', "Successfully delivered event {$event['id']} to {$webhook['target_url']}");
        } else {
            if ($event['attempts_count'] >= 5) {
                self::markEventFailed($event['id'], "HTTP $httpCode: $error");
            } else {
                $eventModel->update($event['id'], [
                    'status' => 'retrying'
                ]);
                LoggerHelper::log('Webhook', "Failed to deliver event {$event['id']}, will retry. HTTP $httpCode: $error");
            }
        }
    }

    /**
     * Mark webhook event as failed
     *
     * @param int $eventId
     * @param string $reason
     */
    private static function markEventFailed($eventId, $reason) {
        require_once __DIR__ . '/../models/WebhookEvent.php';
        require_once __DIR__ . '/LoggerHelper.php';

        $eventModel = new WebhookEvent();
        $eventModel->update($eventId, [
            'status' => 'failed'
        ]);

        LoggerHelper::log('Webhook', "Event $eventId marked as failed: $reason", 'ERROR');
    }

    /**
     * Generate HMAC signature for webhook payload
     *
     * @param array $payload
     * @param string $secret
     * @return string
     */
    public static function generateSignature($payload, $secret) {
        $jsonPayload = json_encode($payload);
        return hash_hmac('sha256', $jsonPayload, $secret);
    }

    /**
     * Validate webhook signature
     *
     * @param string $payload
     * @param string $signature
     * @param string $secret
     * @return bool
     */
    public static function validateSignature($payload, $signature, $secret) {
        $expectedSignature = hash_hmac('sha256', $payload, $secret);
        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Trigger envelope events
     *
     * @param int $tenantId
     * @param int $envelopeId
     * @param string $action
     * @param array $additionalData
     */
    public static function triggerEnvelopeEvent($tenantId, $envelopeId, $action, $additionalData = []) {
        require_once __DIR__ . '/../models/Envelope.php';

        $envelopeModel = new Envelope();
        $envelope = $envelopeModel->find($envelopeId);

        if (!$envelope) {
            return;
        }

        $eventType = 'envelope.' . $action;

        $payload = array_merge([
            'event' => $eventType,
            'timestamp' => date('c'),
            'envelope' => [
                'id' => $envelope['id'],
                'envelope_number' => $envelope['envelope_number'],
                'subject' => $envelope['subject'],
                'status' => $envelope['status'],
                'created_at' => $envelope['created_at'],
                'updated_at' => $envelope['updated_at']
            ]
        ], $additionalData);

        self::queueEvent($tenantId, $eventType, $payload);
    }

    /**
     * Trigger signer events
     *
     * @param int $tenantId
     * @param int $envelopeId
     * @param int $signerId
     * @param string $action
     */
    public static function triggerSignerEvent($tenantId, $envelopeId, $signerId, $action) {
        require_once __DIR__ . '/../models/EnvelopeSigner.php';

        $signerModel = new EnvelopeSigner();
        $signer = $signerModel->find($signerId);

        if (!$signer) {
            return;
        }

        $eventType = 'signer.' . $action;

        $payload = [
            'event' => $eventType,
            'timestamp' => date('c'),
            'envelope_id' => $envelopeId,
            'signer' => [
                'id' => $signer['id'],
                'name' => $signer['signer_name'],
                'email' => $signer['signer_email'],
                'role' => $signer['role_name'],
                'status' => $signer['status'],
                'signed_at' => $signer['signed_at']
            ]
        ];

        self::queueEvent($tenantId, $eventType, $payload);
    }
}
