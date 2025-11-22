// FILE: /tests/test_create_envelope.php
<?php

require_once __DIR__ . '/../app/core/Database.php';
require_once __DIR__ . '/../app/core/Model.php';
require_once __DIR__ . '/../app/models/Envelope.php';
require_once __DIR__ . '/../app/models/EnvelopeSigner.php';

echo "Testing Envelope Creation...\n\n";

try {
    $envelopeModel = new Envelope();

    // Create test envelope
    $envelopeId = $envelopeModel->createEnvelope([
        'tenant_id' => 2,
        'template_id' => 1,
        'subject' => 'Test Envelope - ' . date('Y-m-d H:i:s'),
        'message' => 'This is a test envelope created by automated tests.',
        'status' => 'draft',
        'created_by_user_id' => 2
    ]);

    echo "✓ Envelope created successfully!\n";
    echo "  Envelope ID: $envelopeId\n\n";

    $envelope = $envelopeModel->find($envelopeId);
    echo "✓ Envelope retrieved successfully!\n";
    echo "  Envelope Number: " . $envelope['envelope_number'] . "\n";
    echo "  Subject: " . $envelope['subject'] . "\n";
    echo "  Status: " . $envelope['status'] . "\n\n";

    // Create signers
    $signerModel = new EnvelopeSigner();

    $signerId1 = $signerModel->createSigner([
        'tenant_id' => 2,
        'envelope_id' => $envelopeId,
        'role_name' => 'Client',
        'signer_name' => 'Test Signer 1',
        'signer_email' => 'signer1@test.com',
        'signing_order' => 1
    ]);

    $signerId2 = $signerModel->createSigner([
        'tenant_id' => 2,
        'envelope_id' => $envelopeId,
        'role_name' => 'Attorney',
        'signer_name' => 'Test Signer 2',
        'signer_email' => 'signer2@test.com',
        'signing_order' => 2
    ]);

    echo "✓ Signers added successfully!\n";
    echo "  Signer 1 ID: $signerId1\n";
    echo "  Signer 2 ID: $signerId2\n\n";

    $signers = $signerModel->getEnvelopeSigners($envelopeId);
    echo "✓ Retrieved " . count($signers) . " signers for envelope\n\n";

    echo "All envelope creation tests passed!\n";

} catch (Exception $e) {
    echo "✗ Envelope creation test failed!\n";
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
