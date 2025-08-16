<?php
/**
 * Test script to check signature columns and member data
 */

include_once 'config/database.php';

try {
    // Check if signature columns exist
    echo "<h2>Testing Signature Columns</h2>";
    
    // Add columns if they don't exist
    try {
        $db->exec("ALTER TABLE members ADD COLUMN member_signature VARCHAR(255) DEFAULT NULL");
        echo "✅ Added member_signature column<br>";
    } catch (PDOException $e) {
        echo "ℹ️ member_signature column already exists<br>";
    }
    
    try {
        $db->exec("ALTER TABLE members ADD COLUMN chairman_signature VARCHAR(255) DEFAULT NULL");
        echo "✅ Added chairman_signature column<br>";
    } catch (PDOException $e) {
        echo "ℹ️ chairman_signature column already exists<br>";
    }
    
    // Check table structure
    echo "<h3>Current Members Table Structure:</h3>";
    $stmt = $db->query("DESCRIBE members");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Default']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Test specific member
    echo "<h3>Testing Member: 869cd41f-2a7b-4fbf-a32c-90e7979d5f60</h3>";
    $stmt = $db->prepare("
        SELECT id, uuid, first_name, last_name, member_signature, chairman_signature 
        FROM members 
        WHERE uuid = ?
    ");
    $stmt->execute(['869cd41f-2a7b-4fbf-a32c-90e7979d5f60']);
    $member = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($member) {
        echo "✅ Member found: " . htmlspecialchars($member['first_name'] . ' ' . $member['last_name']) . "<br>";
        echo "Member signature: " . ($member['member_signature'] ? htmlspecialchars($member['member_signature']) : 'Not set') . "<br>";
        echo "Chairman signature: " . ($member['chairman_signature'] ? htmlspecialchars($member['chairman_signature']) : 'Not set') . "<br>";
        
        // Check if signature files exist
        if ($member['member_signature']) {
            $member_sig_path = $member['member_signature'];
            if (file_exists($member_sig_path)) {
                echo "✅ Member signature file exists: " . htmlspecialchars($member_sig_path) . "<br>";
            } else {
                echo "❌ Member signature file missing: " . htmlspecialchars($member_sig_path) . "<br>";
            }
        }
        
        if ($member['chairman_signature']) {
            $chairman_sig_path = $member['chairman_signature'];
            if (file_exists($chairman_sig_path)) {
                echo "✅ Chairman signature file exists: " . htmlspecialchars($chairman_sig_path) . "<br>";
            } else {
                echo "❌ Chairman signature file missing: " . htmlspecialchars($chairman_sig_path) . "<br>";
            }
        }
    } else {
        echo "❌ Member not found with UUID: 869cd41f-2a7b-4fbf-a32c-90e7979d5f60<br>";
        
        // Show available members
        echo "<h4>Available Members (first 5):</h4>";
        $stmt = $db->query("SELECT uuid, first_name, last_name FROM members LIMIT 5");
        $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($members as $m) {
            echo "- " . htmlspecialchars($m['first_name'] . ' ' . $m['last_name']) . " (UUID: " . htmlspecialchars($m['uuid']) . ")<br>";
        }
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . htmlspecialchars($e->getMessage()) . "<br>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
table { margin: 10px 0; }
th, td { padding: 8px; text-align: left; }
th { background-color: #f2f2f2; }
</style>