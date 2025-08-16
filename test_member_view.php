<?php
/**
 * Test Member View - Debug signature display
 */

session_start();

// Auto-login for testing
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['role'] = 'admin';
    $_SESSION['username'] = 'admin';
}

include_once 'config/database.php';

$member_id = $_GET['id'] ?? '869cd41f-2a7b-4fbf-a32c-90e7979d5f60';

echo "<h1>Member View Test</h1>";
echo "<p>Testing member ID: " . htmlspecialchars($member_id) . "</p>";

try {
    // Ensure signature columns exist
    try {
        $db->exec("ALTER TABLE members ADD COLUMN member_signature VARCHAR(255) DEFAULT NULL");
    } catch (PDOException $e) {
        // Column already exists
    }
    
    try {
        $db->exec("ALTER TABLE members ADD COLUMN chairman_signature VARCHAR(255) DEFAULT NULL");
    } catch (PDOException $e) {
        // Column already exists
    }
    
    // Fetch member details
    $stmt = $db->prepare("
        SELECT 
            id, uuid, member_number, first_name, middle_name, last_name,
            CONCAT(first_name, ' ', COALESCE(middle_name, ''), ' ', last_name) as full_name,
            ghana_card_number, date_of_birth, gender, marital_status, email, phone, 
            address, city, state, postal_code, occupation, employer, 
            monthly_income, emergency_contact_name, emergency_contact_phone, 
            emergency_contact_relationship, membership_status, membership_date, 
            membership_class, position, benefits_claimed, benefit_description, 
            date_of_entry, passport_picture, member_signature, chairman_signature, notes, created_at, updated_at
        FROM members 
        WHERE uuid = ?
    ");
    $stmt->execute([$member_id]);
    $member = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$member) {
        echo "<div style='color: red;'>❌ Member not found with UUID: " . htmlspecialchars($member_id) . "</div>";
        
        // Show available members
        echo "<h3>Available Members:</h3>";
        $stmt = $db->query("SELECT uuid, first_name, last_name FROM members ORDER BY first_name LIMIT 10");
        $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($members)) {
            echo "<p>No members found in database.</p>";
        } else {
            echo "<ul>";
            foreach ($members as $m) {
                $test_url = "test_member_view.php?id=" . urlencode($m['uuid']);
                $view_url = "members/view.php?id=" . urlencode($m['uuid']);
                echo "<li>";
                echo htmlspecialchars($m['first_name'] . ' ' . $m['last_name']);
                echo " - <a href='" . $test_url . "'>Test</a>";
                echo " | <a href='" . $view_url . "'>View</a>";
                echo "</li>";
            }
            echo "</ul>";
        }
        exit;
    }
    
    echo "<div style='color: green;'>✅ Member found: " . htmlspecialchars($member['full_name']) . "</div>";
    echo "<p><strong>Member Number:</strong> " . htmlspecialchars($member['member_number']) . "</p>";
    echo "<p><strong>Position:</strong> " . htmlspecialchars($member['position'] ?: 'Not set') . "</p>";
    
    // Test signature display
    echo "<h2>Signature Status:</h2>";
    
    // Member Signature
    echo "<h3>Member Signature:</h3>";
    if (!empty($member['member_signature'])) {
        echo "<p><strong>File Path:</strong> " . htmlspecialchars($member['member_signature']) . "</p>";
        $member_sig_full_path = $member['member_signature'];
        if (file_exists($member_sig_full_path)) {
            echo "<p style='color: green;'>✅ File exists</p>";
            echo "<img src='" . htmlspecialchars($member_sig_full_path) . "' alt='Member Signature' style='max-width: 200px; max-height: 100px; border: 1px solid #ccc; padding: 5px;'>";
        } else {
            echo "<p style='color: red;'>❌ File does not exist at: " . htmlspecialchars($member_sig_full_path) . "</p>";
        }
    } else {
        echo "<p style='color: orange;'>⚠️ No member signature uploaded</p>";
    }
    
    // Chairman Signature
    echo "<h3>Chairman Signature:</h3>";
    if (!empty($member['chairman_signature'])) {
        echo "<p><strong>File Path:</strong> " . htmlspecialchars($member['chairman_signature']) . "</p>";
        $chairman_sig_full_path = $member['chairman_signature'];
        if (file_exists($chairman_sig_full_path)) {
            echo "<p style='color: green;'>✅ File exists</p>";
            echo "<img src='" . htmlspecialchars($chairman_sig_full_path) . "' alt='Chairman Signature' style='max-width: 200px; max-height: 100px; border: 1px solid #ccc; padding: 5px;'>";
        } else {
            echo "<p style='color: red;'>❌ File does not exist at: " . htmlspecialchars($chairman_sig_full_path) . "</p>";
        }
    } else {
        echo "<p style='color: orange;'>⚠️ No chairman signature uploaded</p>";
    }
    
    // Passport Picture
    echo "<h3>Passport Picture:</h3>";
    if (!empty($member['passport_picture'])) {
        echo "<p><strong>File Path:</strong> " . htmlspecialchars($member['passport_picture']) . "</p>";
        $passport_full_path = $member['passport_picture'];
        if (file_exists($passport_full_path)) {
            echo "<p style='color: green;'>✅ File exists</p>";
            echo "<img src='" . htmlspecialchars($passport_full_path) . "' alt='Passport Picture' style='max-width: 150px; max-height: 150px; border: 1px solid #ccc; padding: 5px;'>";
        } else {
            echo "<p style='color: red;'>❌ File does not exist at: " . htmlspecialchars($passport_full_path) . "</p>";
        }
    } else {
        echo "<p style='color: orange;'>⚠️ No passport picture uploaded</p>";
    }
    
    // Links to actual pages
    echo "<h2>Navigation:</h2>";
    $view_url = "members/view.php?id=" . urlencode($member['uuid']);
    $edit_url = "members/edit.php?id=" . urlencode($member['uuid']);
    $register_url = "members/register.php";
    
    echo "<p><a href='" . $view_url . "' target='_blank'>🔗 Open Member View Page</a></p>";
    echo "<p><a href='" . $edit_url . "' target='_blank'>✏️ Open Member Edit Page</a></p>";
    echo "<p><a href='" . $register_url . "' target='_blank'>➕ Register New Member</a></p>";
    
} catch (PDOException $e) {
    echo "<div style='color: red;'>❌ Database Error: " . htmlspecialchars($e->getMessage()) . "</div>";
} catch (Exception $e) {
    echo "<div style='color: red;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</div>";
}
?>

<style>
body { 
    font-family: Arial, sans-serif; 
    margin: 20px; 
    line-height: 1.6; 
}
h1, h2, h3 { 
    color: #333; 
}
p { 
    margin: 10px 0; 
}
a { 
    color: #007cba; 
    text-decoration: none; 
}
a:hover { 
    text-decoration: underline; 
}
img {
    display: block;
    margin: 10px 0;
}
</style>