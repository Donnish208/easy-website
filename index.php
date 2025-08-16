<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit();
}

include_once 'config/database.php';
include_once 'includes/header.php';
?>

<div class="flex h-screen bg-gray-100">
    <!-- Sidebar -->
    <?php include_once 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col overflow-hidden">
        <!-- Top Navigation -->
        <?php include_once 'includes/navbar.php'; ?>

        <!-- Dashboard Content -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gradient-to-br from-gray-50 via-white to-gray-100 p-6">
            <div class="container mx-auto max-w-7xl">
                <!-- Dashboard Header -->
                <div class="mb-8">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
                        <div class="mb-4 lg:mb-0">
                            <h1 class="text-4xl font-bold bg-gradient-to-r from-green-600 via-green-700 to-emerald-600 bg-clip-text text-transparent mb-3">
                                Dashboard Overview
                            </h1>
                            <p class="text-lg text-gray-600 mb-2">Welcome back, <span class="font-semibold text-gray-800"><?php echo htmlspecialchars($_SESSION['username']); ?></span>!</p>
                            <p class="text-sm text-gray-500 flex items-center">
                                <i class="fas fa-calendar-alt mr-2 text-green-600"></i>
                                <?php echo date('l, F j, Y'); ?>
                                <span class="mx-2">•</span>
                                <i class="fas fa-clock mr-2 text-green-600"></i>
                                <span id="current-time"><?php echo date('g:i A'); ?></span>
                            </p>
                        </div>
                        <div class="flex items-center space-x-4">
                            <div class="hidden lg:block text-right">
                                <p class="text-sm text-gray-500">Your Role</p>
                                <p class="text-lg font-semibold text-gray-800 capitalize"><?php echo htmlspecialchars($_SESSION['role']); ?></p>
                            </div>
                            <div class="w-16 h-16 bg-gradient-to-br from-green-500 to-emerald-600 rounded-2xl flex items-center justify-center shadow-lg transform hover:scale-105 transition-transform duration-200">
                                <span class="text-white text-xl font-bold">
                                    <?php echo strtoupper(substr($_SESSION['username'], 0, 2)); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Stats -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <!-- Total Members -->
                    <div class="group relative bg-white rounded-2xl shadow-lg hover:shadow-2xl transition-all duration-300 p-6 border border-gray-100 overflow-hidden">
                        <div class="absolute inset-0 bg-gradient-to-br from-green-50 to-emerald-50 opacity-50"></div>
                        <div class="absolute top-0 right-0 w-24 h-24 bg-gradient-to-br from-green-400 to-emerald-500 rounded-full -mr-12 -mt-12 opacity-10 group-hover:opacity-20 transition-opacity"></div>
                        <div class="relative">
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-14 h-14 bg-gradient-to-br from-green-500 to-emerald-600 rounded-xl flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform duration-200">
                                    <i class="fas fa-users text-white text-xl"></i>
                                </div>
                                <div class="text-right">
                                    <span class="text-xs font-medium text-green-600 bg-green-100 px-2 py-1 rounded-full">Active</span>
                                </div>
                            </div>
                            <h3 class="text-gray-600 text-sm font-medium mb-2">Total Members</h3>
                            <p class="text-3xl font-bold text-gray-800 mb-2" id="total-members">
                                <span class="loading-placeholder">0</span>
                            </p>
                            <div class="flex items-center text-sm">
                                <span class="text-green-600 font-semibold">+12%</span>
                                <span class="text-gray-500 ml-1">from last month</span>
                            </div>
                        </div>
                    </div>

                    <!-- Active Cases -->
                    <div class="group relative bg-white rounded-2xl shadow-lg hover:shadow-2xl transition-all duration-300 p-6 border border-gray-100 overflow-hidden">
                        <div class="absolute inset-0 bg-gradient-to-br from-blue-50 to-indigo-50 opacity-50"></div>
                        <div class="absolute top-0 right-0 w-24 h-24 bg-gradient-to-br from-blue-400 to-indigo-500 rounded-full -mr-12 -mt-12 opacity-10 group-hover:opacity-20 transition-opacity"></div>
                        <div class="relative">
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-14 h-14 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform duration-200">
                                    <i class="fas fa-heart text-white text-xl"></i>
                                </div>
                                <div class="text-right">
                                    <span class="text-xs font-medium text-blue-600 bg-blue-100 px-2 py-1 rounded-full">Pending</span>
                                </div>
                            </div>
                            <h3 class="text-gray-600 text-sm font-medium mb-2">Active Cases</h3>
                            <p class="text-3xl font-bold text-gray-800 mb-2" id="active-cases">
                                <span class="loading-placeholder">0</span>
                            </p>
                            <div class="flex items-center text-sm">
                                <span class="text-blue-600 font-semibold">3 urgent</span>
                                <span class="text-gray-500 ml-1">need attention</span>
                            </div>
                        </div>
                    </div>

                    <!-- Monthly Income -->
                    <div class="group relative bg-white rounded-2xl shadow-lg hover:shadow-2xl transition-all duration-300 p-6 border border-gray-100 overflow-hidden">
                        <div class="absolute inset-0 bg-gradient-to-br from-amber-50 to-yellow-50 opacity-50"></div>
                        <div class="absolute top-0 right-0 w-24 h-24 bg-gradient-to-br from-amber-400 to-yellow-500 rounded-full -mr-12 -mt-12 opacity-10 group-hover:opacity-20 transition-opacity"></div>
                        <div class="relative">
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-14 h-14 bg-gradient-to-br from-amber-500 to-yellow-600 rounded-xl flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform duration-200">
                                    <i class="fas fa-chart-line text-white text-xl"></i>
                                </div>
                                <div class="text-right">
                                    <span class="text-xs font-medium text-amber-600 bg-amber-100 px-2 py-1 rounded-full">This Month</span>
                                </div>
                            </div>
                            <h3 class="text-gray-600 text-sm font-medium mb-2">Monthly Income</h3>
                            <p class="text-3xl font-bold text-gray-800 mb-2" id="monthly-income">
                                <span class="loading-placeholder">₦0</span>
                            </p>
                            <div class="flex items-center text-sm">
                                <span class="text-amber-600 font-semibold">+8.2%</span>
                                <span class="text-gray-500 ml-1">vs last month</span>
                            </div>
                        </div>
                    </div>

                    <!-- Pending Approvals -->
                    <div class="group relative bg-white rounded-2xl shadow-lg hover:shadow-2xl transition-all duration-300 p-6 border border-gray-100 overflow-hidden">
                        <div class="absolute inset-0 bg-gradient-to-br from-red-50 to-rose-50 opacity-50"></div>
                        <div class="absolute top-0 right-0 w-24 h-24 bg-gradient-to-br from-red-400 to-rose-500 rounded-full -mr-12 -mt-12 opacity-10 group-hover:opacity-20 transition-opacity"></div>
                        <div class="relative">
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-14 h-14 bg-gradient-to-br from-red-500 to-rose-600 rounded-xl flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform duration-200">
                                    <i class="fas fa-clock text-white text-xl"></i>
                                </div>
                                <div class="text-right">
                                    <span class="text-xs font-medium text-red-600 bg-red-100 px-2 py-1 rounded-full">Urgent</span>
                                </div>
                            </div>
                            <h3 class="text-gray-600 text-sm font-medium mb-2">Pending Approvals</h3>
                            <p class="text-3xl font-bold text-gray-800 mb-2" id="pending-approvals">
                                <span class="loading-placeholder">0</span>
                            </p>
                            <div class="flex items-center text-sm">
                                <span class="text-red-600 font-semibold">2 overdue</span>
                                <span class="text-gray-500 ml-1">require action</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions Bar -->
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 mb-8">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
                        <div class="mb-4 lg:mb-0">
                            <h3 class="text-xl font-bold text-gray-800 mb-2">Quick Actions</h3>
                            <p class="text-gray-600">Frequently used actions for faster workflow</p>
                        </div>
                        <div class="flex flex-wrap gap-3">
                            <a href="members/register.php" class="inline-flex items-center px-5 py-3 bg-gradient-to-r from-green-500 to-emerald-600 text-white rounded-xl hover:from-green-600 hover:to-emerald-700 transition-all duration-200 shadow-lg hover:shadow-xl transform hover:-translate-y-0.5">
                                <i class="fas fa-user-plus mr-2"></i>
                                Add Member
                            </a>
                            <a href="welfare/register.php" class="inline-flex items-center px-5 py-3 bg-gradient-to-r from-blue-500 to-indigo-600 text-white rounded-xl hover:from-blue-600 hover:to-indigo-700 transition-all duration-200 shadow-lg hover:shadow-xl transform hover:-translate-y-0.5">
                                <i class="fas fa-heart mr-2"></i>
                                New Case
                            </a>
                            <a href="financial/income.php" class="inline-flex items-center px-5 py-3 bg-gradient-to-r from-amber-500 to-yellow-600 text-white rounded-xl hover:from-amber-600 hover:to-yellow-700 transition-all duration-200 shadow-lg hover:shadow-xl transform hover:-translate-y-0.5">
                                <i class="fas fa-plus mr-2"></i>
                                Record Income
                            </a>
                            <a href="reports/custom.php" class="inline-flex items-center px-5 py-3 bg-gradient-to-r from-purple-500 to-violet-600 text-white rounded-xl hover:from-purple-600 hover:to-violet-700 transition-all duration-200 shadow-lg hover:shadow-xl transform hover:-translate-y-0.5">
                                <i class="fas fa-chart-bar mr-2"></i>
                                Reports
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Main Content Grid -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                    <!-- Recent Activity -->
                    <div class="lg:col-span-2 bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
                        <div class="bg-gradient-to-r from-gray-50 to-gray-100 px-6 py-4 border-b border-gray-200">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="text-xl font-bold text-gray-800 flex items-center">
                                        <i class="fas fa-history mr-3 text-green-600"></i>
                                        Recent Activity
                                    </h3>
                                    <p class="text-sm text-gray-600 mt-1">Latest updates and actions in your system</p>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <button class="p-2 text-gray-500 hover:text-green-600 hover:bg-green-50 rounded-lg transition-colors duration-200" title="Refresh">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                    <button class="p-2 text-gray-500 hover:text-green-600 hover:bg-green-50 rounded-lg transition-colors duration-200" title="Filter">
                                        <i class="fas fa-filter"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="p-6 max-h-96 overflow-y-auto custom-scrollbar">
                            <div id="recent-activity" class="space-y-4">
                                <!-- Loading state -->
                                <div class="flex items-center justify-center py-12">
                                    <div class="text-center">
                                        <div class="w-16 h-16 bg-gradient-to-br from-green-100 to-emerald-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                            <i class="fas fa-spinner fa-spin text-green-600 text-2xl"></i>
                                        </div>
                                        <p class="text-gray-500 font-medium">Loading recent activity...</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Notifications -->
                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
                        <div class="bg-gradient-to-r from-gray-50 to-gray-100 px-6 py-4 border-b border-gray-200">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="text-xl font-bold text-gray-800 flex items-center">
                                        <i class="fas fa-bell mr-3 text-amber-600"></i>
                                        Notifications
                                    </h3>
                                    <p class="text-sm text-gray-600 mt-1">Important alerts and updates</p>
                                </div>
                                <span class="bg-red-100 text-red-600 text-xs font-bold px-3 py-1 rounded-full" id="notification-count">0</span>
                            </div>
                        </div>
                        <div class="p-6 max-h-96 overflow-y-auto custom-scrollbar">
                            <div id="notifications" class="space-y-4">
                                <!-- Loading state -->
                                <div class="flex items-center justify-center py-12">
                                    <div class="text-center">
                                        <div class="w-16 h-16 bg-gradient-to-br from-amber-100 to-yellow-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                            <i class="fas fa-spinner fa-spin text-amber-600 text-2xl"></i>
                                        </div>
                                        <p class="text-gray-500 font-medium">Loading notifications...</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Additional Insights -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Financial Overview -->
                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6">
                        <div class="flex items-center justify-between mb-6">
                            <div>
                                <h3 class="text-xl font-bold text-gray-800 flex items-center">
                                    <i class="fas fa-chart-line mr-3 text-green-600"></i>
                                    Financial Overview
                                </h3>
                                <p class="text-sm text-gray-600 mt-1">Income vs Expenses (Last 6 months)</p>
                            </div>
                            <div class="flex items-center space-x-2">
                                <select class="text-sm border border-gray-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500">
                                    <option>Last 6 months</option>
                                    <option>Last 12 months</option>
                                    <option>This year</option>
                                </select>
                            </div>
                        </div>
                        <div class="h-64 bg-gradient-to-br from-gray-50 to-gray-100 rounded-xl flex items-center justify-center">
                            <canvas id="financialChart" width="400" height="200"></canvas>
                        </div>
                    </div>

                    <!-- Member Growth -->
                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6">
                        <div class="flex items-center justify-between mb-6">
                            <div>
                                <h3 class="text-xl font-bold text-gray-800 flex items-center">
                                    <i class="fas fa-users mr-3 text-blue-600"></i>
                                    Member Growth
                                </h3>
                                <p class="text-sm text-gray-600 mt-1">New member registrations over time</p>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="text-sm text-green-600 font-semibold bg-green-100 px-3 py-1 rounded-full">+12% this month</span>
                            </div>
                        </div>
                        <div class="h-64 bg-gradient-to-br from-gray-50 to-gray-100 rounded-xl flex items-center justify-center">
                            <canvas id="memberChart" width="400" height="200"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
