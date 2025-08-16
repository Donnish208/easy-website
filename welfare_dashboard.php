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

$page_title = 'Welfare Management Dashboard';
$breadcrumb = [
    ['title' => 'Welfare Management']
];

// Get welfare statistics
try {
    // Total cases by status
    $stmt = $db->prepare("
        SELECT 
            status,
            COUNT(*) as count,
            COALESCE(SUM(amount_requested), 0) as total_amount
        FROM welfare_cases 
        GROUP BY status
    ");
    $stmt->execute();
    $case_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Recent cases
    $stmt = $db->prepare("
        SELECT 
            wc.*,
            m.first_name, m.last_name, m.member_number,
            CONCAT(m.first_name, ' ', m.last_name) as member_name
        FROM welfare_cases wc
        JOIN members m ON wc.member_id = m.id
        ORDER BY wc.created_at DESC 
        LIMIT 10
    ");
    $stmt->execute();
    $recent_cases = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Case type statistics
    $stmt = $db->prepare("
        SELECT case_type, COUNT(*) as count 
        FROM welfare_cases 
        GROUP BY case_type 
        ORDER BY count DESC
        LIMIT 5
    ");
    $stmt->execute();
    $type_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Monthly statistics
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as cases_this_month,
            COALESCE(SUM(amount_requested), 0) as amount_this_month
        FROM welfare_cases 
        WHERE MONTH(created_at) = MONTH(CURDATE()) 
        AND YEAR(created_at) = YEAR(CURDATE())
    ");
    $stmt->execute();
    $monthly_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    logError('Welfare dashboard error: ' . $e->getMessage());
    $case_stats = [];
    $recent_cases = [];
    $type_stats = [];
    $monthly_stats = ['cases_this_month' => 0, 'amount_this_month' => 0];
}

include_once 'includes/header.php';
?>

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
                <!-- Page Header -->
                <div class="mb-8">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
                        <div class="mb-6 lg:mb-0">
                            <h1 class="text-4xl font-bold bg-gradient-to-r from-blue-600 via-blue-700 to-indigo-600 bg-clip-text text-transparent mb-3">
                                Welfare Management Dashboard
                            </h1>
                            <p class="text-lg text-gray-600 mb-2">Monitor and manage member welfare assistance programs</p>
                            <div class="flex items-center text-sm text-gray-500">
                                <i class="fas fa-hands-helping mr-2 text-blue-600"></i>
                                <span>This Month: <span class="font-semibold text-gray-700"><?php echo number_format($monthly_stats['cases_this_month']); ?></span> cases</span>
                                <span class="mx-2">•</span>
                                <i class="fas fa-cedi-sign mr-2 text-blue-600"></i>
                                <span>Amount: <span class="font-semibold text-gray-700">₵<?php echo number_format($monthly_stats['amount_this_month'], 2); ?></span></span>
                            </div>
                        </div>
                        <div class="flex flex-col sm:flex-row gap-3">
                            <a href="cases.php" class="inline-flex items-center px-5 py-3 border border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 transition-all duration-200 shadow-md hover:shadow-lg">
                                <i class="fas fa-list mr-2"></i>
                                View All Cases
                            </a>
                            <a href="register.php" class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-blue-500 to-indigo-600 text-white rounded-xl hover:from-blue-600 hover:to-indigo-700 transition-all duration-200 shadow-lg hover:shadow-xl transform hover:-translate-y-0.5">
                                <i class="fas fa-plus mr-2"></i>
                                New Welfare Case
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Case Statistics -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <?php 
                    $status_configs = [
                        'pending' => ['bg' => 'from-amber-500 to-yellow-600', 'icon' => 'fas fa-clock', 'name' => 'Pending Cases'],
                        'approved' => ['bg' => 'from-green-500 to-emerald-600', 'icon' => 'fas fa-check-circle', 'name' => 'Approved Cases'],
                        'rejected' => ['bg' => 'from-red-500 to-rose-600', 'icon' => 'fas fa-times-circle', 'name' => 'Rejected Cases'],
                        'disbursed' => ['bg' => 'from-blue-500 to-indigo-600', 'icon' => 'fas fa-money-bill-wave', 'name' => 'Disbursed Cases'],
                        'closed' => ['bg' => 'from-gray-500 to-gray-600', 'icon' => 'fas fa-flag-checkered', 'name' => 'Closed Cases']
                    ];
                    
                    foreach ($case_stats as $stat): 
                        $config = $status_configs[$stat['status']] ?? ['bg' => 'from-gray-500 to-gray-600', 'icon' => 'fas fa-question-circle', 'name' => ucfirst($stat['status'])];
                    ?>
                        <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 hover:shadow-xl transition-shadow duration-200">
                            <div class="flex items-center">
                                <div class="w-12 h-12 bg-gradient-to-br <?php echo $config['bg']; ?> rounded-xl flex items-center justify-center shadow-lg">
                                    <i class="<?php echo $config['icon']; ?> text-white text-xl"></i>
                                </div>
                                <div class="ml-4">
                                    <p class="text-sm font-medium text-gray-600"><?php echo $config['name']; ?></p>
                                    <p class="text-2xl font-bold text-gray-800"><?php echo number_format($stat['count']); ?></p>
                                    <p class="text-xs text-gray-500">₵<?php echo number_format($stat['total_amount'], 2); ?> total</p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Quick Actions -->
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 mb-8">
                    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-bolt mr-3 text-amber-600"></i>
                        Quick Actions
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <a href="register.php" class="flex items-center p-4 bg-blue-50 rounded-xl hover:bg-blue-100 transition-colors group">
                            <div class="w-10 h-10 bg-blue-500 rounded-lg flex items-center justify-center mr-3 group-hover:scale-110 transition-transform">
                                <i class="fas fa-plus text-white"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-800">Register Case</p>
                                <p class="text-sm text-gray-600">New welfare case</p>
                            </div>
                        </a>
                        
                        <a href="cases.php?status=pending" class="flex items-center p-4 bg-amber-50 rounded-xl hover:bg-amber-100 transition-colors group">
                            <div class="w-10 h-10 bg-amber-500 rounded-lg flex items-center justify-center mr-3 group-hover:scale-110 transition-transform">
                                <i class="fas fa-clock text-white"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-800">Pending Cases</p>
                                <p class="text-sm text-gray-600">Review pending</p>
                            </div>
                        </a>
                        
                        <a href="approvals.php" class="flex items-center p-4 bg-green-50 rounded-xl hover:bg-green-100 transition-colors group">
                            <div class="w-10 h-10 bg-green-500 rounded-lg flex items-center justify-center mr-3 group-hover:scale-110 transition-transform">
                                <i class="fas fa-check text-white"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-800">Approvals</p>
                                <p class="text-sm text-gray-600">Approve cases</p>
                            </div>
                        </a>
                        
                        <a href="reports.php" class="flex items-center p-4 bg-purple-50 rounded-xl hover:bg-purple-100 transition-colors group">
                            <div class="w-10 h-10 bg-purple-500 rounded-lg flex items-center justify-center mr-3 group-hover:scale-110 transition-transform">
                                <i class="fas fa-chart-bar text-white"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-800">Reports</p>
                                <p class="text-sm text-gray-600">View analytics</p>
                            </div>
                        </a>
                    </div>
                </div>
                
                <!-- Success Message -->
                <div class="bg-green-50 border-l-4 border-green-400 p-6 mb-8 rounded-r-xl shadow-lg">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-check-circle text-green-600"></i>
                            </div>
                        </div>
                        <div class="ml-4">
                            <h3 class="text-lg font-semibold text-green-800 mb-1">✅ Welfare Pages Moved Successfully!</h3>
                            <p class="text-green-700 mb-3">All welfare pages are now accessible directly from the main directory.</p>
                            <div class="flex flex-wrap gap-3">
                                <a href="cases.php" class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors duration-200 shadow-md">
                                    <i class="fas fa-clipboard-list mr-2"></i>
                                    Welfare Cases
                                </a>
                                <a href="register.php" class="inline-flex items-center px-4 py-2 bg-white text-green-600 border border-green-600 rounded-lg hover:bg-green-50 transition-colors duration-200 shadow-md">
                                    <i class="fas fa-plus-circle mr-2"></i>
                                    Register Case
                                </a>
                                <a href="approvals.php" class="inline-flex items-center px-4 py-2 bg-white text-green-600 border border-green-600 rounded-lg hover:bg-green-50 transition-colors duration-200 shadow-md">
                                    <i class="fas fa-check-circle mr-2"></i>
                                    Approvals
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>
