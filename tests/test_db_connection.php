// FILE: /tests/test_db_connection.php
<?php

require_once __DIR__ . '/../app/core/Database.php';

echo "Testing Database Connection...\n\n";

try {
    $db = Database::getInstance();
    $connection = $db->getConnection();

    echo "✓ Database connection successful!\n\n";

    // Test query
    $result = $db->fetchOne("SELECT COUNT(*) as count FROM tenants");
    echo "✓ Test query successful!\n";
    echo "  Tenants in database: " . $result['count'] . "\n\n";

    $result = $db->fetchOne("SELECT COUNT(*) as count FROM users");
    echo "  Users in database: " . $result['count'] . "\n\n";

    $result = $db->fetchOne("SELECT COUNT(*) as count FROM envelopes");
    echo "  Envelopes in database: " . $result['count'] . "\n\n";

    echo "All database tests passed!\n";

} catch (Exception $e) {
    echo "✗ Database connection failed!\n";
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
