<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit();
}

// Check permissions
if (!in_array($_SESSION['role'], ['admin', 'storekeeper'])) {
    header('Location: index.php?error=access_denied');
    exit();
}

include_once 'config/database.php';

// Get date range for reports (default: last 30 days)
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Get report data
try {
    // Overall statistics
    $stmt = $db->prepare("
        SELECT
            COUNT(*) as total_cases,
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_cases,
            COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_cases,
            COUNT(CASE WHEN status = 'disbursed' THEN 1 END) as disbursed_cases,
            COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_cases,
            SUM(amount_requested) as total_requested,
            SUM(amount_approved) as total_approved,
            SUM(amount_disbursed) as total_disbursed
        FROM welfare_cases
        WHERE date_submitted BETWEEN ? AND ?
    ");
    $stmt->execute([$start_date, $end_date]);
    $case_stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Financial summary
    $stmt = $db->prepare("
        SELECT
            SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END) as total_income,
            SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END) as total_expenses,
            COUNT(CASE WHEN transaction_type = 'income' THEN 1 END) as income_count,
            COUNT(CASE WHEN transaction_type = 'expense' THEN 1 END) as expense_count
        FROM financial_transactions
        WHERE transaction_date BETWEEN ? AND ? AND status = 'completed'
    ");
    $stmt->execute([$start_date, $end_date]);
    $financial_stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Case types breakdown
    $stmt = $db->prepare("
        SELECT
            case_type,
            COUNT(*) as count,
            SUM(amount_requested) as total_requested,
            SUM(amount_disbursed) as total_disbursed
        FROM welfare_cases
        WHERE date_submitted BETWEEN ? AND ?
        GROUP BY case_type
        ORDER BY count DESC
    ");
    $stmt->execute([$start_date, $end_date]);
    $case_types = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Monthly trends
    $stmt = $db->prepare("
        SELECT
            DATE_FORMAT(date_submitted, '%Y-%m') as month,
            COUNT(*) as cases_count,
            SUM(amount_requested) as amount_requested,
            SUM(amount_disbursed) as amount_disbursed
        FROM welfare_cases
        WHERE date_submitted BETWEEN ? AND ?
        GROUP BY DATE_FORMAT(date_submitted, '%Y-%m')
        ORDER BY month DESC
        LIMIT 12
    ");
    $stmt->execute([$start_date, $end_date]);
    $monthly_trends = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Top beneficiaries
    $stmt = $db->prepare("
        SELECT
            m.first_name,
            m.last_name,
            m.member_number,
            COUNT(wc.id) as case_count,
            SUM(wc.amount_disbursed) as total_received
        FROM members m
        JOIN welfare_cases wc ON m.id = wc.member_id
        WHERE wc.date_submitted BETWEEN ? AND ? AND wc.status = 'disbursed'
        GROUP BY m.id
        ORDER BY total_received DESC
        LIMIT 10
    ");
    $stmt->execute([$start_date, $end_date]);
    $top_beneficiaries = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error_message = "Error fetching report data: " . $e->getMessage();
}

$page_title = 'Welfare Reports';
$breadcrumb = [
    ['title' => 'Welfare Management', 'url' => 'welfare_dashboard.php'],
    ['title' => 'Welfare Reports']
];

include_once 'includes/header.php';
?>

<!-- SheetJS for Excel export -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<div class="flex h-screen bg-gradient-to-br from-gray-50 via-white to-gray-100">
    <!-- Sidebar -->
    <?php include_once 'includes/sidebar.php'; ?>
    
    <!-- Main Content -->
    <div class="flex-1 flex flex-col overflow-hidden">
        <!-- Top Navigation -->
        <?php include_once 'includes/navbar.php'; ?>
        
        <!-- Page Content -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gradient-to-br from-gray-50 via-white to-gray-100 p-6">
            <div class="container mx-auto max-w-7xl">
                <!-- Date Range Filter -->
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 mb-8">
                    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-calendar-alt mr-3 text-purple-600"></i>
                        Report Period
                    </h3>
                    <form method="GET" class="flex flex-wrap gap-4 items-end">
                        <div>
                            <label for="start_date" class="block text-sm font-semibold text-gray-700 mb-2">Start Date</label>
                            <input type="date"
                                   id="start_date"
                                   name="start_date"
                                   value="<?php echo htmlspecialchars($start_date); ?>"
                                   class="px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                        </div>
                        <div>
                            <label for="end_date" class="block text-sm font-semibold text-gray-700 mb-2">End Date</label>
                            <input type="date"
                                   id="end_date"
                                   name="end_date"
                                   value="<?php echo htmlspecialchars($end_date); ?>"
                                   class="px-4 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                        </div>
                        <button type="submit" class="inline-flex items-center px-6 py-2 bg-gradient-to-r from-purple-500 to-indigo-600 text-white rounded-xl hover:from-purple-600 hover:to-indigo-700 transition-all duration-200 shadow-lg">
                            <i class="fas fa-search mr-2"></i>
                            Update Report
                        </button>
                    </form>
                </div>
                
                <!-- Page Header -->
                <div class="mb-8">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
                        <div class="mb-6 lg:mb-0">
                            <h1 class="text-4xl font-bold bg-gradient-to-r from-purple-600 via-purple-700 to-indigo-600 bg-clip-text text-transparent mb-3">
                                Welfare Reports & Analytics
                            </h1>
                            <p class="text-lg text-gray-600 mb-2">Comprehensive welfare program performance insights</p>
                            <div class="flex items-center text-sm text-gray-500">
                                <i class="fas fa-calendar mr-2 text-purple-600"></i>
                                <span>Period: <?php echo date('M j, Y', strtotime('-30 days')); ?> - <?php echo date('M j, Y'); ?></span>
                            </div>
                        </div>
                        <div class="flex flex-col sm:flex-row gap-3">
                            <button onclick="window.print()" class="inline-flex items-center px-5 py-3 border border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 transition-all duration-200 shadow-md hover:shadow-lg">
                                <i class="fas fa-print mr-2"></i>
                                Print Report
                            </button>
                            <a href="cases.php" class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-purple-500 to-indigo-600 text-white rounded-xl hover:from-purple-600 hover:to-indigo-700 transition-all duration-200 shadow-lg hover:shadow-xl transform hover:-translate-y-0.5">
                                <i class="fas fa-clipboard-list mr-2"></i>
                                View Cases
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Navigation -->
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 mb-8">
                    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-bolt mr-3 text-amber-600"></i>
                        Quick Navigation
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <a href="welfare_dashboard.php" class="flex items-center p-4 bg-blue-50 rounded-xl hover:bg-blue-100 transition-colors group">
                            <div class="w-10 h-10 bg-blue-500 rounded-lg flex items-center justify-center mr-3 group-hover:scale-110 transition-transform">
                                <i class="fas fa-tachometer-alt text-white"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-800">Dashboard</p>
                                <p class="text-sm text-gray-600">Welfare overview</p>
                            </div>
                        </a>
                        
                        <a href="cases.php" class="flex items-center p-4 bg-green-50 rounded-xl hover:bg-green-100 transition-colors group">
                            <div class="w-10 h-10 bg-green-500 rounded-lg flex items-center justify-center mr-3 group-hover:scale-110 transition-transform">
                                <i class="fas fa-clipboard-list text-white"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-800">View Cases</p>
                                <p class="text-sm text-gray-600">All welfare cases</p>
                            </div>
                        </a>
                        
                        <a href="register.php" class="flex items-center p-4 bg-amber-50 rounded-xl hover:bg-amber-100 transition-colors group">
                            <div class="w-10 h-10 bg-amber-500 rounded-lg flex items-center justify-center mr-3 group-hover:scale-110 transition-transform">
                                <i class="fas fa-plus text-white"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-800">Register Case</p>
                                <p class="text-sm text-gray-600">New welfare case</p>
                            </div>
                        </a>
                        
                        <a href="approvals.php" class="flex items-center p-4 bg-purple-50 rounded-xl hover:bg-purple-100 transition-colors group">
                            <div class="w-10 h-10 bg-purple-500 rounded-lg flex items-center justify-center mr-3 group-hover:scale-110 transition-transform">
                                <i class="fas fa-check-circle text-white"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-800">Approvals</p>
                                <p class="text-sm text-gray-600">Review cases</p>
                            </div>
                        </a>
                    </div>
                </div>
                
                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <!-- Total Cases -->
                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 hover:shadow-xl transition-shadow">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Cases</p>
                                <p class="text-3xl font-bold text-gray-900"><?php echo number_format($case_stats['total_cases'] ?? 0); ?></p>
                                <p class="text-sm text-gray-500 mt-1">All welfare cases</p>
                            </div>
                            <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-clipboard-list text-blue-600 text-xl"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Total Requested -->
                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 hover:shadow-xl transition-shadow">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Requested</p>
                                <p class="text-3xl font-bold text-gray-900">₵<?php echo number_format($case_stats['total_requested'] ?? 0, 0); ?></p>
                                <p class="text-sm text-gray-500 mt-1">Amount requested</p>
                            </div>
                            <div class="w-12 h-12 bg-amber-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-hand-holding-usd text-amber-600 text-xl"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Total Disbursed -->
                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 hover:shadow-xl transition-shadow">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Disbursed</p>
                                <p class="text-3xl font-bold text-green-600">₵<?php echo number_format($case_stats['total_disbursed'] ?? 0, 0); ?></p>
                                <p class="text-sm text-gray-500 mt-1">Amount disbursed</p>
                            </div>
                            <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-money-bill-wave text-green-600 text-xl"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Success Rate -->
                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 hover:shadow-xl transition-shadow">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Success Rate</p>
                                <?php
                                $total = $case_stats['total_cases'] ?? 0;
                                $disbursed = $case_stats['disbursed_cases'] ?? 0;
                                $success_rate = $total > 0 ? round(($disbursed / $total) * 100, 1) : 0;
                                ?>
                                <p class="text-3xl font-bold text-purple-600"><?php echo $success_rate; ?>%</p>
                                <p class="text-sm text-gray-500 mt-1">Cases completed</p>
                            </div>
                            <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-chart-line text-purple-600 text-xl"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Case Status Breakdown -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                    <!-- Status Distribution -->
                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6">
                        <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center">
                            <i class="fas fa-chart-pie mr-3 text-blue-600"></i>
                            Case Status Distribution
                        </h3>
                        <div class="space-y-4">
                            <?php
                            $statuses = [
                                'pending' => ['label' => 'Pending', 'color' => 'bg-yellow-500', 'count' => $case_stats['pending_cases'] ?? 0],
                                'approved' => ['label' => 'Approved', 'color' => 'bg-green-500', 'count' => $case_stats['approved_cases'] ?? 0],
                                'disbursed' => ['label' => 'Disbursed', 'color' => 'bg-blue-500', 'count' => $case_stats['disbursed_cases'] ?? 0],
                                'rejected' => ['label' => 'Rejected', 'color' => 'bg-red-500', 'count' => $case_stats['rejected_cases'] ?? 0]
                            ];

                            $total_cases = $case_stats['total_cases'] ?? 1;

                            foreach ($statuses as $status => $data):
                                $percentage = $total_cases > 0 ? round(($data['count'] / $total_cases) * 100, 1) : 0;
                            ?>
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center">
                                        <div class="w-4 h-4 <?php echo $data['color']; ?> rounded-full mr-3"></div>
                                        <span class="text-gray-700 font-medium"><?php echo $data['label']; ?></span>
                                    </div>
                                    <div class="flex items-center space-x-3">
                                        <span class="text-gray-600"><?php echo number_format($data['count']); ?></span>
                                        <span class="text-sm text-gray-500"><?php echo $percentage; ?>%</span>
                                    </div>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div class="<?php echo $data['color']; ?> h-2 rounded-full transition-all duration-500" style="width: <?php echo $percentage; ?>%"></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Financial Summary -->
                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6">
                        <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center">
                            <i class="fas fa-wallet mr-3 text-green-600"></i>
                            Financial Summary
                        </h3>
                        <div class="space-y-6">
                            <div class="flex items-center justify-between p-4 bg-green-50 rounded-xl">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 bg-green-500 rounded-lg flex items-center justify-center mr-3">
                                        <i class="fas fa-arrow-up text-white"></i>
                                    </div>
                                    <div>
                                        <p class="font-semibold text-gray-800">Total Income</p>
                                        <p class="text-sm text-gray-600"><?php echo $financial_stats['income_count'] ?? 0; ?> transactions</p>
                                    </div>
                                </div>
                                <p class="text-xl font-bold text-green-600">₵<?php echo number_format($financial_stats['total_income'] ?? 0, 0); ?></p>
                            </div>

                            <div class="flex items-center justify-between p-4 bg-red-50 rounded-xl">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 bg-red-500 rounded-lg flex items-center justify-center mr-3">
                                        <i class="fas fa-arrow-down text-white"></i>
                                    </div>
                                    <div>
                                        <p class="font-semibold text-gray-800">Total Expenses</p>
                                        <p class="text-sm text-gray-600"><?php echo $financial_stats['expense_count'] ?? 0; ?> transactions</p>
                                    </div>
                                </div>
                                <p class="text-xl font-bold text-red-600">₵<?php echo number_format($financial_stats['total_expenses'] ?? 0, 0); ?></p>
                            </div>

                            <?php
                            $net_balance = ($financial_stats['total_income'] ?? 0) - ($financial_stats['total_expenses'] ?? 0);
                            $balance_color = $net_balance >= 0 ? 'text-green-600' : 'text-red-600';
                            $balance_bg = $net_balance >= 0 ? 'bg-green-50' : 'bg-red-50';
                            ?>
                            <div class="flex items-center justify-between p-4 <?php echo $balance_bg; ?> rounded-xl border-2 border-dashed <?php echo $net_balance >= 0 ? 'border-green-300' : 'border-red-300'; ?>">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 bg-gray-500 rounded-lg flex items-center justify-center mr-3">
                                        <i class="fas fa-balance-scale text-white"></i>
                                    </div>
                                    <div>
                                        <p class="font-semibold text-gray-800">Net Balance</p>
                                        <p class="text-sm text-gray-600">Income - Expenses</p>
                                    </div>
                                </div>
                                <p class="text-xl font-bold <?php echo $balance_color; ?>">₵<?php echo number_format($net_balance, 0); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Case Types Analysis -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                    <!-- Case Types Breakdown -->
                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6">
                        <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center">
                            <i class="fas fa-chart-bar mr-3 text-indigo-600"></i>
                            Case Types Analysis
                        </h3>
                        <?php if (!empty($case_types)): ?>
                            <div class="space-y-4">
                                <?php foreach ($case_types as $type): ?>
                                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-xl">
                                        <div>
                                            <p class="font-semibold text-gray-800 capitalize"><?php echo htmlspecialchars($type['case_type']); ?></p>
                                            <p class="text-sm text-gray-600"><?php echo number_format($type['count']); ?> cases</p>
                                        </div>
                                        <div class="text-right">
                                            <p class="font-bold text-gray-900">₵<?php echo number_format($type['total_requested'] ?? 0, 0); ?></p>
                                            <p class="text-sm text-green-600">₵<?php echo number_format($type['total_disbursed'] ?? 0, 0); ?> disbursed</p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-8">
                                <i class="fas fa-chart-bar text-gray-400 text-3xl mb-3"></i>
                                <p class="text-gray-500">No case type data available for the selected period</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Top Beneficiaries -->
                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6">
                        <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center">
                            <i class="fas fa-users mr-3 text-emerald-600"></i>
                            Top Beneficiaries
                        </h3>
                        <?php if (!empty($top_beneficiaries)): ?>
                            <div class="space-y-4">
                                <?php foreach (array_slice($top_beneficiaries, 0, 5) as $index => $beneficiary): ?>
                                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-xl">
                                        <div class="flex items-center">
                                            <div class="w-8 h-8 bg-emerald-500 rounded-full flex items-center justify-center mr-3">
                                                <span class="text-white font-bold text-sm"><?php echo $index + 1; ?></span>
                                            </div>
                                            <div>
                                                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($beneficiary['first_name'] . ' ' . $beneficiary['last_name']); ?></p>
                                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($beneficiary['member_number']); ?> • <?php echo $beneficiary['case_count']; ?> cases</p>
                                            </div>
                                        </div>
                                        <p class="font-bold text-emerald-600">₵<?php echo number_format($beneficiary['total_received'] ?? 0, 0); ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-8">
                                <i class="fas fa-users text-gray-400 text-3xl mb-3"></i>
                                <p class="text-gray-500">No beneficiary data available for the selected period</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Monthly Trends -->
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 mb-8">
                    <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center">
                        <i class="fas fa-chart-line mr-3 text-purple-600"></i>
                        Monthly Trends
                    </h3>
                    <?php if (!empty($monthly_trends)): ?>
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead>
                                    <tr class="border-b border-gray-200">
                                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Month</th>
                                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Cases</th>
                                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Requested</th>
                                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Disbursed</th>
                                        <th class="text-left py-3 px-4 font-semibold text-gray-700">Success Rate</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <?php foreach ($monthly_trends as $trend): ?>
                                        <?php
                                        $success_rate = $trend['amount_requested'] > 0 ? round(($trend['amount_disbursed'] / $trend['amount_requested']) * 100, 1) : 0;
                                        ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="py-3 px-4 font-medium text-gray-800"><?php echo date('M Y', strtotime($trend['month'] . '-01')); ?></td>
                                            <td class="py-3 px-4 text-gray-600"><?php echo number_format($trend['cases_count']); ?></td>
                                            <td class="py-3 px-4 text-gray-600">₵<?php echo number_format($trend['amount_requested'] ?? 0, 0); ?></td>
                                            <td class="py-3 px-4 text-green-600 font-semibold">₵<?php echo number_format($trend['amount_disbursed'] ?? 0, 0); ?></td>
                                            <td class="py-3 px-4">
                                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full <?php echo $success_rate >= 70 ? 'bg-green-100 text-green-800' : ($success_rate >= 40 ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800'); ?>">
                                                    <?php echo $success_rate; ?>%
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-8">
                            <i class="fas fa-chart-line text-gray-400 text-3xl mb-3"></i>
                            <p class="text-gray-500">No trend data available for the selected period</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Export Options -->
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6">
                    <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center">
                        <i class="fas fa-download mr-3 text-blue-600"></i>
                        Export Reports
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <button onclick="exportToPDF()" class="flex items-center justify-center px-6 py-4 bg-red-50 border border-red-200 rounded-xl hover:bg-red-100 transition-colors group">
                            <i class="fas fa-file-pdf text-red-600 text-xl mr-3 group-hover:scale-110 transition-transform"></i>
                            <div class="text-left">
                                <p class="font-semibold text-gray-800">Export to PDF</p>
                                <p class="text-sm text-gray-600">Printable report</p>
                            </div>
                        </button>

                        <button onclick="exportToExcel()" class="flex items-center justify-center px-6 py-4 bg-green-50 border border-green-200 rounded-xl hover:bg-green-100 transition-colors group">
                            <i class="fas fa-file-excel text-green-600 text-xl mr-3 group-hover:scale-110 transition-transform"></i>
                            <div class="text-left">
                                <p class="font-semibold text-gray-800">Export to Excel</p>
                                <p class="text-sm text-gray-600">Comprehensive spreadsheet</p>
                            </div>
                        </button>

                        <button onclick="window.print()" class="flex items-center justify-center px-6 py-4 bg-blue-50 border border-blue-200 rounded-xl hover:bg-blue-100 transition-colors group">
                            <i class="fas fa-print text-blue-600 text-xl mr-3 group-hover:scale-110 transition-transform"></i>
                            <div class="text-left">
                                <p class="font-semibold text-gray-800">Print Report</p>
                                <p class="text-sm text-gray-600">Direct printing</p>
                            </div>
                        </button>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Hidden data for Excel export -->
<script type="application/json" id="reportData">
{
    "dateRange": {
        "start": "<?php echo htmlspecialchars($start_date); ?>",
        "end": "<?php echo htmlspecialchars($end_date); ?>"
    },
    "statistics": {
        "totalCases": <?php echo $case_stats['total_cases'] ?? 0; ?>,
        "pendingCases": <?php echo $case_stats['pending_cases'] ?? 0; ?>,
        "approvedCases": <?php echo $case_stats['approved_cases'] ?? 0; ?>,
        "disbursedCases": <?php echo $case_stats['disbursed_cases'] ?? 0; ?>,
        "rejectedCases": <?php echo $case_stats['rejected_cases'] ?? 0; ?>,
        "totalRequested": <?php echo $case_stats['total_requested'] ?? 0; ?>,
        "totalApproved": <?php echo $case_stats['total_approved'] ?? 0; ?>,
        "totalDisbursed": <?php echo $case_stats['total_disbursed'] ?? 0; ?>,
        "totalIncome": <?php echo $financial_stats['total_income'] ?? 0; ?>,
        "totalExpenses": <?php echo $financial_stats['total_expenses'] ?? 0; ?>,
        "incomeCount": <?php echo $financial_stats['income_count'] ?? 0; ?>,
        "expenseCount": <?php echo $financial_stats['expense_count'] ?? 0; ?>
    },
    "casesByType": <?php echo json_encode($cases_by_type ?? []); ?>,
    "monthlyTrends": <?php echo json_encode($monthly_trends ?? []); ?>,
    "generatedAt": "<?php echo date('Y-m-d H:i:s'); ?>",
    "generatedBy": "<?php echo htmlspecialchars($_SESSION['username'] ?? 'System'); ?>"
}
</script>

<script>
// Report functionality
document.addEventListener('DOMContentLoaded', function() {
    // Auto-submit form when dates change
    const startDate = document.getElementById('start_date');
    const endDate = document.getElementById('end_date');

    if (startDate && endDate) {
        [startDate, endDate].forEach(input => {
            input.addEventListener('change', function() {
                // Auto-submit after a short delay
                setTimeout(() => {
                    this.closest('form').submit();
                }, 500);
            });
        });
    }
});

// Export functions
function exportToPDF() {
    // Create a printable version
    window.print();
}

function exportToExcel() {
    try {
        // Create a new workbook
        const wb = XLSX.utils.book_new();

        // Get report data from the page
        const reportData = collectReportData();

        // Create worksheets
        createOverviewSheet(wb, reportData);
        createCaseDetailsSheet(wb, reportData);
        createFinancialSummarySheet(wb, reportData);

        // Generate filename with current date
        const now = new Date();
        const dateStr = now.toISOString().split('T')[0];
        const filename = `Welfare_Report_${dateStr}.xlsx`;

        // Write and download the file
        XLSX.writeFile(wb, filename);

        showNotification('Excel report exported successfully!', 'success');
    } catch (error) {
        console.error('Excel export error:', error);
        showNotification('Failed to export Excel report. Please try again.', 'error');
    }
}

// Collect report data from the current page
function collectReportData() {
    // Get data from hidden JSON element
    const reportDataElement = document.getElementById('reportData');
    let serverData = {};

    if (reportDataElement) {
        try {
            serverData = JSON.parse(reportDataElement.textContent);
        } catch (e) {
            console.warn('Failed to parse server data:', e);
        }
    }

    const data = {
        overview: {},
        cases: [],
        financial: {},
        dateRange: serverData.dateRange || {
            start: document.querySelector('input[name="start_date"]')?.value || '',
            end: document.querySelector('input[name="end_date"]')?.value || ''
        },
        statistics: serverData.statistics || {},
        casesByType: serverData.casesByType || [],
        monthlyTrends: serverData.monthlyTrends || [],
        generatedAt: serverData.generatedAt || new Date().toISOString(),
        generatedBy: serverData.generatedBy || 'System'
    };

    // Collect overview statistics from page elements as fallback
    const statCards = document.querySelectorAll('.bg-white.rounded-xl.shadow-sm');
    statCards.forEach(card => {
        const title = card.querySelector('p.text-sm.font-medium')?.textContent?.trim();
        const value = card.querySelector('p.text-2xl.font-bold')?.textContent?.trim();
        if (title && value) {
            data.overview[title] = value;
        }
    });

    // Collect case data from tables if available
    const caseTable = document.querySelector('table');
    if (caseTable) {
        const rows = caseTable.querySelectorAll('tbody tr');
        rows.forEach(row => {
            const cells = row.querySelectorAll('td');
            if (cells.length > 0) {
                const caseData = {
                    caseNumber: cells[0]?.textContent?.trim() || '',
                    member: cells[1]?.textContent?.trim() || '',
                    type: cells[2]?.textContent?.trim() || '',
                    amount: cells[3]?.textContent?.trim() || '',
                    status: cells[4]?.textContent?.trim() || '',
                    date: cells[5]?.textContent?.trim() || ''
                };
                data.cases.push(caseData);
            }
        });
    }

    return data;
}

// Create overview worksheet
function createOverviewSheet(wb, data) {
    const wsData = [
        ['Welfare System Report'],
        ['Generated on:', data.generatedAt || new Date().toLocaleDateString()],
        ['Generated by:', data.generatedBy || 'System'],
        ['Date Range:', `${data.dateRange.start} to ${data.dateRange.end}`],
        [''],
        ['Case Statistics'],
        ['Metric', 'Value']
    ];

    // Add case statistics from server data
    if (data.statistics) {
        wsData.push(['Total Cases', data.statistics.totalCases || 0]);
        wsData.push(['Pending Cases', data.statistics.pendingCases || 0]);
        wsData.push(['Approved Cases', data.statistics.approvedCases || 0]);
        wsData.push(['Disbursed Cases', data.statistics.disbursedCases || 0]);
        wsData.push(['Rejected Cases', data.statistics.rejectedCases || 0]);
        wsData.push(['']);
        wsData.push(['Financial Summary']);
        wsData.push(['Total Requested (GHS)', (data.statistics.totalRequested || 0).toLocaleString()]);
        wsData.push(['Total Approved (GHS)', (data.statistics.totalApproved || 0).toLocaleString()]);
        wsData.push(['Total Disbursed (GHS)', (data.statistics.totalDisbursed || 0).toLocaleString()]);
        wsData.push(['Total Income (GHS)', (data.statistics.totalIncome || 0).toLocaleString()]);
        wsData.push(['Total Expenses (GHS)', (data.statistics.totalExpenses || 0).toLocaleString()]);
    }

    // Add overview data from page elements as fallback
    if (Object.keys(data.overview).length > 0) {
        wsData.push(['']);
        wsData.push(['Additional Metrics']);
        Object.entries(data.overview).forEach(([key, value]) => {
            wsData.push([key, value]);
        });
    }

    // Add case type breakdown if available
    if (data.casesByType && data.casesByType.length > 0) {
        wsData.push(['']);
        wsData.push(['Cases by Type']);
        wsData.push(['Type', 'Count']);
        data.casesByType.forEach(item => {
            wsData.push([item.case_type || item.type, item.count || item.total]);
        });
    }

    const ws = XLSX.utils.aoa_to_sheet(wsData);

    // Set column widths
    ws['!cols'] = [
        { width: 30 },
        { width: 20 }
    ];

    // Style the header
    if (ws['A1']) {
        ws['A1'].s = {
            font: { bold: true, sz: 16 },
            alignment: { horizontal: 'center' }
        };
    }

    XLSX.utils.book_append_sheet(wb, ws, 'Overview');
}

// Create case details worksheet
function createCaseDetailsSheet(wb, data) {
    if (data.cases.length === 0) {
        const wsData = [
            ['Case Details'],
            ['No case data available for the selected date range.']
        ];
        const ws = XLSX.utils.aoa_to_sheet(wsData);
        XLSX.utils.book_append_sheet(wb, ws, 'Case Details');
        return;
    }

    const wsData = [
        ['Case Details'],
        [''],
        ['Case Number', 'Member', 'Type', 'Amount', 'Status', 'Date']
    ];

    // Add case data
    data.cases.forEach(caseItem => {
        wsData.push([
            caseItem.caseNumber,
            caseItem.member,
            caseItem.type,
            caseItem.amount,
            caseItem.status,
            caseItem.date
        ]);
    });

    const ws = XLSX.utils.aoa_to_sheet(wsData);

    // Set column widths
    ws['!cols'] = [
        { width: 15 }, // Case Number
        { width: 25 }, // Member
        { width: 15 }, // Type
        { width: 15 }, // Amount
        { width: 15 }, // Status
        { width: 12 }  // Date
    ];

    // Style the header
    if (ws['A1']) {
        ws['A1'].s = {
            font: { bold: true, sz: 14 },
            alignment: { horizontal: 'center' }
        };
    }

    XLSX.utils.book_append_sheet(wb, ws, 'Case Details');
}

// Create financial summary worksheet
function createFinancialSummarySheet(wb, data) {
    const wsData = [
        ['Financial Summary'],
        ['Generated on:', new Date().toLocaleDateString()],
        ['Date Range:', `${data.dateRange.start} to ${data.dateRange.end}`],
        [''],
        ['Financial Metrics'],
        ['Category', 'Amount (GHS)']
    ];

    // Add financial data from overview
    const financialMetrics = Object.entries(data.overview).filter(([key]) =>
        key.toLowerCase().includes('amount') ||
        key.toLowerCase().includes('total') ||
        key.toLowerCase().includes('income') ||
        key.toLowerCase().includes('expense')
    );

    financialMetrics.forEach(([key, value]) => {
        wsData.push([key, value]);
    });

    // Add summary calculations
    wsData.push([''], ['Summary Calculations']);

    const ws = XLSX.utils.aoa_to_sheet(wsData);

    // Set column widths
    ws['!cols'] = [
        { width: 30 },
        { width: 20 }
    ];

    // Style the header
    if (ws['A1']) {
        ws['A1'].s = {
            font: { bold: true, sz: 14 },
            alignment: { horizontal: 'center' }
        };
    }

    XLSX.utils.book_append_sheet(wb, ws, 'Financial Summary');
}

// Notification function
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 z-50 p-4 rounded-xl shadow-lg transform translate-x-full transition-transform duration-300 ${
        type === 'error' ? 'bg-red-500 text-white' :
        type === 'success' ? 'bg-green-500 text-white' :
        type === 'warning' ? 'bg-amber-500 text-white' :
        'bg-blue-500 text-white'
    }`;
    notification.innerHTML = `
        <div class="flex items-center">
            <i class="fas ${type === 'error' ? 'fa-exclamation-circle' : type === 'success' ? 'fa-check-circle' : type === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle'} mr-2"></i>
            ${message}
        </div>
    `;

    document.body.appendChild(notification);

    // Animate in
    setTimeout(() => {
        notification.classList.remove('translate-x-full');
    }, 100);

    // Animate out
    setTimeout(() => {
        notification.classList.add('translate-x-full');
        setTimeout(() => {
            if (document.body.contains(notification)) {
                document.body.removeChild(notification);
            }
        }, 300);
    }, 5000);
}
</script>

<?php include_once 'includes/footer.php'; ?>
