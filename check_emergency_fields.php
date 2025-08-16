<?php
try {
    $pdo = new PDO('mysql:host=localhost;dbname=welfare_system', 'root', '');
    $stmt = $pdo->prepare('DESCRIBE members');
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Current emergency contact fields in members table:\n";
    foreach($columns as $column) {
        if(strpos($column['Field'], 'emergency') !== false) {
            echo $column['Field'] . ' - ' . $column['Type'] . "\n";
        }
    }
    
    // Check if we need to add second emergency contact fields
    $hasSecondContact = false;
    foreach($columns as $column) {
        if($column['Field'] === 'emergency_contact_name_2') {
            $hasSecondContact = true;
            break;
        }
    }
    
    if (!$hasSecondContact) {
        echo "\nAdding second emergency contact fields...\n";
        
        $alterQueries = [
            "ALTER TABLE members ADD COLUMN emergency_contact_name_2 VARCHAR(100) DEFAULT NULL AFTER emergency_contact_relationship",
            "ALTER TABLE members ADD COLUMN emergency_contact_phone_2 VARCHAR(20) DEFAULT NULL AFTER emergency_contact_name_2",
            "ALTER TABLE members ADD COLUMN emergency_contact_relationship_2 VARCHAR(50) DEFAULT NULL AFTER emergency_contact_phone_2"
        ];
        
        foreach($alterQueries as $query) {
            $pdo->exec($query);
            echo "Executed: $query\n";
        }
        
        echo "Second emergency contact fields added successfully!\n";
    } else {
        echo "\nSecond emergency contact fields already exist.\n";
    }
    
} catch(Exception $e) {
    echo 'Error: ' . $e->getMessage();
}
?>