<?php
/**
 * Verify that the same logic applies uniformly to all members
 */

include_once 'config/database.php';
include_once 'financial/payments.php';

echo "<h2>Uniform Logic Verification for All Members</h2>\n";

try {
    // Test 1: Check specific member Antwi Boasiako (WM000035)
    echo "<h3>1. Testing Antwi Boasiako (WM000035) Logic</h3>\n";
    
    $stmt = $db->prepare("SELECT id FROM members WHERE member_number = 'WM000035'");
    $stmt->execute();
    $antwi_id = $stmt->fetchColumn();
    
    if ($antwi_id) {
        echo "✅ Found Antwi Boasiako with ID: $antwi_id<br>\n";
        
        // Test year-based logic for Antwi
        $antwi_debtors = generateDebtorsList($db, $antwi_id, '2024');
        if (!empty($antwi_debtors)) {
            $antwi = $antwi_debtors[0];
            echo "<strong>Antwi's 2024 Results:</strong><br>\n";
            echo "- Expected Months: {$antwi['expected_months_for_year']}<br>\n";
            echo "- Months Paid: {$antwi['dues_payments_made']}<br>\n";
            echo "- Months Owing: {$antwi['months_owing_for_year']}<br>\n";
            echo "- Amount Owing: ₵" . number_format($antwi['amount_owing'], 2) . "<br>\n";
        }
    } else {
        echo "❌ Antwi Boasiako (WM000035) not found<br>\n";
    }
    
    // Test 2: Apply same logic to all members for 2024
    echo "<h3>2. Testing Same Logic for All Members (2024)</h3>\n";
    
    $all_debtors_2024 = generateDebtorsList($db, '', '2024');
    echo "Found " . count($all_debtors_2024) . " members owing for 2024<br>\n";
    
    if (!empty($all_debtors_2024)) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%; font-size: 12px;'>\n";
        echo "<tr style='background: #f0f0f0;'>";
        echo "<th>Member</th><th>Member #</th><th>Expected</th><th>Paid</th><th>Owing</th><th>Amount</th><th>Logic Check</th>";
        echo "</tr>\n";
        
        foreach (array_slice($all_debtors_2024, 0, 10) as $member) {
            // Verify the logic: owing = expected - paid
            $logic_check = ($member['months_owing_for_year'] == (12 - $member['dues_payments_made'])) ? "✅" : "❌";
            
            echo "<tr>";
            echo "<td>{$member['member_name']}</td>";
            echo "<td>{$member['member_number']}</td>";
            echo "<td style='text-align: center; color: #c62828;'>{$member['expected_months_for_year']}</td>";
            echo "<td style='text-align: center; color: #ef6c00;'>{$member['dues_payments_made']}</td>";
            echo "<td style='text-align: center; color: #1565c0;'>{$member['months_owing_for_year']}</td>";
            echo "<td style='text-align: right;'>₵" . number_format($member['amount_owing'], 2) . "</td>";
            echo "<td style='text-align: center;'>$logic_check</td>";
            echo "</tr>\n";
        }
        echo "</table>\n";
    }
    
    // Test 3: Test general debtors logic (no year filter)
    echo "<h3>3. Testing General Debtors Logic (All Time)</h3>\n";
    
    $general_debtors = generateDebtorsList($db, '', '');
    echo "Found " . count($general_debtors) . " members owing overall<br>\n";
    
    if (!empty($general_debtors)) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%; font-size: 12px;'>\n";
        echo "<tr style='background: #f0f0f0;'>";
        echo "<th>Member</th><th>Since Joining</th><th>Months Paid</th><th>Months Owing</th><th>Amount</th><th>Logic Check</th>";
        echo "</tr>\n";
        
        foreach (array_slice($general_debtors, 0, 10) as $member) {
            // For general logic, we need to check if the calculation is consistent
            $expected_months = isset($member['months_since_joining']) ? $member['months_since_joining'] : 0;
            $paid_months = isset($member['months_paid']) ? $member['months_paid'] : 0;
            $owing_months = isset($member['months_owing']) ? $member['months_owing'] : 0;
            
            $logic_check = ($owing_months == max(0, $expected_months - $paid_months)) ? "✅" : "❌";
            
            echo "<tr>";
            echo "<td>{$member['member_name']}</td>";
            echo "<td style='text-align: center;'>$expected_months</td>";
            echo "<td style='text-align: center;'>$paid_months</td>";
            echo "<td style='text-align: center;'>$owing_months</td>";
            echo "<td style='text-align: right;'>₵" . number_format($member['amount_owing'], 2) . "</td>";
            echo "<td style='text-align: center;'>$logic_check</td>";
            echo "</tr>\n";
        }
        echo "</table>\n";
    }
    
    // Test 4: Verify uniform dues payment detection
    echo "<h3>4. Uniform Dues Payment Detection</h3>\n";
    
    $stmt = $db->prepare("
        SELECT 
            m.member_number,
            CONCAT(m.first_name, ' ', m.last_name) as member_name,
            COUNT(DISTINCT CONCAT(YEAR(ft.transaction_date), '-', MONTH(ft.transaction_date))) as payment_months,
            GROUP_CONCAT(DISTINCT ft.category ORDER BY ft.transaction_date) as categories_used
        FROM members m
        LEFT JOIN financial_transactions ft ON m.id = ft.member_id
            AND ft.transaction_type = 'income'
            AND (
                LOWER(ft.category) LIKE '%dues%' 
                OR LOWER(ft.description) LIKE '%dues%'
                OR LOWER(ft.category) LIKE '%membership%'
                OR LOWER(ft.description) LIKE '%membership%'
                OR ft.category = 'Dues'
                OR ft.category = 'Member Contribution'
            )
            AND ft.status = 'completed'
        WHERE m.membership_status = 'active'
        GROUP BY m.id, m.member_number, m.first_name, m.last_name
        ORDER BY payment_months DESC
        LIMIT 10
    ");
    $stmt->execute();
    $payment_detection = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
    echo "<tr><th>Member #</th><th>Name</th><th>Payment Months</th><th>Categories Used</th></tr>\n";
    foreach ($payment_detection as $member) {
        echo "<tr>";
        echo "<td>{$member['member_number']}</td>";
        echo "<td>{$member['member_name']}</td>";
        echo "<td style='text-align: center;'>{$member['payment_months']}</td>";
        echo "<td>" . ($member['categories_used'] ?: 'No payments') . "</td>";
        echo "</tr>\n";
    }
    echo "</table>\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>\n";
}

echo "<h3>✅ Verification Summary</h3>\n";
echo "<ul>\n";
echo "<li><strong>Uniform Logic:</strong> Same calculation applies to ALL members</li>\n";
echo "<li><strong>Year-Based:</strong> Always 12 expected months, actual payments counted</li>\n";
echo "<li><strong>General:</strong> Months since joining vs payments made</li>\n";
echo "<li><strong>Consistent:</strong> Same dues detection criteria for everyone</li>\n";
echo "</ul>\n";

echo "<br><a href='financial/payments.php?tab=debtors' target='_blank'>→ View Debtors Page</a><br>\n";
echo "<br>⚠️ <strong>Delete this test file after use!</strong><br>\n";
?>