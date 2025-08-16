<?php
/**
 * Deep audit to compare Antwi Boasiako vs Eric Danso calculations
 */

include_once 'config/database.php';
include_once 'financial/payments.php';

echo "<h2>Deep Audit: Member Calculation Inconsistencies</h2>\n";

try {
    // Get specific member data
    echo "<h3>1. Raw Member Data Comparison</h3>\n";
    
    $stmt = $db->prepare("
        SELECT 
            id, member_number, first_name, last_name, 
            membership_date, membership_status, monthly_dues,
            TIMESTAMPDIFF(MONTH, membership_date, CURDATE()) + 1 as months_since_joining
        FROM members 
        WHERE member_number IN ('WM000035', 'WM000036')
        ORDER BY member_number
    ");
    $stmt->execute();
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
    echo "<tr><th>Member #</th><th>Name</th><th>Join Date</th><th>Status</th><th>Monthly Dues</th><th>Months Since Join</th></tr>\n";
    foreach ($members as $member) {
        echo "<tr>";
        echo "<td>{$member['member_number']}</td>";
        echo "<td>{$member['first_name']} {$member['last_name']}</td>";
        echo "<td>{$member['membership_date']}</td>";
        echo "<td>{$member['membership_status']}</td>";
        echo "<td>₵{$member['monthly_dues']}</td>";
        echo "<td>{$member['months_since_joining']}</td>";
        echo "</tr>\n";
    }
    echo "</table>\n";
    
    // Check their payment records
    echo "<h3>2. Payment Records Analysis</h3>\n";
    
    foreach ($members as $member) {
        echo "<h4>{$member['first_name']} {$member['last_name']} ({$member['member_number']}) - Payment History</h4>\n";
        
        $stmt = $db->prepare("
            SELECT 
                transaction_date,
                YEAR(transaction_date) as year,
                MONTH(transaction_date) as month,
                category,
                description,
                amount,
                status
            FROM financial_transactions 
            WHERE member_id = ? 
            AND transaction_type = 'income'
            AND (
                LOWER(category) LIKE '%dues%' 
                OR LOWER(description) LIKE '%dues%'
                OR LOWER(category) LIKE '%membership%'
                OR LOWER(description) LIKE '%membership%'
                OR category = 'Dues'
                OR category = 'Member Contribution'
            )
            ORDER BY transaction_date DESC
        ");
        $stmt->execute([$member['id']]);
        $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (!empty($payments)) {
            echo "<table border='1' style='border-collapse: collapse; margin-bottom: 20px;'>\n";
            echo "<tr><th>Date</th><th>Year</th><th>Month</th><th>Category</th><th>Description</th><th>Amount</th><th>Status</th></tr>\n";
            foreach ($payments as $payment) {
                echo "<tr>";
                echo "<td>{$payment['transaction_date']}</td>";
                echo "<td>{$payment['year']}</td>";
                echo "<td>{$payment['month']}</td>";
                echo "<td>{$payment['category']}</td>";
                echo "<td>{$payment['description']}</td>";
                echo "<td>₵{$payment['amount']}</td>";
                echo "<td>{$payment['status']}</td>";
                echo "</tr>\n";
            }
            echo "</table>\n";
        } else {
            echo "<p>❌ No dues payments found</p>\n";
        }
    }
    
    // Test both members with year-based logic
    echo "<h3>3. Year-Based Logic Test (2024)</h3>\n";
    
    foreach ($members as $member) {
        echo "<h4>Testing {$member['first_name']} {$member['last_name']} for 2024</h4>\n";
        
        $debtors_result = generateDebtorsList($db, $member['id'], '2024');
        
        if (!empty($debtors_result)) {
            $result = $debtors_result[0];
            echo "<table border='1' style='border-collapse: collapse; margin-bottom: 20px;'>\n";
            echo "<tr><th>Field</th><th>Value</th><th>Expected Logic</th></tr>\n";
            echo "<tr><td>Expected Months</td><td style='color: #c62828;'><strong>{$result['expected_months_for_year']}</strong></td><td>Should be 12</td></tr>\n";
            echo "<tr><td>Months Paid</td><td style='color: #ef6c00;'><strong>{$result['dues_payments_made']}</strong></td><td>Count of distinct months paid in 2024</td></tr>\n";
            echo "<tr><td>Months Owing</td><td style='color: #1565c0;'><strong>{$result['months_owing_for_year']}</strong></td><td>Should be 12 - {$result['dues_payments_made']} = " . (12 - $result['dues_payments_made']) . "</td></tr>\n";
            echo "<tr><td>Amount Owing</td><td><strong>₵" . number_format($result['amount_owing'], 2) . "</strong></td><td>Should be {$result['months_owing_for_year']} × ₵{$result['monthly_dues']} = ₵" . number_format($result['months_owing_for_year'] * $result['monthly_dues'], 2) . "</td></tr>\n";
            echo "</table>\n";
            
            // Verify calculation manually
            $manual_owing = 12 - $result['dues_payments_made'];
            $manual_amount = $manual_owing * $result['monthly_dues'];
            
            if ($result['months_owing_for_year'] != $manual_owing) {
                echo "<p style='color: red;'>❌ <strong>INCONSISTENCY FOUND:</strong> Months owing should be $manual_owing but shows {$result['months_owing_for_year']}</p>\n";
            } else {
                echo "<p style='color: green;'>✅ Months owing calculation is correct</p>\n";
            }
            
            if (abs($result['amount_owing'] - $manual_amount) > 0.01) {
                echo "<p style='color: red;'>❌ <strong>INCONSISTENCY FOUND:</strong> Amount owing should be ₵" . number_format($manual_amount, 2) . " but shows ₵" . number_format($result['amount_owing'], 2) . "</p>\n";
            } else {
                echo "<p style='color: green;'>✅ Amount owing calculation is correct</p>\n";
            }
        } else {
            echo "<p>❌ No results returned for this member</p>\n";
        }
    }
    
    // Test general logic (no year filter)
    echo "<h3>4. General Logic Test (All Time)</h3>\n";
    
    foreach ($members as $member) {
        echo "<h4>Testing {$member['first_name']} {$member['last_name']} - All Time</h4>\n";
        
        $debtors_result = generateDebtorsList($db, $member['id'], '');
        
        if (!empty($debtors_result)) {
            $result = $debtors_result[0];
            
            // Manual calculation for verification
            $expected_months = $member['months_since_joining'];
            
            // Count actual payments
            $stmt = $db->prepare("
                SELECT COUNT(DISTINCT CONCAT(YEAR(ft.transaction_date), '-', MONTH(ft.transaction_date))) as payment_count
                FROM financial_transactions ft 
                WHERE ft.member_id = ? 
                AND ft.transaction_type = 'income'
                AND (
                    LOWER(ft.category) LIKE '%dues%' 
                    OR LOWER(ft.description) LIKE '%dues%'
                    OR LOWER(ft.category) LIKE '%membership%'
                    OR LOWER(ft.description) LIKE '%membership%'
                    OR ft.category = 'Dues'
                    OR ft.category = 'Member Contribution'
                )
                AND ft.transaction_date >= ?
                AND ft.status = 'completed'
            ");
            $stmt->execute([$member['id'], $member['membership_date']]);
            $manual_paid = $stmt->fetchColumn() ?: 0;
            
            $manual_owing = max(0, $expected_months - $manual_paid);
            $manual_amount = $manual_owing * $member['monthly_dues'];
            
            echo "<table border='1' style='border-collapse: collapse; margin-bottom: 20px;'>\n";
            echo "<tr><th>Field</th><th>System Value</th><th>Manual Calculation</th><th>Match?</th></tr>\n";
            echo "<tr><td>Months Since Joining</td><td>{$result['months_since_joining']}</td><td>$expected_months</td><td>" . ($result['months_since_joining'] == $expected_months ? '✅' : '❌') . "</td></tr>\n";
            echo "<tr><td>Months Paid</td><td>{$result['months_paid']}</td><td>$manual_paid</td><td>" . ($result['months_paid'] == $manual_paid ? '✅' : '❌') . "</td></tr>\n";
            echo "<tr><td>Months Owing</td><td>{$result['months_owing']}</td><td>$manual_owing</td><td>" . ($result['months_owing'] == $manual_owing ? '✅' : '❌') . "</td></tr>\n";
            echo "<tr><td>Amount Owing</td><td>₵" . number_format($result['amount_owing'], 2) . "</td><td>₵" . number_format($manual_amount, 2) . "</td><td>" . (abs($result['amount_owing'] - $manual_amount) < 0.01 ? '✅' : '❌') . "</td></tr>\n";
            echo "</table>\n";
        }
    }
    
    // Check for any SQL query differences
    echo "<h3>5. SQL Query Analysis</h3>\n";
    echo "<p>Checking if there are any conditional logic differences in the SQL queries...</p>\n";
    
    // Test the actual SQL being executed
    $test_year = '2024';
    $stmt = $db->prepare("
        SELECT 
            m.id,
            m.member_number,
            CONCAT(m.first_name, ' ', m.last_name) as member_name,
            COALESCE(m.membership_date, '1970-01-01') as membership_date,
            COALESCE(m.monthly_dues, 50.00) as monthly_dues,
            
            -- Always show 12 months for the selected year (red circle)
            12 as expected_months_for_year,
            
            -- Count dues payments for the specific year
            COALESCE((SELECT COUNT(DISTINCT MONTH(ft.transaction_date)) 
                     FROM financial_transactions ft 
                     WHERE ft.member_id = m.id 
                     AND ft.transaction_type = 'income'
                     AND (
                         LOWER(ft.category) LIKE '%dues%' 
                         OR LOWER(ft.description) LIKE '%dues%'
                         OR LOWER(ft.category) LIKE '%membership%'
                         OR LOWER(ft.description) LIKE '%membership%'
                         OR ft.category = 'Dues'
                         OR ft.category = 'Member Contribution'
                     )
                     AND YEAR(ft.transaction_date) = ? 
                     AND ft.status = 'completed'), 0) as dues_payments_made,
            
            -- Calculate months owing for the selected year (12 - payments made)
            GREATEST(0, 12 - COALESCE((SELECT COUNT(DISTINCT MONTH(ft.transaction_date)) 
                                      FROM financial_transactions ft 
                                      WHERE ft.member_id = m.id 
                                      AND ft.transaction_type = 'income'
                                      AND (
                                          LOWER(ft.category) LIKE '%dues%' 
                                          OR LOWER(ft.description) LIKE '%dues%'
                                          OR LOWER(ft.category) LIKE '%membership%'
                                          OR LOWER(ft.description) LIKE '%membership%'
                                          OR ft.category = 'Dues'
                                          OR ft.category = 'Member Contribution'
                                      )
                                      AND YEAR(ft.transaction_date) = ? 
                                      AND ft.status = 'completed'), 0)
            ) as months_owing_for_year,
            
            -- Calculate amount owing (months owing * monthly dues)
            GREATEST(0, 12 - COALESCE((SELECT COUNT(DISTINCT MONTH(ft.transaction_date)) 
                                      FROM financial_transactions ft 
                                      WHERE ft.member_id = m.id 
                                      AND ft.transaction_type = 'income'
                                      AND (
                                          LOWER(ft.category) LIKE '%dues%' 
                                          OR LOWER(ft.description) LIKE '%dues%'
                                          OR LOWER(ft.category) LIKE '%membership%'
                                          OR LOWER(ft.description) LIKE '%membership%'
                                          OR ft.category = 'Dues'
                                          OR ft.category = 'Member Contribution'
                                      )
                                      AND YEAR(ft.transaction_date) = ? 
                                      AND ft.status = 'completed'), 0)
            ) * COALESCE(m.monthly_dues, 50.00) as amount_owing
            
        FROM members m
        WHERE m.member_number IN ('WM000035', 'WM000036')
        AND m.membership_status = 'active'
        ORDER BY m.member_number
    ");
    
    $stmt->execute([$test_year, $test_year, $test_year]);
    $direct_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h4>Direct SQL Query Results for 2024:</h4>\n";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
    echo "<tr><th>Member #</th><th>Name</th><th>Expected</th><th>Paid</th><th>Owing</th><th>Amount</th></tr>\n";
    foreach ($direct_results as $result) {
        echo "<tr>";
        echo "<td>{$result['member_number']}</td>";
        echo "<td>{$result['member_name']}</td>";
        echo "<td style='color: #c62828;'>{$result['expected_months_for_year']}</td>";
        echo "<td style='color: #ef6c00;'>{$result['dues_payments_made']}</td>";
        echo "<td style='color: #1565c0;'>{$result['months_owing_for_year']}</td>";
        echo "<td>₵" . number_format($result['amount_owing'], 2) . "</td>";
        echo "</tr>\n";
    }
    echo "</table>\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>\n";
    echo "Stack trace: <pre>" . $e->getTraceAsString() . "</pre>\n";
}

echo "<h3>🔍 Audit Conclusions</h3>\n";
echo "<p>This audit will reveal any inconsistencies between Antwi Boasiako and Eric Danso's calculations.</p>\n";
echo "<br>⚠️ <strong>Delete this audit file after use!</strong><br>\n";
?>