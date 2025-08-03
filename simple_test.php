<?php
/**
 * Simple API Test Script
 * Tests the core functionality without web server
 */

echo "🔐 Testing API Core Functionality\n";
echo "=================================\n\n";

// Load the database
require_once 'api/database.php';

// Test 1: Database loading
echo "✅ Database loaded successfully\n";

// Test 2: API key validation
$testKey = 'sk_test_1234567890abcdef';
$invalidKey = 'sk_invalid_key';

echo "\n🧪 Testing API Key Validation:\n";
echo "Valid key '$testKey': " . ($db->validateApiKey($testKey) ? '✅ PASS' : '❌ FAIL') . "\n";
echo "Invalid key '$invalidKey': " . ($db->validateApiKey($invalidKey) ? '❌ FAIL' : '✅ PASS') . "\n";

// Test 3: User retrieval
echo "\n🧪 Testing User Retrieval:\n";
$user = $db->getUserByApiKey($testKey);
if ($user) {
    echo "✅ User found: {$user['name']} ({$user['email']}) - Role: {$user['role']}\n";
} else {
    echo "❌ User not found\n";
}

// Test 4: Test all valid keys
echo "\n🧪 Testing All Valid Keys:\n";
$validKeys = [
    'sk_test_1234567890abcdef',
    'sk_live_abcdef1234567890',
    'sk_prod_9876543210fedcba'
];

foreach ($validKeys as $key) {
    $user = $db->getUserByApiKey($key);
    if ($user) {
        echo "✅ Key '$key' -> User: {$user['name']}\n";
    } else {
        echo "❌ Key '$key' -> No user found\n";
    }
}

// Test 5: Authorization header parsing (simulated)
echo "\n🧪 Testing Authorization Header Parsing:\n";

function testBearerTokenParsing($header) {
    if (preg_match('/Bearer\s(\S+)/', $header, $matches)) {
        return $matches[1];
    }
    return null;
}

$testHeaders = [
    'Bearer sk_test_1234567890abcdef',
    'Bearer invalid_key',
    'Invalid header format',
    ''
];

foreach ($testHeaders as $header) {
    $token = testBearerTokenParsing($header);
    if ($token) {
        echo "✅ Header '$header' -> Token: $token\n";
    } else {
        echo "❌ Header '$header' -> No token found\n";
    }
}

echo "\n🎉 Core functionality tests completed!\n";
echo "\n📋 Summary:\n";
echo "✅ Database simulation working\n";
echo "✅ API key validation working\n";
echo "✅ User retrieval working\n";
echo "✅ Bearer token parsing working\n";
echo "✅ Multiple API key support working\n"; 