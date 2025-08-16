<?php
/**
 * Script to check if user exists and create if needed
 */

include_once 'config/database.php';

try {
    // User details
    $username = 'Donn';
    $password = 'donnish123';
    $email = 'donn@welfare.com';
    $role = 'admin';
    $first_name = 'Donn';
    $last_name = 'User';
    
    // Check if user already exists
    $stmt = $db->prepare("SELECT id, username, email, role FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    $existingUser = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existingUser) {
        echo "✅ User already exists!\n";
        echo "ID: " . $existingUser['id'] . "\n";
        echo "Username: " . $existingUser['username'] . "\n";
        echo "Email: " . $existingUser['email'] . "\n";
        echo "Role: " . $existingUser['role'] . "\n";
        echo "\nYou can log in with:\n";
        echo "Username: $username\n";
        echo "Password: $password\n";
    } else {
        echo "❌ User does not exist. Creating user...\n\n";
        
        // Generate UUID and hash password
        $uuid = generateUUID();
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert new user
        $stmt = $db->prepare("
            INSERT INTO users (
                uuid, username, email, password_hash, role, 
                first_name, last_name, status, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'active', NOW(), NOW())
        ");
        
        $result = $stmt->execute([
            $uuid,
            $username,
            $email,
            $password_hash,
            $role,
            $first_name,
            $last_name
        ]);
        
        if ($result) {
            echo "✅ User created successfully!\n";
            echo "Username: $username\n";
            echo "Password: $password\n";
            echo "Email: $email\n";
            echo "Role: $role\n";
            echo "\nYou can now log in with these credentials.\n";
        } else {
            echo "❌ Failed to create user.\n";
        }
    }
    
    echo "\n⚠️  Remember to delete this script after use for security!\n";
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>