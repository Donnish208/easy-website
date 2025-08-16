<?php
require_once 'config/database.php';

// Test with correct membership date
$membership_date = '2024-01-01';
$current_date = '2025-08-03'; // Assuming current date is August 2025

$membership_dt = new DateTime($membership_date);
$current_dt = new DateTime($current_date);

// Calculate months between dates
$interval = $membership_dt->diff($current_dt);
$months_since_joining = ($interval->y * 12) + $interval->m + 1;

echo "Membership date: $membership_date\n";
echo "Current date: $current_date\n";
echo "Months since joining: $months_since_joining\n";

// If member has 1 payment (January 2024)
$months_paid = 1;
$months_owing = $months_since_joining - $months_paid;
$monthly_dues = 10.00;
$amount_owing = $months_owing * $monthly_dues;

echo "Months paid: $months_paid\n";
echo "Months owing: $months_owing\n";
echo "Amount owing: ₵$amount_owing\n";

// Expected results based on your description:
echo "\nExpected results:\n";
echo "Months since joining: 20 months (Jan 2024 to Aug 2025)\n";
echo "Months paid: 1 month (January 2024)\n";
echo "Months owing: 19 months (Feb 2024 to Aug 2025)\n";
echo "Amount owing: ₵190 (19 × ₵10)\n";
?>