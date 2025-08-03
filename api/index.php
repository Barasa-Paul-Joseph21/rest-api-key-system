<?php
// Load configuration and database
require_once 'config.php';
require_once 'database.php';

// Set JSON response header
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

/**
 * Get Authorization header
 */
function getAuthorizationHeader() {
    $headers = null;
    
    if (isset($_SERVER['Authorization'])) {
        $headers = trim($_SERVER["Authorization"]);
    } else if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $headers = trim($_SERVER["HTTP_AUTHORIZATION"]);
    } elseif (function_exists('apache_request_headers')) {
        $requestHeaders = apache_request_headers();
        $requestHeaders = array_combine(
            array_map('ucwords', array_keys($requestHeaders)),
            array_values($requestHeaders)
        );
        if (isset($requestHeaders['Authorization'])) {
            $headers = trim($requestHeaders['Authorization']);
        }
    }
    
    return $headers;
}

/**
 * Get Bearer token from Authorization header
 */
function getBearerToken() {
    $headers = getAuthorizationHeader();
    
    if (!empty($headers)) {
        if (preg_match('/Bearer\s(\S+)/', $headers, $matches)) {
            return $matches[1];
        }
    }
    return null;
}

// Main authentication logic
$bearerToken = getBearerToken();

if (!$bearerToken) {
    http_response_code(401);
    echo json_encode([
        'error' => 'Authorization header required',
        'message' => 'Please provide Authorization: Bearer <API_KEY> header',
        'status' => 'unauthorized'
    ]);
    exit;
}

if (!$db->validateApiKey($bearerToken)) {
    http_response_code(403);
    echo json_encode([
        'error' => 'Invalid API key',
        'message' => 'The provided API key is not valid',
        'status' => 'forbidden'
    ]);
    exit;
}

// Authentication successful - get user info
$user = $db->getUserByApiKey($bearerToken);

// Handle different HTTP methods
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

switch ($method) {
    case 'GET':
        if (strpos($path, '/api/users') !== false) {
            // Get user profile endpoint
            $data = [
                'status' => 'success',
                'message' => 'User profile retrieved successfully',
                'data' => [
                    'user' => $user,
                    'timestamp' => time(),
                    'endpoint' => 'GET /api/users'
                ]
            ];
        } else {
            // Default welcome endpoint
            $data = [
                'status' => 'success',
                'message' => 'API authentication successful!',
                'data' => [
                    'user' => $user,
                    'timestamp' => time(),
                    'endpoint' => 'GET /api',
                    'available_endpoints' => [
                        'GET /api' => 'Welcome message',
                        'GET /api/users' => 'Get user profile',
                        'POST /api/data' => 'Create data',
                        'PUT /api/data/{id}' => 'Update data',
                        'DELETE /api/data/{id}' => 'Delete data'
                    ]
                ]
            ];
        }
        break;
        
    case 'POST':
        $input = json_decode(file_get_contents('php://input'), true);
        $data = [
            'status' => 'success',
            'message' => 'Data created successfully',
            'data' => [
                'user' => $user,
                'created_data' => $input,
                'timestamp' => time(),
                'endpoint' => 'POST /api/data'
            ]
        ];
        break;
        
    case 'PUT':
        $input = json_decode(file_get_contents('php://input'), true);
        $data = [
            'status' => 'success',
            'message' => 'Data updated successfully',
            'data' => [
                'user' => $user,
                'updated_data' => $input,
                'timestamp' => time(),
                'endpoint' => 'PUT /api/data'
            ]
        ];
        break;
        
    case 'DELETE':
        $data = [
            'status' => 'success',
            'message' => 'Data deleted successfully',
            'data' => [
                'user' => $user,
                'timestamp' => time(),
                'endpoint' => 'DELETE /api/data'
            ]
        ];
        break;
        
    default:
        http_response_code(405);
        echo json_encode([
            'error' => 'Method not allowed',
            'message' => 'HTTP method not supported',
            'status' => 'method_not_allowed'
        ]);
        exit;
}

echo json_encode($data);
