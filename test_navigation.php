<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit();
}

include_once 'config/database.php';

$page_title = 'Navigation Test';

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
            <div class="container mx-auto max-w-4xl">
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-8">
                    <h1 class="text-3xl font-bold text-blue-600 mb-6">🧭 Navigation Test Page</h1>
                    
                    <div class="space-y-6">
                        <div class="bg-green-50 border border-green-200 rounded-lg p-6">
                            <h2 class="text-xl font-semibold text-green-800 mb-4">✅ Sidebar Navigation Fixed!</h2>
                            <p class="text-green-700 mb-4">The sidebar navigation has been updated to use correct URL structures.</p>
                            
                            <h3 class="font-semibold text-green-800 mb-2">🔧 What Was Fixed:</h3>
                            <ul class="text-green-700 space-y-1 ml-4">
                                <li>• Updated URL building logic to handle different directory levels</li>
                                <li>• Fixed base path calculation for proper navigation</li>
                                <li>• Ensured all menu items use correct relative paths</li>
                                <li>• Fixed submenu navigation links</li>
                            </ul>
                        </div>
                        
                        <div class="bg-blue-50 border border-blue-200 rounded-lg p-6">
                            <h2 class="text-xl font-semibold text-blue-800 mb-4">📍 Current Location</h2>
                            <div class="text-blue-700 space-y-2">
                                <p><strong>Current File:</strong> <code><?php echo basename($_SERVER['PHP_SELF']); ?></code></p>
                                <p><strong>Current Directory:</strong> <code><?php echo basename(dirname($_SERVER['PHP_SELF'])); ?></code></p>
                                <p><strong>Full Path:</strong> <code><?php echo $_SERVER['PHP_SELF']; ?></code></p>
                                <p><strong>Request URI:</strong> <code><?php echo $_SERVER['REQUEST_URI']; ?></code></p>
                                <p><strong>Base Path:</strong> <code><?php echo getBasePath(); ?></code></p>
                            </div>
                        </div>
                        
                        <div class="bg-purple-50 border border-purple-200 rounded-lg p-6">
                            <h2 class="text-xl font-semibold text-purple-800 mb-4">🎯 Test Navigation</h2>
                            <p class="text-purple-700 mb-4">Click on the sidebar menu items to test the navigation:</p>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <h4 class="font-semibold text-purple-800 mb-2">Members Module:</h4>
                                    <ul class="text-purple-700 space-y-1 text-sm">
                                        <li>• Members List</li>
                                        <li>• Register Member</li>
                                        <li>• Member Profiles</li>
                                        <li>• Emergency Contacts</li>
                                    </ul>
                                </div>
                                
                                <div>
                                    <h4 class="font-semibold text-purple-800 mb-2">Financial Module:</h4>
                                    <ul class="text-purple-700 space-y-1 text-sm">
                                        <li>• Financial Dashboard</li>
                                        <li>• Record Income</li>
                                        <li>• Record Expense</li>
                                    </ul>
                                </div>
                                
                                <div>
                                    <h4 class="font-semibold text-purple-800 mb-2">Welfare Module:</h4>
                                    <ul class="text-purple-700 space-y-1 text-sm">
                                        <li>• Welfare Dashboard</li>
                                        <li>• Welfare Cases</li>
                                        <li>• Register New Case</li>
                                        <li>• Case Approvals</li>
                                        <li>• Welfare Reports</li>
                                    </ul>
                                </div>
                                
                                <div>
                                    <h4 class="font-semibold text-purple-800 mb-2">Other Modules:</h4>
                                    <ul class="text-purple-700 space-y-1 text-sm">
                                        <li>• Reports & Analytics</li>
                                        <li>• User Management</li>
                                        <li>• System Settings</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-amber-50 border border-amber-200 rounded-lg p-6">
                            <h2 class="text-xl font-semibold text-amber-800 mb-4">🔗 Expected URL Patterns</h2>
                            <div class="text-amber-700 space-y-2 text-sm">
                                <p><strong>Main Dashboard:</strong> <code>localhost/welfare/index.php</code></p>
                                <p><strong>Members:</strong> <code>localhost/welfare/members/[page].php</code></p>
                                <p><strong>Financial:</strong> <code>localhost/welfare/financial/[page].php</code></p>
                                <p><strong>Welfare:</strong> <code>localhost/welfare/welfare/[page].php</code></p>
                                <p><strong>Auth:</strong> <code>localhost/welfare/auth/[page].php</code></p>
                            </div>
                        </div>
                        
                        <div class="bg-gray-50 border border-gray-200 rounded-lg p-6">
                            <h2 class="text-xl font-semibold text-gray-800 mb-4">🧪 URL Building Test</h2>
                            <div class="text-gray-700 space-y-2 text-sm">
                                <?php
                                $test_urls = [
                                    'index.php' => 'Main Dashboard',
                                    'members/index.php' => 'Members List',
                                    'members/register.php' => 'Register Member',
                                    'financial/index.php' => 'Financial Dashboard',
                                    'financial/income.php' => 'Record Income',
                                    'welfare/index.php' => 'Welfare Dashboard',
                                    'welfare/cases.php' => 'Welfare Cases',
                                    'welfare/register.php' => 'Register Case',
                                    'auth/logout.php' => 'Logout'
                                ];
                                
                                foreach ($test_urls as $url => $description) {
                                    $built_url = buildUrl($url);
                                    echo "<p><strong>$description:</strong> <code>$url</code> → <code>$built_url</code></p>";
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-8 text-center">
                        <div class="flex flex-wrap justify-center gap-4">
                            <a href="index.php" class="inline-flex items-center px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                                <i class="fas fa-home mr-2"></i>
                                Main Dashboard
                            </a>
                            <a href="members/index.php" class="inline-flex items-center px-6 py-3 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                                <i class="fas fa-users mr-2"></i>
                                Members
                            </a>
                            <a href="financial/index.php" class="inline-flex items-center px-6 py-3 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors">
                                <i class="fas fa-chart-line mr-2"></i>
                                Financial
                            </a>
                            <a href="welfare/index.php" class="inline-flex items-center px-6 py-3 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors">
                                <i class="fas fa-heart mr-2"></i>
                                Welfare
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>