// Load dashboard data
document.addEventListener('DOMContentLoaded', function() {
    loadDashboardStats();
    loadRecentActivity();
    loadNotifications();
});

function loadDashboardStats() {
    fetch('api/dashboard/stats.php')
        .then(response => response.json())
        .then(data => {
            // Animate numbers with modern counter effect
            animateCounter('total-members', data.total_members || 0);
            animateCounter('active-cases', data.active_cases || 0);
            animateCounter('pending-approvals', data.pending_approvals || 0);

            // Format currency properly
            const income = parseFloat(data.monthly_income || 0);
            document.getElementById('monthly-income').innerHTML = `<span class="loading-placeholder">₵${income.toLocaleString('en-GH', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            })}</span>`;
        })
        .catch(error => {
            console.error('Error loading stats:', error);
            // Show error state
            ['total-members', 'active-cases', 'monthly-income', 'pending-approvals'].forEach(id => {
                document.getElementById(id).innerHTML = '<span class="text-red-500 text-sm">Error</span>';
            });
        });
}

function animateCounter(elementId, targetValue) {
    const element = document.getElementById(elementId);
    const placeholder = element.querySelector('.loading-placeholder');
    if (!placeholder) return;

    const startValue = 0;
    const duration = 1500;
    const startTime = performance.now();

    function updateCounter(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);

        // Easing function for smooth animation
        const easeOutCubic = 1 - Math.pow(1 - progress, 3);
        const currentValue = Math.round(startValue + (targetValue - startValue) * easeOutCubic);

        placeholder.textContent = currentValue.toLocaleString();

        if (progress < 1) {
            requestAnimationFrame(updateCounter);
        }
    }

    requestAnimationFrame(updateCounter);
}

