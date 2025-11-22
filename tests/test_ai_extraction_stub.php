// FILE: /tests/test_ai_extraction_stub.php
<?php

require_once __DIR__ . '/../app/helpers/AIHelper.php';
require_once __DIR__ . '/../app/helpers/LoggerHelper.php';

echo "Testing AI Extraction (Stub)...\n\n";

try {
    $tenantId = 2;
    $filePath = __DIR__ . '/../storage/uploads/templates/test_document.pdf';

    echo "Testing extractDataFromPdf...\n";
    $extractedData = AIHelper::extractDataFromPdf($tenantId, $filePath);

    echo "✓ Data extraction successful!\n";
    echo "  Extracted fields: " . count($extractedData['fields']) . "\n";
    echo "  Page count: " . $extractedData['metadata']['page_count'] . "\n";

    if (isset($extractedData['fields']['client_name'])) {
        echo "  Sample field (client_name): " . $extractedData['fields']['client_name']['value'];
        echo " (confidence: " . $extractedData['fields']['client_name']['confidence'] . ")\n";
    }
    echo "\n";

    echo "Testing classifyDocumentType...\n";
    $classification = AIHelper::classifyDocumentType($tenantId, $filePath);

    echo "✓ Document classification successful!\n";
    echo "  Primary type: " . $classification['primary_type'] . "\n";
    echo "  Primary label: " . $classification['primary_label'] . "\n";
    echo "  Confidence: " . $classification['confidence'] . "\n\n";

    echo "Testing summarizeDocument...\n";
    $summary = AIHelper::summarizeDocument($tenantId, $filePath);

    echo "✓ Document summarization successful!\n";
    echo "  Summary: " . substr($summary, 0, 100) . "...\n\n";

    echo "Testing autoMapFieldsToTemplate...\n";
    $mapping = AIHelper::autoMapFieldsToTemplate($tenantId, $filePath);

    echo "✓ Field mapping successful!\n";
    echo "  Suggested mappings: " . count($mapping) . "\n\n";

    echo "All AI extraction tests passed!\n";
    echo "\nNote: These are stub implementations. Integrate with real AI APIs for production use.\n";

} catch (Exception $e) {
    echo "✗ AI extraction test failed!\n";
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
