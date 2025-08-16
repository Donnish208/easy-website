<?php
/**
 * Test script to verify year-based debtors functionality
 */

include_once 'config/database.php';

echo "<h2>Year-Based Debtors Test</h2>\n";

// Include the generateDebtorsList function
include_once 'financial/payments.php';

try {
    $test_year = '2024';
    
    echo "<h3>Testing Debtors for Year: $test_year</h3>\n";
    
    // Test the generateDebtorsList function with year only
    $debtors = generateDebtorsList($db, '', $test_year);
    
    echo "<p><strong>Results for year $test_year:</strong></p>\n";
    echo "<p>Found " . count($debtors) . " members owing for year $test_year</p>\n";
    
    if (!empty($debtors)) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%; font-size: 12px;'>\n";
        echo "<tr style='background: #f0f0f0;'>";
        echo "<th>Member Name</th>";
        echo "<th>Membership Since</th>";
        echo "<th>Expected Months<br>(Red Circle)</th>";
        echo "<th>Months Paid<br>(Yellow Circle)</th>";
        echo "<th>Months Owing<br>(Blue Circle)</th>";
        echo "<th>Amount Owing</th>";
        echo "<th>Monthly Dues</th>";
        echo "</tr>\n";
        
        foreach (array_slice($debtors, 0, 10) as $debtor) { // Show first 10
            echo "<tr>";
            echo "<td>{$debtor['member_name']}</td>";
            echo "<td>" . date('Y', strtotime($debtor['membership_date'])) . "</td>";
            echo "<td style='text-align: center; background: #ffebee; color: #c62828;'><strong>{$debtor['expected_months_for_year']}</strong></td>";
            echo "<td style='text-align: center; background: #fff3e0; color: #ef6c00;'><strong>{$debtor['dues_payments_made']}</strong></td>";
            echo "<td style='text-align: center; background: #e3f2fd; color: #1565c0;'><strong>{$debtor['months_owing_for_year']}</strong></td>";
            echo "<td style='text-align: right;'>₵" . number_format($debtor['amount_owing'], 2) . "</td>";
            echo "<td style='text-align: right;'>₵" . number_format($debtor['monthly_dues'], 2) . "</td>";
            echo "</tr>\n";
        }
        echo "</table>\n";
        
        // Verify the calculations
        echo "<h4>Calculation Verification:</h4>\n";
        $first_debtor = $debtors[0];
        echo "<p><strong>Example: {$first_debtor['member_name']}</strong></p>\n";
        echo "<ul>\n";
        echo "<li>Expected months for $test_year: <span style='color: #c62828;'><strong>12 months</strong></span> (always 12 for any year)</li>\n";
        echo "<li>Months paid in $test_year: <span style='color: #ef6c00;'><strong>{$first_debtor['dues_payments_made']} months</strong></span></li>\n";
        echo "<li>Months owing for $test_year: <span style='color: #1565c0;'><strong>{$first_debtor['months_owing_for_year']} months</strong></span> (12 - {$first_debtor['dues_payments_made']})</li>\n";
        echo "<li>Amount owing: <strong>₵" . number_format($first_debtor['amount_owing'], 2) . "</strong> ({$first_debtor['months_owing_for_year']} × ₵{$first_debtor['monthly_dues']})</li>\n";
        echo "</ul>\n";
    } else {
        echo "<p>No members found owing for year $test_year</p>\n";
    }
    
    // Test with actual payments data
    echo "<h3>Sample Payments for $test_year</h3>\n";
    $stmt = $db->prepare("
        SELECT 
            CONCAT(m.first_name, ' ', m.last_name) as member_name,
            MONTH(ft.transaction_date) as payment_month,
            ft.amount,
            ft.transaction_date
        FROM financial_transactions ft
        JOIN members m ON ft.member_id = m.id
        WHERE ft.transaction_type = 'income'
        AND (
            LOWER(ft.category) LIKE '%dues%' 
            OR LOWER(ft.description) LIKE '%dues%'
            OR ft.category = 'Dues'
        )
        AND YEAR(ft.transaction_date) = ?
        AND ft.status = 'completed'
        ORDER BY m.first_name, ft.transaction_date
        LIMIT 10
    ");
    $stmt->execute([$test_year]);
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($payments)) {
        echo "<table border='1' style='border-collapse: collapse; margin-top: 10px;'>\n";
        echo "<tr><th>Member</th><th>Month</th><th>Amount</th><th>Date</th></tr>\n";
        foreach ($payments as $payment) {
            echo "<tr>";
            echo "<td>{$payment['member_name']}</td>";
            echo "<td>Month {$payment['payment_month']}</td>";
            echo "<td>₵{$payment['amount']}</td>";
            echo "<td>{$payment['transaction_date']}</td>";
            echo "</tr>\n";
        }
        echo "</table>\n";
    } else {
        echo "<p>No dues payments found for $test_year</p>\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>\n";
}

echo "<br><strong>Expected Behavior:</strong><br>\n";
echo "<ul>\n";
echo "<li><strong>Red Circle:</strong> Always shows 12 months for the selected year</li>\n";
echo "<li><strong>Yellow Circle:</strong> Shows actual months paid in that year</li>\n";
echo "<li><strong>Blue Circle:</strong> Shows months owing (12 - months paid)</li>\n";
echo "<li><strong>Membership Since:</strong> Shows the selected year (e.g., 2024)</li>\n";
echo "</ul>\n";

echo "<br><a href='financial/payments.php?tab=debtors&debtors_year=2024' target='_blank'>→ Test on Actual Page</a><br>\n";
echo "<br>⚠️ <strong>Delete this test file after use!</strong><br>\n";
?>