function loadRecentActivity() {
    fetch('api/dashboard/recent-activity.php')
        .then(response => response.json())
        .then(data => {
            const container = document.getElementById('recent-activity');
            container.innerHTML = '';

            if (data.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-12">
                        <div class="w-20 h-20 bg-gradient-to-br from-gray-100 to-gray-200 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-history text-gray-400 text-2xl"></i>
                        </div>
                        <h4 class="text-lg font-semibold text-gray-600 mb-2">No Recent Activity</h4>
                        <p class="text-gray-500 text-sm">Activity will appear here as you use the system</p>
                    </div>
                `;
                return;
            }

            data.forEach((activity, index) => {
                const item = document.createElement('div');
                item.className = 'group flex items-start space-x-4 p-4 hover:bg-gradient-to-r hover:from-green-50 hover:to-emerald-50 rounded-xl transition-all duration-200 border border-transparent hover:border-green-100';
                item.style.animationDelay = `${index * 100}ms`;
                item.classList.add('fade-in-up');

                // Icon colors based on activity type
                const iconStyles = {
                    'fa-user-plus': 'bg-gradient-to-br from-green-500 to-emerald-600 text-white',
                    'fa-heart': 'bg-gradient-to-br from-red-500 to-rose-600 text-white',
                    'fa-plus-circle': 'bg-gradient-to-br from-blue-500 to-indigo-600 text-white',
                    'fa-minus-circle': 'bg-gradient-to-br from-amber-500 to-yellow-600 text-white'
                };
                const iconStyle = iconStyles[activity.icon] || 'bg-gradient-to-br from-gray-500 to-gray-600 text-white';

                item.innerHTML = `
                    <div class="flex-shrink-0">
                        <div class="w-12 h-12 ${iconStyle} rounded-xl flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform duration-200">
                            <i class="fas ${activity.icon}"></i>
                        </div>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-gray-800 mb-1 group-hover:text-green-700 transition-colors">${activity.description}</p>
                        <p class="text-xs text-gray-500 flex items-center">
                            <i class="fas fa-clock mr-1"></i>
                            ${activity.time}
                        </p>
                    </div>
                    <div class="flex-shrink-0 opacity-0 group-hover:opacity-100 transition-opacity">
                        <button class="p-2 text-gray-400 hover:text-green-600 rounded-lg hover:bg-green-50 transition-colors">
                            <i class="fas fa-external-link-alt text-xs"></i>
                        </button>
                    </div>
                `;
                container.appendChild(item);
            });
        })
        .catch(error => {
            console.error('Error loading activity:', error);
            const container = document.getElementById('recent-activity');
            container.innerHTML = `
                <div class="text-center py-12">
                    <div class="w-20 h-20 bg-gradient-to-br from-red-100 to-rose-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-exclamation-triangle text-red-500 text-2xl"></i>
                    </div>
                    <h4 class="text-lg font-semibold text-red-600 mb-2">Failed to Load Activity</h4>
                    <button onclick="loadRecentActivity()" class="text-red-600 text-sm hover:underline font-medium">Try Again</button>
                </div>
            `;
        });
}

function loadNotifications() {
    fetch('api/dashboard/notifications.php')
        .then(response => response.json())
        .then(data => {
            const container = document.getElementById('notifications');
            const countBadge = document.getElementById('notification-count');
            container.innerHTML = '';

            if (data.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-12">
                        <div class="w-20 h-20 bg-gradient-to-br from-gray-100 to-gray-200 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-bell-slash text-gray-400 text-2xl"></i>
                        </div>
                        <h4 class="text-lg font-semibold text-gray-600 mb-2">All Clear!</h4>
                        <p class="text-gray-500 text-sm">No notifications at the moment</p>
                    </div>
                `;
                countBadge.textContent = '0';
                countBadge.className = 'bg-gray-100 text-gray-500 text-xs font-bold px-3 py-1 rounded-full';
                return;
            }

            countBadge.textContent = data.length;
            countBadge.className = 'bg-red-100 text-red-600 text-xs font-bold px-3 py-1 rounded-full animate-pulse';

            data.forEach((notification, index) => {
                const item = document.createElement('div');
                item.className = 'group relative p-4 border-l-4 hover:bg-gradient-to-r rounded-r-xl transition-all duration-200';
                item.style.animationDelay = `${index * 100}ms`;
                item.classList.add('fade-in-up');

                // Priority-based styling
                const priorityStyles = {
                    'high': {
                        border: 'border-red-400',
                        bg: 'hover:from-red-50 hover:to-rose-50',
                        icon: 'fas fa-exclamation-triangle text-red-600',
                        badge: 'bg-red-100 text-red-700'
                    },
                    'medium': {
                        border: 'border-amber-400',
                        bg: 'hover:from-amber-50 hover:to-yellow-50',
                        icon: 'fas fa-info-circle text-amber-600',
                        badge: 'bg-amber-100 text-amber-700'
                    },
                    'low': {
                        border: 'border-blue-400',
                        bg: 'hover:from-blue-50 hover:to-indigo-50',
                        icon: 'fas fa-bell text-blue-600',
                        badge: 'bg-blue-100 text-blue-700'
                    }
                };

                const style = priorityStyles[notification.priority] || priorityStyles['low'];
                item.className += ` ${style.border} ${style.bg}`;

                item.innerHTML = `
                    <div class="flex items-start space-x-3">
                        <div class="flex-shrink-0 mt-1">
                            <i class="${style.icon} text-lg"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-gray-800 mb-2 group-hover:text-gray-900">${notification.message}</p>
                            <div class="flex items-center justify-between">
                                <p class="text-xs text-gray-500 flex items-center">
                                    <i class="fas fa-clock mr-1"></i>
                                    ${notification.time}
                                </p>
                                <span class="text-xs font-bold px-2 py-1 rounded-full ${style.badge}">
                                    ${notification.priority.toUpperCase()}
                                </span>
                            </div>
                        </div>
                        <div class="flex-shrink-0 opacity-0 group-hover:opacity-100 transition-opacity">
                            <button class="p-2 text-gray-400 hover:text-red-600 rounded-lg hover:bg-red-50 transition-colors" onclick="dismissNotification(this)" title="Dismiss">
                                <i class="fas fa-times text-xs"></i>
                            </button>
                        </div>
                    </div>
                `;
                container.appendChild(item);
            });
        })
        .catch(error => {
            console.error('Error loading notifications:', error);
            const container = document.getElementById('notifications');
            container.innerHTML = `
                <div class="text-center py-12">
                    <div class="w-20 h-20 bg-gradient-to-br from-red-100 to-rose-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-exclamation-triangle text-red-500 text-2xl"></i>
                    </div>
                    <h4 class="text-lg font-semibold text-red-600 mb-2">Failed to Load Notifications</h4>
                    <button onclick="loadNotifications()" class="text-red-600 text-sm hover:underline font-medium">Try Again</button>
                </div>
            `;
        });
}

