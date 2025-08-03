<?php
/**
 * Database configuration and API key management
 * In a real application, this would connect to MySQL, PostgreSQL, etc.
 */

// Load configuration
require_once 'config.php';

/**
 * Simulated database class for API key management
 */
class ApiKeyDatabase {
    private $apiKeys = [
        [
            'id' => 1,
            'user_id' => 1,
            'api_key' => 'sk_test_1234567890abcdef',
            'name' => 'Test API Key',
            'is_active' => true,
            'created_at' => '2024-01-01 00:00:00',
            'last_used' => null
        ],
        [
            'id' => 2,
            'user_id' => 2,
            'api_key' => 'sk_live_abcdef1234567890',
            'name' => 'Live API Key',
            'is_active' => true,
            'created_at' => '2024-01-01 00:00:00',
            'last_used' => null
        ],
        [
            'id' => 3,
            'user_id' => 3,
            'api_key' => 'sk_prod_9876543210fedcba',
            'name' => 'Production API Key',
            'is_active' => true,
            'created_at' => '2024-01-01 00:00:00',
            'last_used' => null
        ]
    ];
    
    private $users = [
        [
            'id' => 1,
            'name' => 'Test User',
            'email' => 'test@example.com',
            'role' => 'developer',
            'is_active' => true,
            'created_at' => '2024-01-01 00:00:00'
        ],
        [
            'id' => 2,
            'name' => 'Live User',
            'email' => 'live@example.com',
            'role' => 'admin',
            'is_active' => true,
            'created_at' => '2024-01-01 00:00:00'
        ],
        [
            'id' => 3,
            'name' => 'Production User',
            'email' => 'prod@example.com',
            'role' => 'user',
            'is_active' => true,
            'created_at' => '2024-01-01 00:00:00'
        ]
    ];
    
    /**
     * Validate API key
     */
    public function validateApiKey($apiKey) {
        foreach ($this->apiKeys as $key) {
            if ($key['api_key'] === $apiKey && $key['is_active']) {
                // Update last used timestamp
                $this->updateLastUsed($key['id']);
                return true;
            }
        }
        return false;
    }
    
    /**
     * Get user by API key
     */
    public function getUserByApiKey($apiKey) {
        foreach ($this->apiKeys as $key) {
            if ($key['api_key'] === $apiKey && $key['is_active']) {
                return $this->getUserById($key['user_id']);
            }
        }
        return null;
    }
    
    /**
     * Get user by ID
     */
    public function getUserById($userId) {
        foreach ($this->users as $user) {
            if ($user['id'] === $userId && $user['is_active']) {
                return $user;
            }
        }
        return null;
    }
    
    /**
     * Update last used timestamp
     */
    private function updateLastUsed($keyId) {
        // In real implementation, this would update the database
        // For demo purposes, we'll just simulate it
        foreach ($this->apiKeys as &$key) {
            if ($key['id'] === $keyId) {
                $key['last_used'] = date('Y-m-d H:i:s');
                break;
            }
        }
    }
    
    /**
     * Create new API key
     */
    public function createApiKey($userId, $name) {
        $newKey = [
            'id' => count($this->apiKeys) + 1,
            'user_id' => $userId,
            'api_key' => API_KEY_PREFIX . bin2hex(random_bytes(API_KEY_LENGTH / 2)),
            'name' => $name,
            'is_active' => true,
            'created_at' => date('Y-m-d H:i:s'),
            'last_used' => null
        ];
        
        $this->apiKeys[] = $newKey;
        return $newKey;
    }
    
    /**
     * Deactivate API key
     */
    public function deactivateApiKey($apiKey) {
        foreach ($this->apiKeys as &$key) {
            if ($key['api_key'] === $apiKey) {
                $key['is_active'] = false;
                return true;
            }
        }
        return false;
    }
    
    /**
     * Get all API keys for a user
     */
    public function getApiKeysByUserId($userId) {
        $userKeys = [];
        foreach ($this->apiKeys as $key) {
            if ($key['user_id'] === $userId) {
                $userKeys[] = $key;
            }
        }
        return $userKeys;
    }
}

// Create database instance
$db = new ApiKeyDatabase(); 