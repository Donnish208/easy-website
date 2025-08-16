<?php
try {
    $pdo = new PDO("mysql:host=localhost", "root", "");
    echo "MySQL connection: OK<br>";
    
    // Check if database exists
    $stmt = $pdo->query("SHOW DATABASES LIKE 'welfare_system'");
    if ($stmt->rowCount() > 0) {
        echo "Database 'welfare_system': EXISTS<br>";
        
        // Try to connect to the specific database
        $pdo = new PDO("mysql:host=localhost;dbname=welfare_system", "root", "");
        echo "Connection to welfare_system: OK<br>";
        
        // Check if users table exists
        $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
        if ($stmt->rowCount() > 0) {
            echo "Users table: EXISTS<br>";
        } else {
            echo "Users table: NOT FOUND<br>";
        }
    } else {
        echo "Database 'welfare_system': NOT FOUND<br>";
        echo "Please create the database first!<br>";
    }
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage() . "<br>";
}
?>