function dismissNotification(button) {
    const notification = button.closest('.group');
    notification.style.animation = 'fadeOutRight 0.3s ease-out forwards';
    setTimeout(() => {
        notification.remove();
        // Update notification count
        const remaining = document.querySelectorAll('#notifications .group').length;
        const countBadge = document.getElementById('notification-count');
        countBadge.textContent = remaining;
        if (remaining === 0) {
            countBadge.className = 'bg-gray-100 text-gray-500 text-xs font-bold px-3 py-1 rounded-full';
            loadNotifications(); // Reload to show empty state
        }
    }, 300);
}

// Update current time
function updateCurrentTime() {
    const now = new Date();
    const timeString = now.toLocaleTimeString('en-US', {
        hour12: true,
        hour: '2-digit',
        minute: '2-digit'
    });
    const timeElement = document.getElementById('current-time');
    if (timeElement) {
        timeElement.textContent = timeString;
    }
}

// Initialize charts
function initializeCharts() {
    // Financial Chart
    const financialCtx = document.getElementById('financialChart');
    if (financialCtx && typeof Chart !== 'undefined') {
        new Chart(financialCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Income',
                    data: [120000, 150000, 180000, 140000, 200000, 175000],
                    borderColor: 'rgb(34, 197, 94)',
                    backgroundColor: 'rgba(34, 197, 94, 0.1)',
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: 'rgb(34, 197, 94)',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2
                }, {
                    label: 'Expenses',
                    data: [80000, 95000, 110000, 85000, 120000, 105000],
                    borderColor: 'rgb(239, 68, 68)',
                    backgroundColor: 'rgba(239, 68, 68, 0.1)',
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: 'rgb(239, 68, 68)',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            padding: 20
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            callback: function(value) {
                                return '₦' + value.toLocaleString();
                            }
                        }
                    },
                    x: {
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        }
                    }
                }
            }
        });
    }

    // Member Growth Chart
    const memberCtx = document.getElementById('memberChart');
    if (memberCtx && typeof Chart !== 'undefined') {
        new Chart(memberCtx, {
            type: 'bar',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'New Members',
                    data: [12, 19, 15, 25, 22, 30],
                    backgroundColor: 'rgba(34, 197, 94, 0.8)',
                    borderColor: 'rgb(34, 197, 94)',
                    borderWidth: 1,
                    borderRadius: 8,
                    borderSkipped: false,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            stepSize: 5
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    }
}

// Initialize everything when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    loadDashboardStats();
    loadRecentActivity();
    loadNotifications();
    updateCurrentTime();

    // Initialize charts if Chart.js is available
    if (typeof Chart !== 'undefined') {
        initializeCharts();
    }

    // Update time every minute
    setInterval(updateCurrentTime, 60000);

    // Auto-refresh data every 5 minutes
    setInterval(() => {
        loadDashboardStats();
        loadRecentActivity();
        loadNotifications();
    }, 300000);
});

