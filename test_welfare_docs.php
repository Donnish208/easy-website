<?php
/**
 * Test script for welfare documents functionality
 */

// Start session
session_start();

// Auto-login for development
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['role'] = 'admin';
    $_SESSION['username'] = 'admin';
}

// Include database
require_once 'config/database.php';

echo "<h1>Welfare Documents Test</h1>";

// Test 1: Database connection
echo "<h2>1. Database Connection Test</h2>";
if ($db) {
    echo "✅ Database connection successful<br>";
} else {
    echo "❌ Database connection failed<br>";
    exit;
}

// Test 2: Check if members table exists and has data
echo "<h2>2. Members Table Test</h2>";
try {
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM members WHERE membership_status = 'active'");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "✅ Members table exists. Active members: " . $result['count'] . "<br>";
} catch (PDOException $e) {
    echo "❌ Members table error: " . $e->getMessage() . "<br>";
}

// Test 3: Create member_documents table
echo "<h2>3. Member Documents Table Test</h2>";
try {
    $db->exec("CREATE TABLE IF NOT EXISTS member_documents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        uuid VARCHAR(36) UNIQUE NOT NULL,
        member_uuid VARCHAR(36) NOT NULL,
        document_name VARCHAR(255) NOT NULL,
        document_type VARCHAR(100) NOT NULL,
        file_path VARCHAR(500) NOT NULL,
        file_size INT,
        mime_type VARCHAR(100),
        uploaded_by INT,
        upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        status ENUM('active', 'deleted') DEFAULT 'active',
        INDEX idx_member_uuid (member_uuid),
        INDEX idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "✅ Member documents table created/verified<br>";
} catch (PDOException $e) {
    echo "❌ Member documents table error: " . $e->getMessage() . "<br>";
}

// Test 4: Check welfare documents query
echo "<h2>4. Welfare Documents Query Test</h2>";
try {
    $stmt = $db->prepare("
        SELECT md.*, 
               CONCAT(m.first_name, ' ', m.last_name) as member_name,
               m.member_number,
               md.id
        FROM member_documents md
        LEFT JOIN members m ON md.member_uuid = m.uuid
        WHERE md.uuid LIKE 'welfare_%' AND md.status = 'active'
        ORDER BY md.upload_date DESC
    ");
    $stmt->execute();
    $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "✅ Welfare documents query successful. Found: " . count($documents) . " documents<br>";
} catch (PDOException $e) {
    echo "❌ Welfare documents query error: " . $e->getMessage() . "<br>";
}

// Test 5: Check upload directory
echo "<h2>5. Upload Directory Test</h2>";
$upload_dir = 'uploads/welfare_documents/';
if (is_dir($upload_dir)) {
    echo "✅ Upload directory exists: " . $upload_dir . "<br>";
    if (is_writable($upload_dir)) {
        echo "✅ Upload directory is writable<br>";
    } else {
        echo "❌ Upload directory is not writable<br>";
    }
} else {
    echo "❌ Upload directory does not exist: " . $upload_dir . "<br>";
}

echo "<h2>Test Complete</h2>";
echo "<p><a href='members/welfare_documents.php'>Go to Welfare Documents Page</a></p>";
?>