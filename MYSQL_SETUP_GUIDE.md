# 🗄️ MySQL Database Setup Guide

This guide will help you set up a real MySQL database for your API authentication system using phpMyAdmin.

## 📋 Prerequisites

- XAMPP/LAMPP installed and running
- phpMyAdmin accessible (usually at `http://localhost/phpmyadmin`)
- MySQL service running

## 🚀 Step-by-Step Setup

### Step 1: Access phpMyAdmin
1. Open your web browser
2. Go to `http://localhost/phpmyadmin`
3. Login with your MySQL credentials (default: username `root`, password empty)

### Step 2: Create Database
1. Click "New" in the left sidebar
2. Enter database name: `api_auth_system`
3. Click "Create"

### Step 3: Import Database Structure
1. Select the `api_auth_system` database from the left sidebar
2. Click the "Import" tab at the top
3. Click "Choose File" and select `database_setup.sql` from your project folder
4. Click "Go" to import

### Step 4: Verify Setup
After import, you should see:
- ✅ 3 tables created: `users`, `api_keys`, `api_requests`
- ✅ 2 views created: `active_api_keys`, `api_usage_stats`
- ✅ 3 stored procedures created
- ✅ 1 trigger created
- ✅ Sample data inserted

### Step 5: Update Configuration
Edit `api/config.php` and ensure your database credentials are correct:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'api_auth_system');
define('DB_USER', 'root');  // Your MySQL username
define('DB_PASS', '');      // Your MySQL password
```

### Step 6: Switch to Real Database
Run the setup script:
```bash
php setup_database.php
```
Choose option 2 to switch to the real MySQL database.

## 🧪 Testing the Setup

### Test Database Connection
```bash
php setup_database.php
# Choose option 3 to test MySQL connection
```

### Test API Functionality
```bash
# Test with web interface
http://localhost/rest-api-key-system/public/form.html

# Test with curl
curl -H "Authorization: Bearer sk_test_1234567890abcdef" \
     http://localhost/rest-api-key-system/api/index.php
```

## 📊 Database Structure

### Tables

#### `users`
- `id` - Primary key
- `name` - User's full name
- `email` - Unique email address
- `role` - User role (developer, admin, user)
- `is_active` - Whether user is active
- `created_at` - Account creation timestamp
- `updated_at` - Last update timestamp

#### `api_keys`
- `id` - Primary key
- `user_id` - Foreign key to users table
- `api_key` - Unique API key string
- `name` - Key name/description
- `is_active` - Whether key is active
- `created_at` - Key creation timestamp
- `last_used` - Last usage timestamp
- `expires_at` - Optional expiration timestamp

#### `api_requests`
- `id` - Primary key
- `api_key_id` - Foreign key to api_keys table
- `endpoint` - API endpoint accessed
- `method` - HTTP method used
- `ip_address` - Client IP address
- `user_agent` - Client user agent
- `response_code` - HTTP response code
- `response_time_ms` - Response time in milliseconds
- `created_at` - Request timestamp

### Views

#### `active_api_keys`
Shows all active API keys with user information.

#### `api_usage_stats`
Shows usage statistics for each API key.

### Stored Procedures

#### `CreateApiKey(user_id, key_name, key_prefix)`
Creates a new API key for a user.

#### `ValidateApiKey(api_key)`
Validates an API key and returns user information.

#### `LogApiRequest(api_key, endpoint, method, ip_address, user_agent, response_code, response_time)`
Logs an API request for monitoring.

## 🔧 Sample Data

The database comes with sample data:

### Users
- Test User (developer) - test@example.com
- Live User (admin) - live@example.com
- Production User (user) - prod@example.com
- Demo User (user) - demo@example.com

### API Keys
- `sk_test_1234567890abcdef` - Test API Key
- `sk_live_abcdef1234567890` - Live API Key
- `sk_prod_9876543210fedcba` - Production API Key
- `sk_demo_abcdef1234567890` - Demo API Key

## 🛠️ Useful Queries

### View All Active API Keys
```sql
SELECT * FROM active_api_keys;
```

### View API Usage Statistics
```sql
SELECT * FROM api_usage_stats;
```

### Create New API Key
```sql
CALL CreateApiKey(1, 'New Test Key', 'sk_');
```

### Validate API Key
```sql
CALL ValidateApiKey('sk_test_1234567890abcdef');
```

### View Recent API Requests
```sql
SELECT * FROM api_requests ORDER BY created_at DESC LIMIT 10;
```

## 🔒 Security Notes

1. **Change Default Credentials**: Update the default MySQL credentials
2. **Restrict Database Access**: Only allow necessary database permissions
3. **Regular Backups**: Set up regular database backups
4. **Monitor Usage**: Use the logging features to monitor API usage
5. **Key Rotation**: Regularly rotate API keys for security

## 🚨 Troubleshooting

### Connection Issues
- Ensure MySQL service is running
- Check database credentials in `config.php`
- Verify database name exists

### Import Issues
- Check file encoding (should be UTF-8)
- Ensure you have sufficient privileges
- Try importing sections separately if needed

### Performance Issues
- Add indexes for frequently queried columns
- Monitor query performance
- Consider database optimization

## 🎉 Success!

Once setup is complete, your API will use a real MySQL database with:
- ✅ Proper data persistence
- ✅ User management
- ✅ API key management
- ✅ Request logging
- ✅ Usage statistics
- ✅ Scalable architecture

Your API authentication system is now production-ready! 🚀 