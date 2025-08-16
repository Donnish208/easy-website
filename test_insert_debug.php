<?php
// Test the actual INSERT query with the exact same structure as the registration form

try {
    $pdo = new PDO('mysql:host=localhost;dbname=welfare_system', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Simulate form data
    $form_first_name = 'Test';
    $form_last_name = 'User';
    $form_middle_name = '';
    $form_ghana_card_number = '';
    $form_date_of_birth = '';
    $form_gender = '';
    $form_marital_status = '';
    $form_email = '';
    $form_phone = '';
    $form_address = '';
    $form_city = '';
    $form_state = '';
    $form_postal_code = '';
    $form_occupation = '';
    $form_employer = '';
    $form_monthly_income = 0;
    $form_emergency_contact_name = 'Emergency Contact';
    $form_emergency_contact_phone = '123456789';
    $form_emergency_contact_relationship = 'Friend';
    $form_emergency_contact_name_2 = '';
    $form_emergency_contact_phone_2 = '';
    $form_emergency_contact_relationship_2 = '';
    $form_membership_class = '';
    $form_monthly_dues = 50.00;
    $form_notes = '';
    $form_position = '';
    $form_benefits_claimed = '';
    $form_benefit_description = '';
    $form_date_of_entry = '';
    $passport_picture_path = null;
    $member_signature_path = null;
    $chairman_signature_path = null;
    $member_number = 'TEST' . time();
    
    $_SESSION['user_id'] = 1;
    
    function generateUUID() {
        return 'test-uuid-' . uniqid();
    }
    
    $stmt = $pdo->prepare("
    INSERT INTO members (
        uuid, member_number, first_name, last_name, middle_name, ghana_card_number,
        date_of_birth, gender, marital_status, email, phone,
        address, city, state, postal_code, occupation, employer,
        monthly_income, emergency_contact_name, emergency_contact_phone,
        emergency_contact_relationship, emergency_contact_name_2, emergency_contact_phone_2,
        emergency_contact_relationship_2, membership_status, membership_date,
        membership_class, monthly_dues, notes, position, benefits_claimed, benefit_description, date_of_entry, passport_picture, member_signature, chairman_signature, created_by
    ) VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
        'active', CURDATE(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
    )
    ");
    
    echo "Attempting to execute INSERT with 35 parameters...\n";
    
    $result = $stmt->execute([
        generateUUID(),
        $member_number,
        $form_first_name,
        $form_last_name,
        $form_middle_name,
        $form_ghana_card_number ?: null,
        $form_date_of_birth ?: null,
        $form_gender ?: null,
        $form_marital_status ?: null,
        $form_email ?: null,
        $form_phone ?: null,
        $form_address ?: null,
        $form_city ?: null,
        $form_state ?: null,
        $form_postal_code ?: null,
        $form_occupation ?: null,
        $form_employer ?: null,
        $form_monthly_income > 0 ? $form_monthly_income : null,
        $form_emergency_contact_name ?: null,
        $form_emergency_contact_phone ?: null,
        $form_emergency_contact_relationship ?: null,
        $form_emergency_contact_name_2 ?: null,
        $form_emergency_contact_phone_2 ?: null,
        $form_emergency_contact_relationship_2 ?: null,
        $form_membership_class ?: null,
        $form_monthly_dues ?: 50.00,
        $form_notes ?: null,
        $form_position ?: null,
        $form_benefits_claimed ?: null,
        $form_benefit_description ?: null,
        $form_date_of_entry ?: null,
        $passport_picture_path,
        $member_signature_path,
        $chairman_signature_path,
        $_SESSION['user_id']
    ]);
    
    if ($result) {
        $member_id = $pdo->lastInsertId();
        echo "✅ INSERT successful! Member ID: $member_id\n";
        
        // Clean up test data
        $pdo->prepare("DELETE FROM members WHERE id = ?")->execute([$member_id]);
        echo "Test data cleaned up.\n";
    } else {
        echo "❌ INSERT failed\n";
    }
    
} catch(Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>