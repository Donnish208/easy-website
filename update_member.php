<?php
require_once 'config/database.php';

// Update membership date for WM000035
$stmt = $db->prepare('UPDATE members SET membership_date = ? WHERE member_number = ?');
$result = $stmt->execute(['2024-01-01', 'WM000035']);

if ($result) {
    echo "Updated membership date for WM000035 to 2024-01-01\n";
} else {
    echo "Failed to update membership date\n";
}

// Verify the update
$stmt2 = $db->prepare('SELECT id, member_number, first_name, last_name, membership_date, monthly_dues FROM members WHERE member_number = ?');
$stmt2->execute(['WM000035']);
$member = $stmt2->fetch(PDO::FETCH_ASSOC);

if ($member) {
    echo "Verified member data:\n";
    print_r($member);
} else {
    echo "Member not found after update\n";
}
?>