// Add custom CSS animations
const customStyles = document.createElement('style');
customStyles.textContent = `
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes fadeOutRight {
        from {
            opacity: 1;
            transform: translateX(0);
        }
        to {
            opacity: 0;
            transform: translateX(100%);
        }
    }

    .fade-in-up {
        animation: fadeInUp 0.6s ease-out forwards;
    }

    .loading-placeholder {
        display: inline-block;
    }

    .custom-scrollbar::-webkit-scrollbar {
        width: 6px;
    }

    .custom-scrollbar::-webkit-scrollbar-track {
        background: #f1f5f9;
        border-radius: 3px;
    }

    .custom-scrollbar::-webkit-scrollbar-thumb {
        background: linear-gradient(to bottom, #10b981, #059669);
        border-radius: 3px;
    }

    .custom-scrollbar::-webkit-scrollbar-thumb:hover {
        background: linear-gradient(to bottom, #059669, #047857);
    }

    /* Smooth transitions for all interactive elements */
    .group:hover .opacity-0 {
        opacity: 1;
    }

    /* Loading animation for stat cards */
    .loading-placeholder {
        background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
        background-size: 200% 100%;
        animation: loading 1.5s infinite;
    }

    @keyframes loading {
        0% {
            background-position: 200% 0;
        }
        100% {
            background-position: -200% 0;
        }
    }
`;
document.head.appendChild(customStyles);
</script>

<?php include_once 'includes/footer.php'; ?>
