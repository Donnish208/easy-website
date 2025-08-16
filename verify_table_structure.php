<?php
try {
    $pdo = new PDO('mysql:host=localhost;dbname=welfare_system', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get all columns from members table
    $stmt = $pdo->prepare('DESCRIBE members');
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "All columns in members table:\n";
    foreach($columns as $i => $column) {
        echo ($i + 1) . ". " . $column['Field'] . " - " . $column['Type'] . "\n";
    }
    
    // Check if all required columns exist
    $required_columns = [
        'uuid', 'member_number', 'first_name', 'last_name', 'middle_name', 'ghana_card_number',
        'date_of_birth', 'gender', 'marital_status', 'email', 'phone',
        'address', 'city', 'state', 'postal_code', 'occupation', 'employer',
        'monthly_income', 'emergency_contact_name', 'emergency_contact_phone',
        'emergency_contact_relationship', 'emergency_contact_name_2', 'emergency_contact_phone_2',
        'emergency_contact_relationship_2', 'membership_status', 'membership_date',
        'membership_class', 'monthly_dues', 'notes', 'position', 'benefits_claimed', 
        'benefit_description', 'date_of_entry', 'passport_picture', 'member_signature', 
        'chairman_signature', 'created_by'
    ];
    
    $existing_columns = array_column($columns, 'Field');
    $missing_columns = [];
    
    foreach($required_columns as $col) {
        if (!in_array($col, $existing_columns)) {
            $missing_columns[] = $col;
        }
    }
    
    if (empty($missing_columns)) {
        echo "\n✅ All required columns exist in the table.\n";
    } else {
        echo "\n❌ Missing columns:\n";
        foreach($missing_columns as $col) {
            echo "- $col\n";
        }
    }
    
} catch(Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>