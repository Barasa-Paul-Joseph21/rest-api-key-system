<?php
/**
 * Real Database class for API key management
 * Connects to MySQL database instead of simulated arrays
 */

require_once 'config.php';

class RealDatabase {
    private $connection;
    
    /**
     * Constructor - establish database connection
     */
    public function __construct() {
        try {
            $this->connection = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }
    
    /**
     * Validate API key
     */
    public function validateApiKey($apiKey) {
        try {
            $stmt = $this->connection->prepare("
                SELECT COUNT(*) as count 
                FROM api_keys ak
                JOIN users u ON ak.user_id = u.id
                WHERE ak.api_key = ? 
                AND ak.is_active = TRUE 
                AND u.is_active = TRUE
            ");
            $stmt->execute([$apiKey]);
            $result = $stmt->fetch();
            
            if ($result['count'] > 0) {
                // Update last_used timestamp
                $this->updateLastUsed($apiKey);
                return true;
            }
            return false;
        } catch (PDOException $e) {
            error_log("Database error in validateApiKey: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get user by API key
     */
    public function getUserByApiKey($apiKey) {
        try {
            $stmt = $this->connection->prepare("
                SELECT 
                    u.id,
                    u.name,
                    u.email,
                    u.role,
                    u.created_at,
                    ak.name as api_key_name,
                    ak.created_at as key_created_at,
                    ak.last_used
                FROM users u
                JOIN api_keys ak ON u.id = ak.user_id
                WHERE ak.api_key = ? 
                AND ak.is_active = TRUE 
                AND u.is_active = TRUE
            ");
            $stmt->execute([$apiKey]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Database error in getUserByApiKey: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get user by ID
     */
    public function getUserById($userId) {
        try {
            $stmt = $this->connection->prepare("
                SELECT * FROM users 
                WHERE id = ? AND is_active = TRUE
            ");
            $stmt->execute([$userId]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Database error in getUserById: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Update last used timestamp
     */
    private function updateLastUsed($apiKey) {
        try {
            $stmt = $this->connection->prepare("
                UPDATE api_keys 
                SET last_used = CURRENT_TIMESTAMP 
                WHERE api_key = ?
            ");
            $stmt->execute([$apiKey]);
        } catch (PDOException $e) {
            error_log("Database error in updateLastUsed: " . $e->getMessage());
        }
    }
    
    /**
     * Create new API key
     */
    public function createApiKey($userId, $name) {
        try {
            // Generate unique API key
            do {
                $apiKey = API_KEY_PREFIX . bin2hex(random_bytes(API_KEY_LENGTH / 2));
                $stmt = $this->connection->prepare("SELECT COUNT(*) as count FROM api_keys WHERE api_key = ?");
                $stmt->execute([$apiKey]);
                $result = $stmt->fetch();
            } while ($result['count'] > 0);
            
            // Insert the new API key
            $stmt = $this->connection->prepare("
                INSERT INTO api_keys (user_id, api_key, name) 
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$userId, $apiKey, $name]);
            
            return [
                'id' => $this->connection->lastInsertId(),
                'user_id' => $userId,
                'api_key' => $apiKey,
                'name' => $name,
                'is_active' => true,
                'created_at' => date('Y-m-d H:i:s'),
                'last_used' => null
            ];
        } catch (PDOException $e) {
            error_log("Database error in createApiKey: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Deactivate API key
     */
    public function deactivateApiKey($apiKey) {
        try {
            $stmt = $this->connection->prepare("
                UPDATE api_keys 
                SET is_active = FALSE 
                WHERE api_key = ?
            ");
            $stmt->execute([$apiKey]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Database error in deactivateApiKey: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get all API keys for a user
     */
    public function getApiKeysByUserId($userId) {
        try {
            $stmt = $this->connection->prepare("
                SELECT * FROM api_keys 
                WHERE user_id = ? 
                ORDER BY created_at DESC
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Database error in getApiKeysByUserId: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Log API request
     */
    public function logApiRequest($apiKey, $endpoint, $method, $ipAddress, $userAgent, $responseCode, $responseTime) {
        try {
            $stmt = $this->connection->prepare("
                INSERT INTO api_requests (
                    api_key_id, endpoint, method, ip_address, user_agent, 
                    response_code, response_time_ms
                ) VALUES (
                    (SELECT id FROM api_keys WHERE api_key = ?), ?, ?, ?, ?, ?, ?
                )
            ");
            $stmt->execute([$apiKey, $endpoint, $method, $ipAddress, $userAgent, $responseCode, $responseTime]);
            return true;
        } catch (PDOException $e) {
            error_log("Database error in logApiRequest: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get API usage statistics
     */
    public function getApiUsageStats($apiKey = null) {
        try {
            if ($apiKey) {
                $stmt = $this->connection->prepare("
                    SELECT * FROM api_usage_stats 
                    WHERE api_key = ?
                ");
                $stmt->execute([$apiKey]);
                return $stmt->fetch();
            } else {
                $stmt = $this->connection->prepare("SELECT * FROM api_usage_stats");
                $stmt->execute();
                return $stmt->fetchAll();
            }
        } catch (PDOException $e) {
            error_log("Database error in getApiUsageStats: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get all active API keys with user info
     */
    public function getActiveApiKeys() {
        try {
            $stmt = $this->connection->prepare("SELECT * FROM active_api_keys ORDER BY created_at DESC");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Database error in getActiveApiKeys: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Create new user
     */
    public function createUser($name, $email, $role = 'user') {
        try {
            $stmt = $this->connection->prepare("
                INSERT INTO users (name, email, role) 
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$name, $email, $role]);
            return $this->connection->lastInsertId();
        } catch (PDOException $e) {
            error_log("Database error in createUser: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Close database connection
     */
    public function __destruct() {
        $this->connection = null;
    }
} 