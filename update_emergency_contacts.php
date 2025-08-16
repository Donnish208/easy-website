<?php
/**
 * Update Members Table for Two Emergency Contacts
 * This script adds the necessary columns for a second emergency contact
 */

try {
    $pdo = new PDO('mysql:host=localhost;dbname=welfare_system', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Checking current emergency contact fields in members table...\n";
    
    // Check current columns
    $stmt = $pdo->prepare('DESCRIBE members');
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $existingFields = [];
    foreach($columns as $column) {
        if(strpos($column['Field'], 'emergency') !== false) {
            $existingFields[] = $column['Field'];
            echo "Found: " . $column['Field'] . " - " . $column['Type'] . "\n";
        }
    }
    
    // Check if we need to add second emergency contact fields
    $needsUpdate = false;
    $fieldsToAdd = [
        'emergency_contact_name_2' => 'VARCHAR(100) DEFAULT NULL',
        'emergency_contact_phone_2' => 'VARCHAR(20) DEFAULT NULL', 
        'emergency_contact_relationship_2' => 'VARCHAR(50) DEFAULT NULL'
    ];
    
    foreach($fieldsToAdd as $field => $definition) {
        if(!in_array($field, $existingFields)) {
            $needsUpdate = true;
            echo "Missing field: $field\n";
        }
    }
    
    if ($needsUpdate) {
        echo "\nAdding second emergency contact fields...\n";
        
        // Add the new columns
        foreach($fieldsToAdd as $field => $definition) {
            if(!in_array($field, $existingFields)) {
                $sql = "ALTER TABLE members ADD COLUMN $field $definition AFTER emergency_contact_relationship";
                $pdo->exec($sql);
                echo "Added: $field\n";
            }
        }
        
        echo "\n✅ Second emergency contact fields added successfully!\n";
        echo "\nUpdated emergency contact fields:\n";
        
        // Show updated fields
        $stmt = $pdo->prepare('DESCRIBE members');
        $stmt->execute();
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach($columns as $column) {
            if(strpos($column['Field'], 'emergency') !== false) {
                echo "- " . $column['Field'] . " (" . $column['Type'] . ")\n";
            }
        }
        
    } else {
        echo "\n✅ All emergency contact fields already exist. No update needed.\n";
    }
    
    echo "\n🎉 Database is ready for two emergency contacts!\n";
    echo "\nYou can now register members with up to 2 emergency contacts:\n";
    echo "- Primary Emergency Contact (required)\n";
    echo "- Secondary Emergency Contact (optional)\n";
    
} catch(Exception $e) {
    echo '❌ Error: ' . $e->getMessage() . "\n";
    echo "\nPlease make sure:\n";
    echo "1. XAMPP MySQL is running\n";
    echo "2. The welfare_system database exists\n";
    echo "3. You have the correct database credentials\n";
}
?>