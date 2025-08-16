<?php
/**
 * Test script to verify debtors functionality
 */

include_once 'config/database.php';

echo "<h2>Debtors Functionality Test</h2>\n";

// Include the generateDebtorsList function
include_once 'financial/payments.php';

try {
    // Test 1: Check available years with dues payments
    echo "<h3>1. Available Years with Dues Payments</h3>\n";
    $stmt = $db->prepare("
        SELECT DISTINCT YEAR(transaction_date) as year, COUNT(*) as count
        FROM financial_transactions 
        WHERE transaction_type = 'income' 
        AND (
            LOWER(category) LIKE '%dues%' 
            OR LOWER(description) LIKE '%dues%'
            OR LOWER(category) LIKE '%membership%'
            OR category = 'Dues'
        )
        AND status = 'completed'
        GROUP BY YEAR(transaction_date)
        ORDER BY year DESC
    ");
    $stmt->execute();
    $years = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($years as $year_data) {
        echo "Year: {$year_data['year']} - {$year_data['count']} dues payments<br>\n";
    }
    
    // Test 2: Test debtors for a specific year
    if (!empty($years)) {
        $test_year = $years[0]['year']; // Use the most recent year
        echo "<h3>2. Testing Debtors for Year: $test_year</h3>\n";
        
        $debtors = generateDebtorsList($db, '', $test_year);
        
        echo "Found " . count($debtors) . " members owing for year $test_year:<br>\n";
        
        if (!empty($debtors)) {
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
            echo "<tr><th>Member</th><th>Expected Months</th><th>Paid Months</th><th>Owing Months</th><th>Amount Owing</th></tr>\n";
            
            foreach (array_slice($debtors, 0, 10) as $debtor) { // Show first 10
                echo "<tr>";
                echo "<td>{$debtor['member_name']}</td>";
                echo "<td>{$debtor['expected_months_for_year']}</td>";
                echo "<td>{$debtor['dues_payments_made']}</td>";
                echo "<td>{$debtor['months_owing_for_year']}</td>";
                echo "<td>₵" . number_format($debtor['amount_owing'], 2) . "</td>";
                echo "</tr>\n";
            }
            echo "</table>\n";
        }
    }
    
    // Test 3: Check member joining dates
    echo "<h3>3. Sample Member Joining Dates</h3>\n";
    $stmt = $db->prepare("
        SELECT CONCAT(first_name, ' ', last_name) as name, 
               membership_date, 
               YEAR(membership_date) as join_year,
               monthly_dues
        FROM members 
        WHERE membership_status = 'active' 
        ORDER BY membership_date DESC 
        LIMIT 10
    ");
    $stmt->execute();
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($members as $member) {
        echo "{$member['name']} - Joined: {$member['membership_date']} (Year: {$member['join_year']}) - Monthly Dues: ₵{$member['monthly_dues']}<br>\n";
    }
    
} catch (PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>\n";
}

echo "<br><strong>Instructions:</strong><br>\n";
echo "1. Go to: <a href='financial/payments.php?tab=debtors' target='_blank'>Debtors Page</a><br>\n";
echo "2. Select a year from the dropdown<br>\n";
echo "3. Click 'Search' to see only members owing for that year<br>\n";
echo "<br>⚠️ <strong>Delete this test file after use!</strong><br>\n";
?>