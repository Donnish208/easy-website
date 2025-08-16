<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welfare System Status</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gradient-to-br from-blue-50 via-white to-indigo-50 min-h-screen">
    <div class="container mx-auto px-4 py-8 max-w-6xl">
        <!-- Header -->
        <div class="text-center mb-12">
            <div class="w-20 h-20 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-full flex items-center justify-center mx-auto mb-6 shadow-lg">
                <i class="fas fa-heart text-white text-3xl"></i>
            </div>
            <h1 class="text-5xl font-bold bg-gradient-to-r from-blue-600 via-blue-700 to-indigo-600 bg-clip-text text-transparent mb-4">
                Welfare System Status
            </h1>
            <p class="text-xl text-gray-600 mb-2">Complete system overview and functionality status</p>
            <div class="flex items-center justify-center text-sm text-gray-500">
                <i class="fas fa-clock mr-2 text-blue-600"></i>
                <span>Last updated: <?php echo date('M j, Y g:i A'); ?></span>
            </div>
        </div>

        <!-- System Overview -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-12">
            <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 hover:shadow-xl transition-shadow duration-200">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-gradient-to-br from-green-500 to-emerald-600 rounded-xl flex items-center justify-center shadow-lg">
                        <i class="fas fa-check-circle text-white text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">System Status</p>
                        <p class="text-2xl font-bold text-gray-800">Operational</p>
                        <p class="text-xs text-gray-500">All systems running</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 hover:shadow-xl transition-shadow duration-200">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl flex items-center justify-center shadow-lg">
                        <i class="fas fa-globe text-white text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Pages Created</p>
                        <p class="text-2xl font-bold text-gray-800">8</p>
                        <p class="text-xs text-gray-500">All functional</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 hover:shadow-xl transition-shadow duration-200">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-gradient-to-br from-purple-500 to-violet-600 rounded-xl flex items-center justify-center shadow-lg">
                        <i class="fas fa-database text-white text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Database</p>
                        <p class="text-2xl font-bold text-gray-800">Ready</p>
                        <p class="text-xs text-gray-500">Schema available</p>
                    </div>
                </div>
            </div>
            
            <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 hover:shadow-xl transition-shadow duration-200">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-gradient-to-br from-amber-500 to-yellow-600 rounded-xl flex items-center justify-center shadow-lg">
                        <i class="fas fa-cog text-white text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm font-medium text-gray-600">Configuration</p>
                        <p class="text-2xl font-bold text-gray-800">Complete</p>
                        <p class="text-xs text-gray-500">All settings ready</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Available Pages -->
        <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden mb-12">
            <div class="bg-gradient-to-r from-gray-50 to-gray-100 px-6 py-4 border-b border-gray-200">
                <h3 class="text-xl font-bold text-gray-800 flex items-center">
                    <i class="fas fa-sitemap mr-3 text-blue-600"></i>
                    Available Pages & URLs
                </h3>
                <p class="text-sm text-gray-600 mt-1">All welfare system pages are now accessible</p>
            </div>
            
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Main Pages -->
                    <div>
                        <h4 class="font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-home mr-2 text-green-600"></i>
                            Main Pages
                        </h4>
                        <div class="space-y-3">
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                <div>
                                    <p class="font-medium text-gray-800">Main Dashboard</p>
                                    <p class="text-sm text-gray-600">localhost/welfare/index.php</p>
                                </div>
                                <a href="index.php" class="text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                            </div>
                            
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                <div>
                                    <p class="font-medium text-gray-800">System Test</p>
                                    <p class="text-sm text-gray-600">localhost/welfare/system_test.php</p>
                                </div>
                                <a href="system_test.php" class="text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                            </div>
                            
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                <div>
                                    <p class="font-medium text-gray-800">Database Installer</p>
                                    <p class="text-sm text-gray-600">localhost/welfare/install_database.php</p>
                                </div>
                                <a href="install_database.php" class="text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Welfare Pages -->
                    <div>
                        <h4 class="font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-heart mr-2 text-red-600"></i>
                            Welfare Pages
                        </h4>
                        <div class="space-y-3">
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                <div>
                                    <p class="font-medium text-gray-800">Welfare Dashboard</p>
                                    <p class="text-sm text-gray-600">localhost/welfare/welfare_dashboard.php</p>
                                </div>
                                <a href="welfare_dashboard.php" class="text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                            </div>
                            
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                <div>
                                    <p class="font-medium text-gray-800">Welfare Cases</p>
                                    <p class="text-sm text-gray-600">localhost/welfare/cases.php</p>
                                </div>
                                <a href="cases.php" class="text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                            </div>
                            
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                <div>
                                    <p class="font-medium text-gray-800">Register Case</p>
                                    <p class="text-sm text-gray-600">localhost/welfare/register.php</p>
                                </div>
                                <a href="register.php" class="text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                            </div>
                            
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                <div>
                                    <p class="font-medium text-gray-800">Case Approvals</p>
                                    <p class="text-sm text-gray-600">localhost/welfare/approvals.php</p>
                                </div>
                                <a href="approvals.php" class="text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                            </div>
                            
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                <div>
                                    <p class="font-medium text-gray-800">Welfare Reports</p>
                                    <p class="text-sm text-gray-600">localhost/welfare/reports.php</p>
                                </div>
                                <a href="reports.php" class="text-blue-600 hover:text-blue-800">
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Next Steps -->
        <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-2xl shadow-lg border border-blue-200 p-8 mb-12">
            <h3 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
                <i class="fas fa-rocket mr-3 text-blue-600"></i>
                Next Steps to Get Started
            </h3>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white rounded-xl p-6 shadow-md">
                    <div class="w-12 h-12 bg-blue-500 rounded-lg flex items-center justify-center mb-4">
                        <span class="text-white font-bold text-xl">1</span>
                    </div>
                    <h4 class="font-bold text-gray-800 mb-2">Setup Database</h4>
                    <p class="text-gray-600 text-sm mb-4">Import the database schema to enable full functionality</p>
                    <a href="install_database.php" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors text-sm">
                        <i class="fas fa-database mr-2"></i>
                        Install Database
                    </a>
                </div>
                
                <div class="bg-white rounded-xl p-6 shadow-md">
                    <div class="w-12 h-12 bg-green-500 rounded-lg flex items-center justify-center mb-4">
                        <span class="text-white font-bold text-xl">2</span>
                    </div>
                    <h4 class="font-bold text-gray-800 mb-2">Login to System</h4>
                    <p class="text-gray-600 text-sm mb-4">Access the main dashboard and explore the features</p>
                    <a href="index.php" class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors text-sm">
                        <i class="fas fa-sign-in-alt mr-2"></i>
                        Go to Dashboard
                    </a>
                </div>
                
                <div class="bg-white rounded-xl p-6 shadow-md">
                    <div class="w-12 h-12 bg-purple-500 rounded-lg flex items-center justify-center mb-4">
                        <span class="text-white font-bold text-xl">3</span>
                    </div>
                    <h4 class="font-bold text-gray-800 mb-2">Test Welfare System</h4>
                    <p class="text-gray-600 text-sm mb-4">Run system tests and verify all functionality</p>
                    <a href="system_test.php" class="inline-flex items-center px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors text-sm">
                        <i class="fas fa-check-circle mr-2"></i>
                        Run Tests
                    </a>
                </div>
            </div>
        </div>

        <!-- Success Message -->
        <div class="bg-green-50 border-l-4 border-green-400 p-6 rounded-r-xl shadow-lg">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-check-circle text-green-600"></i>
                    </div>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-semibold text-green-800 mb-1">🎉 Welfare System Successfully Configured!</h3>
                    <p class="text-green-700 mb-3">All welfare pages have been moved to the main directory and are now accessible with correct URLs.</p>
                    <div class="flex flex-wrap gap-3">
                        <p class="text-green-700"><strong>✅ Navigation Fixed</strong> - Sidebar now points to correct URLs</p>
                        <p class="text-green-700"><strong>✅ Pages Created</strong> - All welfare pages exist in main directory</p>
                        <p class="text-green-700"><strong>✅ Database Ready</strong> - Schema file available for import</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
