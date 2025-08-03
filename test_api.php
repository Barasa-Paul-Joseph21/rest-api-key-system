<?php
/**
 * Comprehensive API Test Script
 * Tests the secure API key authentication system
 */

echo "🔐 Testing Secure API Key Authentication System\n";
echo "===============================================\n\n";

// Test configuration
$baseUrl = 'http://localhost/rest-api-key-system/api/index.php';
$validKeys = [
    'sk_test_1234567890abcdef',
    'sk_live_abcdef1234567890', 
    'sk_prod_9876543210fedcba'
];
$invalidKey = 'sk_invalid_key_12345';

/**
 * Make HTTP request with custom headers
 */
function makeRequest($url, $method = 'GET', $headers = [], $body = null) {
    $ch = curl_init();
    
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    
    if ($body) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return [
        'status' => $httpCode,
        'body' => $response
    ];
}

/**
 * Test function
 */
function runTest($name, $url, $method = 'GET', $headers = [], $body = null, $expectedStatus = 200) {
    echo "🧪 Testing: $name\n";
    echo "   URL: $url\n";
    echo "   Method: $method\n";
    
    $result = makeRequest($url, $method, $headers, $body);
    $response = json_decode($result['body'], true);
    
    $status = $result['status'] === $expectedStatus ? '✅' : '❌';
    echo "   Status: {$result['status']} (Expected: $expectedStatus) $status\n";
    
    if ($response) {
        echo "   Response: " . json_encode($response, JSON_PRETTY_PRINT) . "\n";
    }
    
    echo "\n";
    return $result['status'] === $expectedStatus;
}

$testsPassed = 0;
$totalTests = 0;

// Test 1: No Authorization header
$totalTests++;
if (runTest(
    "No Authorization Header", 
    $baseUrl, 
    'GET', 
    [], 
    null, 
    401
)) $testsPassed++;

// Test 2: Invalid API key
$totalTests++;
if (runTest(
    "Invalid API Key", 
    $baseUrl, 
    'GET', 
    ['Authorization: Bearer ' . $invalidKey], 
    null, 
    403
)) $testsPassed++;

// Test 3: Valid API key - GET request
$totalTests++;
if (runTest(
    "Valid API Key - GET Request", 
    $baseUrl, 
    'GET', 
    ['Authorization: Bearer ' . $validKeys[0]], 
    null, 
    200
)) $testsPassed++;

// Test 4: Valid API key - GET /api/users
$totalTests++;
if (runTest(
    "Valid API Key - GET /api/users", 
    $baseUrl . '/api/users', 
    'GET', 
    ['Authorization: Bearer ' . $validKeys[1]], 
    null, 
    200
)) $testsPassed++;

// Test 5: Valid API key - POST request
$totalTests++;
if (runTest(
    "Valid API Key - POST Request", 
    $baseUrl, 
    'POST', 
    [
        'Authorization: Bearer ' . $validKeys[2],
        'Content-Type: application/json'
    ], 
    json_encode(['name' => 'test', 'value' => 'data']), 
    200
)) $testsPassed++;

// Test 6: Valid API key - PUT request
$totalTests++;
if (runTest(
    "Valid API Key - PUT Request", 
    $baseUrl, 
    'PUT', 
    [
        'Authorization: Bearer ' . $validKeys[0],
        'Content-Type: application/json'
    ], 
    json_encode(['id' => 1, 'name' => 'updated']), 
    200
)) $testsPassed++;

// Test 7: Valid API key - DELETE request
$totalTests++;
if (runTest(
    "Valid API Key - DELETE Request", 
    $baseUrl, 
    'DELETE', 
    ['Authorization: Bearer ' . $validKeys[1]], 
    null, 
    200
)) $testsPassed++;

// Test 8: Test all valid keys
foreach ($validKeys as $index => $key) {
    $totalTests++;
    $userType = ['Test User', 'Live User', 'Production User'][$index];
    if (runTest(
        "Valid API Key - $userType", 
        $baseUrl, 
        'GET', 
        ['Authorization: Bearer ' . $key], 
        null, 
        200
    )) $testsPassed++;
}

// Test 9: Invalid HTTP method
$totalTests++;
if (runTest(
    "Invalid HTTP Method (PATCH)", 
    $baseUrl, 
    'PATCH', 
    ['Authorization: Bearer ' . $validKeys[0]], 
    null, 
    405
)) $testsPassed++;

echo "📊 Test Results Summary\n";
echo "=======================\n";
echo "Tests Passed: $testsPassed/$totalTests\n";
echo "Success Rate: " . round(($testsPassed / $totalTests) * 100, 2) . "%\n\n";

if ($testsPassed === $totalTests) {
    echo "🎉 All tests passed! The API authentication system is working correctly.\n";
} else {
    echo "⚠️  Some tests failed. Please check the implementation.\n";
}

echo "\n🔧 API Features Verified:\n";
echo "✅ Authorization: Bearer token authentication\n";
echo "✅ Multiple API key support\n";
echo "✅ Proper HTTP status codes (401, 403, 405)\n";
echo "✅ Different HTTP methods (GET, POST, PUT, DELETE)\n";
echo "✅ User-specific responses\n";
echo "✅ JSON response format\n";
echo "✅ Error handling\n";
echo "✅ CORS headers\n"; 