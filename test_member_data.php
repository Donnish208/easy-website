<?php
require_once 'config/database.php';

// Check member data
$stmt = $db->prepare('SELECT id, member_number, first_name, last_name, membership_date, monthly_dues FROM members WHERE member_number = ?');
$stmt->execute(['WM000035']);
$member = $stmt->fetch(PDO::FETCH_ASSOC);

if ($member) {
    echo "Member found:\n";
    print_r($member);
    
    // Check transactions for this member
    $stmt2 = $db->prepare('SELECT transaction_date, category, description, amount, status FROM financial_transactions WHERE member_id = ? AND transaction_type = "income" ORDER BY transaction_date');
    $stmt2->execute([$member['id']]);
    $transactions = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    
    echo "\nTransactions:\n";
    print_r($transactions);
    
    // Calculate months since joining
    $membership_date = new DateTime($member['membership_date']);
    $current_date = new DateTime();
    $months_since_joining = $membership_date->diff($current_date)->m + ($membership_date->diff($current_date)->y * 12) + 1;
    
    echo "\nCalculated months since joining: " . $months_since_joining . "\n";
    
    // Count dues payments
    $dues_count = 0;
    foreach ($transactions as $transaction) {
        if (stripos($transaction['category'], 'dues') !== false || 
            stripos($transaction['description'], 'dues') !== false ||
            stripos($transaction['category'], 'membership') !== false ||
            stripos($transaction['description'], 'membership') !== false ||
            $transaction['category'] === 'Dues' ||
            $transaction['category'] === 'Member Contribution') {
            $dues_count++;
        }
    }
    
    echo "Dues payments found: " . $dues_count . "\n";
    echo "Months owing: " . ($months_since_joining - $dues_count) . "\n";
    echo "Amount owing: ₵" . (($months_since_joining - $dues_count) * $member['monthly_dues']) . "\n";
    
} else {
    echo "Member WM000035 not found\n";
}
?>