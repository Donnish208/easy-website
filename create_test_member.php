<?php
/**
 * Create test member for welfare documents testing
 */

require_once 'config/database.php';

// Create a test member if none exists
try {
    // Check if we have any active members
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM members WHERE membership_status = 'active'");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['count'] == 0) {
        echo "No active members found. Creating test member...<br>";
        
        // Generate UUID
        function generateUUID() {
            return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                mt_rand(0, 0xffff), mt_rand(0, 0xffff),
                mt_rand(0, 0xffff),
                mt_rand(0, 0x0fff) | 0x4000,
                mt_rand(0, 0x3fff) | 0x8000,
                mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
            );
        }
        
        // Insert test member
        $stmt = $db->prepare("
            INSERT INTO members (
                uuid, member_number, first_name, last_name, gender, 
                date_of_birth, email, phone, membership_status, 
                membership_class, membership_date, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            generateUUID(),
            'TEST001',
            'John',
            'Doe',
            'male',
            '1985-05-15',
            'john.doe@test.com',
            '0244123456',
            'active',
            'regular',
            date('Y-m-d'),
            1
        ]);
        
        echo "✅ Test member created successfully!<br>";
    } else {
        echo "✅ Found " . $result['count'] . " active members<br>";
    }
    
    // List all active members
    $stmt = $db->prepare("SELECT uuid, member_number, first_name, last_name FROM members WHERE membership_status = 'active'");
    $stmt->execute();
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Active Members:</h3>";
    foreach ($members as $member) {
        echo "- " . $member['first_name'] . " " . $member['last_name'] . " (" . $member['member_number'] . ")<br>";
    }
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

echo "<p><a href='members/welfare_documents.php'>Go to Welfare Documents Page</a></p>";
?>