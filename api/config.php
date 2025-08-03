<?php
/**
 * Configuration file for the API Authentication System
 * This file contains environment-specific settings
 */

// Database configuration (for future real database implementation)
define('DB_HOST', 'localhost');
define('DB_NAME', 'api_auth_system');
define('DB_USER', 'root');
define('DB_PASS', '');

// API Configuration
define('API_VERSION', '1.0.0');
define('API_NAME', 'Secure API Key Authentication System');

// Security settings
define('API_KEY_PREFIX', 'sk_');
define('API_KEY_LENGTH', 32);
define('MAX_REQUESTS_PER_MINUTE', 100);

// CORS settings
define('ALLOWED_ORIGINS', ['*']); // In production, specify actual domains
define('ALLOWED_METHODS', ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS']);

// Logging settings
define('ENABLE_LOGGING', true);
define('LOG_FILE', 'api_logs.txt');

// Environment
define('ENVIRONMENT', 'development'); // 'development', 'staging', 'production'

// Debug settings
if (ENVIRONMENT === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
} 