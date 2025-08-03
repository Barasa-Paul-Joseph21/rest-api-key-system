<?php
/**
 * Database Setup Script
 * Choose between simulated database and real MySQL database
 */

echo "🔐 API Authentication System - Database Setup\n";
echo "==============================================\n\n";

echo "Choose your database setup:\n";
echo "1. Use Simulated Database (current - no MySQL required)\n";
echo "2. Use Real MySQL Database (requires phpMyAdmin setup)\n";
echo "3. Test MySQL Connection\n";
echo "4. Exit\n\n";

$choice = readline("Enter your choice (1-4): ");

switch ($choice) {
    case '1':
        echo "\n✅ Using Simulated Database\n";
        echo "The system will use the simulated database in api/database.php\n";
        echo "No MySQL setup required.\n";
        break;
        
    case '2':
        echo "\n🔧 Setting up Real MySQL Database\n";
        echo "Please follow these steps:\n\n";
        
        echo "1. Open phpMyAdmin in your browser\n";
        echo "2. Create a new database called 'api_auth_system'\n";
        echo "3. Import the database_setup.sql file\n";
        echo "4. Update api/config.php with your database credentials\n\n";
        
        echo "Would you like to update the API to use the real database? (y/n): ";
        $update = readline();
        
        if (strtolower($update) === 'y') {
            // Create a backup of the current index.php
            copy('api/index.php', 'api/index.php.backup');
            
            // Update index.php to use RealDatabase
            $indexContent = file_get_contents('api/index.php');
            $indexContent = str_replace(
                "require_once 'database.php';",
                "require_once 'RealDatabase.php';",
                $indexContent
            );
            $indexContent = str_replace(
                '$db = new ApiKeyDatabase();',
                '$db = new RealDatabase();',
                $indexContent
            );
            file_put_contents('api/index.php', $indexContent);
            
            echo "\n✅ API updated to use Real MySQL Database!\n";
            echo "Backup saved as api/index.php.backup\n";
        }
        break;
        
    case '3':
        echo "\n🧪 Testing MySQL Connection\n";
        testMySQLConnection();
        break;
        
    case '4':
        echo "\n👋 Goodbye!\n";
        exit;
        
    default:
        echo "\n❌ Invalid choice. Please try again.\n";
        break;
}

function testMySQLConnection() {
    require_once 'api/config.php';
    
    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        
        echo "✅ MySQL connection successful!\n";
        
        // Test if tables exist
        $tables = ['users', 'api_keys', 'api_requests'];
        foreach ($tables as $table) {
            $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
            if ($stmt->rowCount() > 0) {
                echo "✅ Table '$table' exists\n";
            } else {
                echo "❌ Table '$table' missing - please import database_setup.sql\n";
            }
        }
        
        // Test sample data
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
        $result = $stmt->fetch();
        echo "📊 Users in database: " . $result['count'] . "\n";
        
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM api_keys");
        $result = $stmt->fetch();
        echo "🔑 API keys in database: " . $result['count'] . "\n";
        
    } catch (PDOException $e) {
        echo "❌ MySQL connection failed: " . $e->getMessage() . "\n";
        echo "\nPlease check:\n";
        echo "1. MySQL server is running\n";
        echo "2. Database 'api_auth_system' exists\n";
        echo "3. Credentials in api/config.php are correct\n";
    }
}

echo "\n📋 Next Steps:\n";
echo "1. If using simulated database: Run 'php simple_test.php' to test\n";
echo "2. If using real database: Import database_setup.sql in phpMyAdmin\n";
echo "3. Test the API with your web interface\n";
echo "\n🎉 Setup complete!\n"; 