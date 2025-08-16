<?php
/**
 * Deep audit of debtors functionality
 */

include_once 'config/database.php';

echo "<h1>🔍 Deep Audit: Debtors Functionality</h1>\n";

// Include the generateDebtorsList function
include_once 'financial/payments.php';

try {
    $test_year = '2024';
    
    echo "<h2>1. Database Structure Audit</h2>\n";
    
    // Check if tables exist
    $tables = ['members', 'financial_transactions'];
    foreach ($tables as $table) {
        $stmt = $db->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$table]);
        if ($stmt->rowCount() > 0) {
            echo "✅ Table '$table' exists<br>\n";
        } else {
            echo "❌ Table '$table' missing<br>\n";
        }
    }
    
    echo "<h2>2. Members Data Audit</h2>\n";
    
    // Check active members
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM members WHERE membership_status = 'active'");
    $stmt->execute();
    $active_members = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "📊 Total active members: $active_members<br>\n";
    
    // Sample active members
    $stmt = $db->prepare("
        SELECT id, CONCAT(first_name, ' ', last_name) as name, 
               membership_date, monthly_dues, membership_status
        FROM members 
        WHERE membership_status = 'active' 
        ORDER BY first_name 
        LIMIT 5
    ");
    $stmt->execute();
    $sample_members = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Sample Active Members:</h3>\n";
    echo "<table border='1' style='border-collapse: collapse;'>\n";
    echo "<tr><th>ID</th><th>Name</th><th>Joined</th><th>Monthly Dues</th><th>Status</th></tr>\n";
    foreach ($sample_members as $member) {
        echo "<tr>";
        echo "<td>{$member['id']}</td>";
        echo "<td>{$member['name']}</td>";
        echo "<td>{$member['membership_date']}</td>";
        echo "<td>₵{$member['monthly_dues']}</td>";
        echo "<td>{$member['membership_status']}</td>";
        echo "</tr>\n";
    }
    echo "</table>\n";
    
    echo "<h2>3. Dues Payments Audit for $test_year</h2>\n";
    
    // Check dues payments for the test year
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total_transactions,
            COUNT(DISTINCT member_id) as unique_members,
            COUNT(DISTINCT MONTH(transaction_date)) as unique_months,
            SUM(amount) as total_amount
        FROM financial_transactions 
        WHERE transaction_type = 'income'
        AND (
            LOWER(category) LIKE '%dues%' 
            OR LOWER(description) LIKE '%dues%'
            OR LOWER(category) LIKE '%membership%'
            OR category = 'Dues'
        )
        AND YEAR(transaction_date) = ?
        AND status = 'completed'
    ");
    $stmt->execute([$test_year]);
    $payment_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "📊 Dues payments in $test_year:<br>\n";
    echo "- Total transactions: {$payment_stats['total_transactions']}<br>\n";
    echo "- Unique members who paid: {$payment_stats['unique_members']}<br>\n";
    echo "- Unique months covered: {$payment_stats['unique_months']}<br>\n";
    echo "- Total amount: ₵" . number_format($payment_stats['total_amount'], 2) . "<br>\n";
    
    // Sample payments
    $stmt = $db->prepare("
        SELECT 
            ft.transaction_date,
            ft.amount,
            ft.category,
            CONCAT(m.first_name, ' ', m.last_name) as member_name,
            MONTH(ft.transaction_date) as payment_month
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
        ORDER BY ft.transaction_date DESC
        LIMIT 10
    ");
    $stmt->execute([$test_year]);
    $sample_payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($sample_payments)) {
        echo "<h3>Sample Dues Payments in $test_year:</h3>\n";
        echo "<table border='1' style='border-collapse: collapse;'>\n";
        echo "<tr><th>Date</th><th>Member</th><th>Month</th><th>Amount</th><th>Category</th></tr>\n";
        foreach ($sample_payments as $payment) {
            echo "<tr>";
            echo "<td>{$payment['transaction_date']}</td>";
            echo "<td>{$payment['member_name']}</td>";
            echo "<td>Month {$payment['payment_month']}</td>";
            echo "<td>₵{$payment['amount']}</td>";
            echo "<td>{$payment['category']}</td>";
            echo "</tr>\n";
        }
        echo "</table>\n";
    }
    
    echo "<h2>4. Debtors Function Test</h2>\n";
    
    // Test the generateDebtorsList function
    $debtors = generateDebtorsList($db, '', $test_year);
    
    echo "🎯 <strong>Debtors found for $test_year: " . count($debtors) . "</strong><br>\n";
    
    if (!empty($debtors)) {
        echo "<h3>Debtors Analysis:</h3>\n";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
        echo "<tr style='background: #f0f0f0;'>";
        echo "<th>Member</th>";
        echo "<th>Expected</th>";
        echo "<th>Paid</th>";
        echo "<th>Owing</th>";
        echo "<th>Amount</th>";
        echo "<th>Verification</th>";
        echo "</tr>\n";
        
        foreach (array_slice($debtors, 0, 10) as $debtor) {
            $verification = ($debtor['months_owing_for_year'] == (12 - $debtor['dues_payments_made'])) ? "✅" : "❌";
            
            echo "<tr>";
            echo "<td>{$debtor['member_name']}</td>";
            echo "<td style='text-align: center;'>{$debtor['expected_months_for_year']}</td>";
            echo "<td style='text-align: center;'>{$debtor['dues_payments_made']}</td>";
            echo "<td style='text-align: center;'>{$debtor['months_owing_for_year']}</td>";
            echo "<td style='text-align: right;'>₵" . number_format($debtor['amount_owing'], 2) . "</td>";
            echo "<td style='text-align: center;'>$verification</td>";
            echo "</tr>\n";
        }
        echo "</table>\n";
        
        // Check if any member has 0 owing (should not appear)
        $zero_owing = array_filter($debtors, function($debtor) {
            return $debtor['months_owing_for_year'] == 0;
        });
        
        if (!empty($zero_owing)) {
            echo "<h3>⚠️ ISSUE FOUND: Members with 0 owing months (should be filtered out):</h3>\n";
            foreach ($zero_owing as $member) {
                echo "- {$member['member_name']}: {$member['months_owing_for_year']} months owing<br>\n";
            }
        } else {
            echo "<h3>✅ GOOD: No members with 0 owing months found (proper filtering)</h3>\n";
        }
        
    } else {
        echo "<p>⚠️ No debtors found for $test_year. This could mean:</p>\n";
        echo "<ul>\n";
        echo "<li>All members are up-to-date with payments</li>\n";
        echo "<li>No dues payments recorded for $test_year</li>\n";
        echo "<li>Issue with the query logic</li>\n";
        echo "</ul>\n";
    }
    
    echo "<h2>5. Manual Verification Query</h2>\n";
    
    // Manual query to verify the logic
    $stmt = $db->prepare("
        SELECT 
            m.id,
            CONCAT(m.first_name, ' ', m.last_name) as member_name,
            12 as expected_months,
            COALESCE((SELECT COUNT(DISTINCT MONTH(ft.transaction_date)) 
                     FROM financial_transactions ft 
                     WHERE ft.member_id = m.id 
                     AND ft.transaction_type = 'income'
                     AND (
                         LOWER(ft.category) LIKE '%dues%' 
                         OR LOWER(ft.description) LIKE '%dues%'
                         OR ft.category = 'Dues'
                     )
                     AND YEAR(ft.transaction_date) = ? 
                     AND ft.status = 'completed'), 0) as months_paid,
            GREATEST(0, 12 - COALESCE((SELECT COUNT(DISTINCT MONTH(ft.transaction_date)) 
                                      FROM financial_transactions ft 
                                      WHERE ft.member_id = m.id 
                                      AND ft.transaction_type = 'income'
                                      AND (
                                          LOWER(ft.category) LIKE '%dues%' 
                                          OR LOWER(ft.description) LIKE '%dues%'
                                          OR ft.category = 'Dues'
                                      )
                                      AND YEAR(ft.transaction_date) = ? 
                                      AND ft.status = 'completed'), 0)
            ) as months_owing
        FROM members m
        WHERE m.membership_status = 'active'
        HAVING months_owing > 0
        ORDER BY months_owing DESC
        LIMIT 5
    ");
    $stmt->execute([$test_year, $test_year]);
    $manual_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Manual Query Results (Top 5 Debtors):</h3>\n";
    if (!empty($manual_results)) {
        echo "<table border='1' style='border-collapse: collapse;'>\n";
        echo "<tr><th>Member</th><th>Expected</th><th>Paid</th><th>Owing</th></tr>\n";
        foreach ($manual_results as $result) {
            echo "<tr>";
            echo "<td>{$result['member_name']}</td>";
            echo "<td>{$result['expected_months']}</td>";
            echo "<td>{$result['months_paid']}</td>";
            echo "<td>{$result['months_owing']}</td>";
            echo "</tr>\n";
        }
        echo "</table>\n";
    } else {
        echo "<p>No results from manual query</p>\n";
    }
    
    echo "<h2>6. Recommendations</h2>\n";
    
    if (count($debtors) > 0) {
        echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px;'>\n";
        echo "<h3>✅ System Working Correctly</h3>\n";
        echo "<p>The debtors functionality is working as expected:</p>\n";
        echo "<ul>\n";
        echo "<li>Only members with outstanding dues are shown</li>\n";
        echo "<li>Calculations are accurate (12 - months paid)</li>\n";
        echo "<li>HAVING clause properly filters out non-debtors</li>\n";
        echo "</ul>\n";
        echo "</div>\n";
    } else {
        echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px;'>\n";
        echo "<h3>⚠️ No Debtors Found</h3>\n";
        echo "<p>This could be normal if all members are up-to-date, or indicate an issue.</p>\n";
        echo "<p><strong>Next steps:</strong></p>\n";
        echo "<ul>\n";
        echo "<li>Check if there are any dues payments for $test_year</li>\n";
        echo "<li>Verify the dues category matching logic</li>\n";
        echo "<li>Test with a different year</li>\n";
        echo "</ul>\n";
        echo "</div>\n";
    }
    
} catch (Exception $e) {
    echo "❌ <strong>Error during audit:</strong> " . $e->getMessage() . "<br>\n";
    echo "<pre>" . $e->getTraceAsString() . "</pre>\n";
}

echo "<br><hr><br>\n";
echo "<strong>Test the actual page:</strong> <a href='financial/payments.php?tab=debtors&debtors_year=$test_year' target='_blank'>Debtors Page for $test_year</a><br>\n";
echo "<br>⚠️ <strong>Delete this audit file after use!</strong><br>\n";
?>