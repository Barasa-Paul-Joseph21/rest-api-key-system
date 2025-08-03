-- =====================================================
-- API Authentication System Database Setup
-- =====================================================

-- Create database
CREATE DATABASE IF NOT EXISTS api_auth_system;
USE api_auth_system;

-- =====================================================
-- Users Table
-- =====================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    role ENUM('developer', 'admin', 'user') DEFAULT 'user',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_active (is_active)
);

-- =====================================================
-- API Keys Table
-- =====================================================
CREATE TABLE api_keys (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    api_key VARCHAR(64) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_used TIMESTAMP NULL,
    expires_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_api_key (api_key),
    INDEX idx_user_id (user_id),
    INDEX idx_active (is_active),
    INDEX idx_expires (expires_at)
);

-- =====================================================
-- API Requests Log Table (for monitoring and rate limiting)
-- =====================================================
CREATE TABLE api_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    api_key_id INT NOT NULL,
    endpoint VARCHAR(255) NOT NULL,
    method VARCHAR(10) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    user_agent TEXT,
    response_code INT NOT NULL,
    response_time_ms INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (api_key_id) REFERENCES api_keys(id) ON DELETE CASCADE,
    INDEX idx_api_key_id (api_key_id),
    INDEX idx_endpoint (endpoint),
    INDEX idx_method (method),
    INDEX idx_created_at (created_at),
    INDEX idx_response_code (response_code)
);

-- =====================================================
-- Sample Data
-- =====================================================

-- Insert sample users
INSERT INTO users (name, email, role) VALUES
('Test User', 'test@example.com', 'developer'),
('Live User', 'live@example.com', 'admin'),
('Production User', 'prod@example.com', 'user'),
('Demo User', 'demo@example.com', 'user');

-- Insert sample API keys
INSERT INTO api_keys (user_id, api_key, name) VALUES
(1, 'sk_test_1234567890abcdef', 'Test API Key'),
(2, 'sk_live_abcdef1234567890', 'Live API Key'),
(3, 'sk_prod_9876543210fedcba', 'Production API Key'),
(4, 'sk_demo_abcdef1234567890', 'Demo API Key');

-- =====================================================
-- Views for easier querying
-- =====================================================

-- View for active API keys with user information
CREATE VIEW active_api_keys AS
SELECT 
    ak.id,
    ak.api_key,
    ak.name as key_name,
    ak.created_at,
    ak.last_used,
    ak.expires_at,
    u.id as user_id,
    u.name as user_name,
    u.email as user_email,
    u.role as user_role
FROM api_keys ak
JOIN users u ON ak.user_id = u.id
WHERE ak.is_active = TRUE AND u.is_active = TRUE;

-- View for API usage statistics
CREATE VIEW api_usage_stats AS
SELECT 
    ak.api_key,
    u.name as user_name,
    u.email as user_email,
    COUNT(ar.id) as total_requests,
    COUNT(CASE WHEN ar.response_code >= 200 AND ar.response_code < 300 THEN 1 END) as successful_requests,
    COUNT(CASE WHEN ar.response_code >= 400 THEN 1 END) as failed_requests,
    AVG(ar.response_time_ms) as avg_response_time,
    MAX(ar.created_at) as last_request
FROM api_keys ak
JOIN users u ON ak.user_id = u.id
LEFT JOIN api_requests ar ON ak.id = ar.api_key_id
WHERE ak.is_active = TRUE AND u.is_active = TRUE
GROUP BY ak.id, ak.api_key, u.name, u.email;

-- =====================================================
-- Stored Procedures for common operations
-- =====================================================

-- Procedure to create a new API key
DELIMITER //
CREATE PROCEDURE CreateApiKey(
    IN p_user_id INT,
    IN p_key_name VARCHAR(100),
    IN p_key_prefix VARCHAR(10)
)
BEGIN
    DECLARE new_api_key VARCHAR(64);
    DECLARE key_exists INT DEFAULT 1;
    
    -- Generate unique API key
    WHILE key_exists > 0 DO
        SET new_api_key = CONCAT(p_key_prefix, HEX(RANDOM_BYTES(16)));
        SELECT COUNT(*) INTO key_exists FROM api_keys WHERE api_key = new_api_key;
    END WHILE;
    
    -- Insert the new API key
    INSERT INTO api_keys (user_id, api_key, name) VALUES (p_user_id, new_api_key, p_key_name);
    
    -- Return the new API key
    SELECT new_api_key as api_key;
END //
DELIMITER ;

-- Procedure to validate API key and get user info
DELIMITER //
CREATE PROCEDURE ValidateApiKey(
    IN p_api_key VARCHAR(64)
)
BEGIN
    DECLARE v_user_id INT;
    DECLARE v_is_active BOOLEAN;
    
    -- Get user_id and check if key is active
    SELECT user_id, is_active INTO v_user_id, v_is_active
    FROM api_keys 
    WHERE api_key = p_api_key;
    
    -- If key exists and is active, update last_used and return user info
    IF v_user_id IS NOT NULL AND v_is_active = TRUE THEN
        UPDATE api_keys SET last_used = CURRENT_TIMESTAMP WHERE api_key = p_api_key;
        
        SELECT 
            u.id,
            u.name,
            u.email,
            u.role,
            ak.name as api_key_name,
            ak.created_at as key_created_at,
            ak.last_used
        FROM users u
        JOIN api_keys ak ON u.id = ak.user_id
        WHERE u.id = v_user_id AND u.is_active = TRUE AND ak.api_key = p_api_key;
    ELSE
        SELECT NULL as id;
    END IF;
END //
DELIMITER ;

-- Procedure to log API request
DELIMITER //
CREATE PROCEDURE LogApiRequest(
    IN p_api_key VARCHAR(64),
    IN p_endpoint VARCHAR(255),
    IN p_method VARCHAR(10),
    IN p_ip_address VARCHAR(45),
    IN p_user_agent TEXT,
    IN p_response_code INT,
    IN p_response_time_ms INT
)
BEGIN
    DECLARE v_api_key_id INT;
    
    -- Get API key ID
    SELECT id INTO v_api_key_id FROM api_keys WHERE api_key = p_api_key;
    
    -- Log the request if API key exists
    IF v_api_key_id IS NOT NULL THEN
        INSERT INTO api_requests (
            api_key_id, endpoint, method, ip_address, user_agent, 
            response_code, response_time_ms
        ) VALUES (
            v_api_key_id, p_endpoint, p_method, p_ip_address, p_user_agent,
            p_response_code, p_response_time_ms
        );
    END IF;
END //
DELIMITER ;

-- =====================================================
-- Triggers for automatic updates
-- =====================================================

-- Trigger to update updated_at timestamp on users table
DELIMITER //
CREATE TRIGGER users_update_trigger
BEFORE UPDATE ON users
FOR EACH ROW
SET NEW.updated_at = CURRENT_TIMESTAMP;
//
DELIMITER ;

-- =====================================================
-- Sample Queries for testing
-- =====================================================

-- Test the views
-- SELECT * FROM active_api_keys;
-- SELECT * FROM api_usage_stats;

-- Test the stored procedures
-- CALL CreateApiKey(1, 'New Test Key', 'sk_');
-- CALL ValidateApiKey('sk_test_1234567890abcdef');
-- CALL LogApiRequest('sk_test_1234567890abcdef', '/api/users', 'GET', '127.0.0.1', 'curl/7.68.0', 200, 150);

-- =====================================================
-- Database Setup Complete
-- ===================================================== 