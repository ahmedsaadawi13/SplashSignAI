// FILE: /tests/test_webhook_dispatch.php
<?php

require_once __DIR__ . '/../app/core/Database.php';
require_once __DIR__ . '/../app/core/Model.php';
require_once __DIR__ . '/../app/models/Webhook.php';
require_once __DIR__ . '/../app/models/WebhookEvent.php';
require_once __DIR__ . '/../app/helpers/WebhookHelper.php';
require_once __DIR__ . '/../app/helpers/LoggerHelper.php';

echo "Testing Webhook Dispatch...\n\n";

try {
    $tenantId = 2;
    $eventType = 'envelope.created';

    $payload = [
        'event' => $eventType,
        'timestamp' => date('c'),
        'envelope' => [
            'id' => 999,
            'envelope_number' => 'TEST-ENV-001',
            'subject' => 'Test Webhook Envelope',
            'status' => 'draft'
        ]
    ];

    echo "Queueing webhook event...\n";
    WebhookHelper::queueEvent($tenantId, $eventType, $payload);

    echo "✓ Webhook event queued successfully!\n\n";

    $eventModel = new WebhookEvent();
    $pendingEvents = $eventModel->getPendingEvents(5);

    echo "✓ Retrieved pending events: " . count($pendingEvents) . "\n\n";

    echo "Testing webhook signature generation...\n";
    $secret = 'test_secret_key_12345';
    $signature = WebhookHelper::generateSignature($payload, $secret);

    echo "✓ Signature generated: " . substr($signature, 0, 20) . "...\n\n";

    echo "Testing signature validation...\n";
    $payloadJson = json_encode($payload);
    $isValid = WebhookHelper::validateSignature($payloadJson, $signature, $secret);

    if ($isValid) {
        echo "✓ Signature validation successful!\n\n";
    } else {
        throw new Exception("Signature validation failed");
    }

    echo "All webhook tests passed!\n";
    echo "\nNote: Actual webhook delivery requires valid endpoint URLs and network connectivity.\n";

} catch (Exception $e) {
    echo "✗ Webhook test failed!\n";
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
