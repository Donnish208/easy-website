<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit();
}

include_once 'config/database.php';

$page_title = 'System Test & Verification';

// Test database connection and tables
$db_status = [];
$table_tests = [];

try {
    // Test database connection
    $db_status['connection'] = $db ? 'Connected' : 'Failed';
    
    // Test tables existence
    $tables = ['users', 'members', 'welfare_cases'];
    foreach ($tables as $table) {
        try {
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM $table");
            $stmt->execute();
            $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            $table_tests[$table] = ['status' => 'exists', 'count' => $count];
        } catch (PDOException $e) {
            $table_tests[$table] = ['status' => 'missing', 'error' => $e->getMessage()];
        }
    }
    
    // Test sample data
    $sample_data = [];
    if (isset($table_tests['members']) && $table_tests['members']['status'] === 'exists') {
        $stmt = $db->prepare("SELECT * FROM members LIMIT 3");
        $stmt->execute();
        $sample_data['members'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    if (isset($table_tests['welfare_cases']) && $table_tests['welfare_cases']['status'] === 'exists') {
        $stmt = $db->prepare("SELECT * FROM welfare_cases LIMIT 3");
        $stmt->execute();
        $sample_data['welfare_cases'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
} catch (PDOException $e) {
    $db_status['connection'] = 'Error: ' . $e->getMessage();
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
                    <h1 class="text-4xl font-bold bg-gradient-to-r from-green-600 via-green-700 to-emerald-600 bg-clip-text text-transparent mb-3">
                        System Test & Verification
                    </h1>
                    <p class="text-lg text-gray-600 mb-2">Complete system status and functionality verification</p>
                    <div class="flex items-center text-sm text-gray-500">
                        <i class="fas fa-check-circle mr-2 text-green-600"></i>
                        <span>Last updated: <?php echo date('M j, Y g:i A'); ?></span>
                    </div>
                </div>
                
                <!-- Database Status -->
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 mb-8">
                    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-database mr-3 text-blue-600"></i>
                        Database Status
                    </h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="bg-gray-50 rounded-lg p-4">
                            <h4 class="font-semibold text-gray-800 mb-2">Connection Status</h4>
                            <div class="flex items-center">
                                <?php if ($db_status['connection'] === 'Connected'): ?>
                                    <div class="w-3 h-3 bg-green-500 rounded-full mr-2"></div>
                                    <span class="text-green-700 font-medium">Connected Successfully</span>
                                <?php else: ?>
                                    <div class="w-3 h-3 bg-red-500 rounded-full mr-2"></div>
                                    <span class="text-red-700 font-medium"><?php echo $db_status['connection']; ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="bg-gray-50 rounded-lg p-4">
                            <h4 class="font-semibold text-gray-800 mb-2">Database Info</h4>
                            <div class="text-sm text-gray-600 space-y-1">
                                <p><strong>Host:</strong> <?php echo DB_HOST; ?></p>
                                <p><strong>Database:</strong> <?php echo DB_NAME; ?></p>
                                <p><strong>User:</strong> <?php echo DB_USER; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Table Status -->
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 mb-8">
                    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-table mr-3 text-purple-600"></i>
                        Table Status
                    </h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <?php foreach ($table_tests as $table => $test): ?>
                            <div class="bg-gray-50 rounded-lg p-4">
                                <div class="flex items-center justify-between mb-2">
                                    <h4 class="font-semibold text-gray-800"><?php echo ucfirst($table); ?></h4>
                                    <?php if ($test['status'] === 'exists'): ?>
                                        <div class="w-3 h-3 bg-green-500 rounded-full"></div>
                                    <?php else: ?>
                                        <div class="w-3 h-3 bg-red-500 rounded-full"></div>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if ($test['status'] === 'exists'): ?>
                                    <p class="text-sm text-green-700">✅ Table exists</p>
                                    <p class="text-sm text-gray-600">Records: <?php echo number_format($test['count']); ?></p>
                                <?php else: ?>
                                    <p class="text-sm text-red-700">❌ Table missing</p>
                                    <p class="text-xs text-gray-500"><?php echo $test['error']; ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Page Status -->
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 mb-8">
                    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-globe mr-3 text-green-600"></i>
                        Page Status
                    </h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <?php
                        $pages = [
                            'index.php' => 'Main Dashboard',
                            'welfare_dashboard.php' => 'Welfare Dashboard',
                            'cases.php' => 'Welfare Cases',
                            'register.php' => 'Register Case',
                            'approvals.php' => 'Case Approvals',
                            'reports.php' => 'Welfare Reports',
                            'members/index.php' => 'Members List',
                            'financial/index.php' => 'Financial Dashboard'
                        ];
                        
                        foreach ($pages as $page => $title):
                            $exists = file_exists($page);
                        ?>
                            <div class="bg-gray-50 rounded-lg p-4">
                                <div class="flex items-center justify-between mb-2">
                                    <h4 class="font-semibold text-gray-800 text-sm"><?php echo $title; ?></h4>
                                    <?php if ($exists): ?>
                                        <div class="w-3 h-3 bg-green-500 rounded-full"></div>
                                    <?php else: ?>
                                        <div class="w-3 h-3 bg-red-500 rounded-full"></div>
                                    <?php endif; ?>
                                </div>
                                
                                <p class="text-xs text-gray-600 mb-2"><?php echo $page; ?></p>
                                
                                <?php if ($exists): ?>
                                    <a href="<?php echo $page; ?>" class="text-xs text-blue-600 hover:text-blue-800">→ Test Page</a>
                                <?php else: ?>
                                    <span class="text-xs text-red-600">Missing</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Sample Data -->
                <?php if (!empty($sample_data)): ?>
                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 mb-8">
                        <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-eye mr-3 text-indigo-600"></i>
                            Sample Data Preview
                        </h3>
                        
                        <?php if (isset($sample_data['members'])): ?>
                            <div class="mb-6">
                                <h4 class="font-semibold text-gray-800 mb-3">Sample Members</h4>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full bg-gray-50 rounded-lg">
                                        <thead class="bg-gray-100">
                                            <tr>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Member #</th>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($sample_data['members'] as $member): ?>
                                                <tr class="border-t border-gray-200">
                                                    <td class="px-4 py-2 text-sm text-gray-900"><?php echo $member['member_number']; ?></td>
                                                    <td class="px-4 py-2 text-sm text-gray-900"><?php echo $member['first_name'] . ' ' . $member['last_name']; ?></td>
                                                    <td class="px-4 py-2 text-sm text-gray-900"><?php echo $member['email']; ?></td>
                                                    <td class="px-4 py-2 text-sm">
                                                        <span class="px-2 py-1 text-xs rounded-full <?php echo $member['membership_status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; ?>">
                                                            <?php echo ucfirst($member['membership_status']); ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($sample_data['welfare_cases'])): ?>
                            <div>
                                <h4 class="font-semibold text-gray-800 mb-3">Sample Welfare Cases</h4>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full bg-gray-50 rounded-lg">
                                        <thead class="bg-gray-100">
                                            <tr>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Case #</th>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Amount</th>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($sample_data['welfare_cases'] as $case): ?>
                                                <tr class="border-t border-gray-200">
                                                    <td class="px-4 py-2 text-sm text-gray-900"><?php echo $case['case_number']; ?></td>
                                                    <td class="px-4 py-2 text-sm text-gray-900"><?php echo $case['title']; ?></td>
                                                    <td class="px-4 py-2 text-sm text-gray-900"><?php echo ucfirst($case['case_type']); ?></td>
                                                    <td class="px-4 py-2 text-sm text-gray-900">₦<?php echo number_format($case['amount_requested'], 2); ?></td>
                                                    <td class="px-4 py-2 text-sm">
                                                        <span class="px-2 py-1 text-xs rounded-full <?php 
                                                            echo $case['status'] === 'approved' ? 'bg-green-100 text-green-800' : 
                                                                ($case['status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800'); 
                                                        ?>">
                                                            <?php echo ucfirst($case['status']); ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Action Buttons -->
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6">
                    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-tools mr-3 text-orange-600"></i>
                        System Actions
                    </h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <a href="install_database.php" class="flex items-center p-4 bg-blue-50 rounded-xl hover:bg-blue-100 transition-colors group">
                            <div class="w-10 h-10 bg-blue-500 rounded-lg flex items-center justify-center mr-3 group-hover:scale-110 transition-transform">
                                <i class="fas fa-database text-white"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-800">Setup Database</p>
                                <p class="text-sm text-gray-600">Install/reinstall DB</p>
                            </div>
                        </a>
                        
                        <a href="welfare_dashboard.php" class="flex items-center p-4 bg-green-50 rounded-xl hover:bg-green-100 transition-colors group">
                            <div class="w-10 h-10 bg-green-500 rounded-lg flex items-center justify-center mr-3 group-hover:scale-110 transition-transform">
                                <i class="fas fa-heart text-white"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-800">Welfare Dashboard</p>
                                <p class="text-sm text-gray-600">Main welfare page</p>
                            </div>
                        </a>
                        
                        <a href="cases.php" class="flex items-center p-4 bg-purple-50 rounded-xl hover:bg-purple-100 transition-colors group">
                            <div class="w-10 h-10 bg-purple-500 rounded-lg flex items-center justify-center mr-3 group-hover:scale-110 transition-transform">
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
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>
