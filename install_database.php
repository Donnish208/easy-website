<?php
// Database installer script
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Installer</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .warning { background: #fff3cd; border: 1px solid #ffeaa7; color: #856404; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
        code { background: #f8f9fa; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
        h1 { color: #333; text-align: center; }
        .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px; text-align: center; }
        .btn:hover { background: #0056b3; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #1e7e34; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🗄️ Database Installer</h1>
        
        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['install'])) {
            // Database installation logic
            $host = $_POST['host'] ?? 'localhost';
            $username = $_POST['username'] ?? 'root';
            $password = $_POST['password'] ?? '';
            $database = $_POST['database'] ?? 'welfare_system';
            
            try {
                // Connect to MySQL
                $pdo = new PDO("mysql:host=$host", $username, $password);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                // Create database
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo->exec("USE `$database`");
                
                // Read SQL file - try multiple possible locations
                $sql_files = [
                    'database/schema.sql',
                    'database/welfare_system_complete.sql',
                    'schema.sql'
                ];

                $sql_file = null;
                $sql = null;

                foreach ($sql_files as $file) {
                    if (file_exists($file)) {
                        $sql_file = $file;
                        $sql = file_get_contents($file);
                        break;
                    }
                }

                if ($sql_file && $sql) {
                    
                    // Execute SQL
                    $pdo->exec($sql);
                    
                    echo '<div class="success">';
                    echo '<h3>✅ Database Installed Successfully!</h3>';
                    echo '<p>The welfare system database has been created and populated.</p>';
                    echo '<p><strong>Database:</strong> ' . htmlspecialchars($database) . '</p>';
                    echo '<p><strong>Host:</strong> ' . htmlspecialchars($host) . '</p>';
                    echo '</div>';
                    
                    echo '<div class="info">';
                    echo '<h4>🎯 Next Steps:</h4>';
                    echo '<ol>';
                    echo '<li>Test the welfare pages with correct URLs (2 welfare, not 3)</li>';
                    echo '<li>Use: <code>http://localhost/welfare/welfare/register_simple.php</code></li>';
                    echo '<li>Use: <code>http://localhost/welfare/welfare/test.php</code></li>';
                    echo '<li>Login to main system: <code>http://localhost/welfare</code></li>';
                    echo '</ol>';
                    echo '</div>';
                    
                } else {
                    echo '<div class="error">';
                    echo '<h3>❌ SQL File Not Found</h3>';
                    echo '<p>Could not find: <code>' . $sql_file . '</code></p>';
                    echo '<p>Make sure the database folder exists with the SQL file.</p>';
                    echo '</div>';
                }
                
            } catch (PDOException $e) {
                echo '<div class="error">';
                echo '<h3>❌ Database Error</h3>';
                echo '<p>Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
                echo '</div>';
            }
        } else {
        ?>
        
        <div class="warning">
            <h3>⚠️ Database Setup Required</h3>
            <p>The welfare system requires a database to function. This installer will:</p>
            <ul>
                <li>Create the <code>welfare_system</code> database</li>
                <li>Import all tables and sample data</li>
                <li>Set up the complete system</li>
            </ul>
        </div>
        
        <div class="info">
            <h4>📋 Before Installing:</h4>
            <ul>
                <li>Make sure XAMPP MySQL is running</li>
                <li>Ensure you have the correct database credentials</li>
                <li>The SQL file should be in: <code>database/welfare_system_complete.sql</code></li>
            </ul>
        </div>
        
        <form method="POST">
            <h3>Database Configuration:</h3>
            <table style="width: 100%; margin: 20px 0;">
                <tr>
                    <td style="padding: 10px;"><strong>Host:</strong></td>
                    <td style="padding: 10px;"><input type="text" name="host" value="localhost" style="width: 200px; padding: 5px;"></td>
                </tr>
                <tr>
                    <td style="padding: 10px;"><strong>Username:</strong></td>
                    <td style="padding: 10px;"><input type="text" name="username" value="root" style="width: 200px; padding: 5px;"></td>
                </tr>
                <tr>
                    <td style="padding: 10px;"><strong>Password:</strong></td>
                    <td style="padding: 10px;"><input type="password" name="password" value="" style="width: 200px; padding: 5px;"></td>
                </tr>
                <tr>
                    <td style="padding: 10px;"><strong>Database Name:</strong></td>
                    <td style="padding: 10px;"><input type="text" name="database" value="welfare_system" style="width: 200px; padding: 5px;"></td>
                </tr>
            </table>
            
            <div style="text-align: center; margin: 30px 0;">
                <button type="submit" name="install" class="btn btn-success" style="font-size: 16px; padding: 15px 30px;">
                    🚀 Install Database
                </button>
            </div>
        </form>
        
        <?php } ?>
        
        <div class="warning">
            <h4>🔗 After Database Installation, Test These URLs:</h4>
            <ul>
                <li><a href="welfare/welfare/simple_test.php" target="_blank">Simple Test</a> - <code>welfare/welfare/simple_test.php</code></li>
                <li><a href="welfare/welfare/register_simple.php" target="_blank">Simple Register</a> - <code>welfare/welfare/register_simple.php</code></li>
                <li><a href="welfare/welfare/test.php" target="_blank">Welfare Test</a> - <code>welfare/welfare/test.php</code></li>
                <li><a href="debug.php" target="_blank">Debug Script</a> - <code>debug.php</code></li>
            </ul>
            <p><strong>Remember:</strong> Use only 2 "welfare" in URLs, not 3!</p>
        </div>
        
        <div style="text-align: center; margin-top: 30px;">
            <a href="index.php" class="btn">← Back to Main Dashboard</a>
        </div>
    </div>
</body>
</html>
