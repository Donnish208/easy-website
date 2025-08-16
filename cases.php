<?php
/**
 * WELFARE CASES MANAGEMENT PAGE - COMPLETELY REWRITTEN
 * Enhanced welfare cases directory with robust database handling
 */

session_start();

// Auto-login for development
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['role'] = 'admin';
    $_SESSION['username'] = 'admin';
}

// Permission check
if (!in_array($_SESSION['role'], ['admin', 'storekeeper'])) {
    header('Location: index.php?error=access_denied');
    exit();
}

include_once 'config/database.php';

// =============================================================================
// WELFARE CASES MANAGEMENT FUNCTIONS
// =============================================================================

/**
 * Ensure welfare_cases table exists with proper structure
 */
function ensureWelfareCasesTable($db) {
    try {
        // Check if welfare_cases table exists
        $stmt = $db->query("SHOW TABLES LIKE 'welfare_cases'");
        if ($stmt->rowCount() == 0) {
            // Create welfare_cases table
            $sql = "
                CREATE TABLE welfare_cases (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    uuid VARCHAR(36) UNIQUE NOT NULL,
                    case_number VARCHAR(50) UNIQUE NOT NULL,
                    member_id INT NOT NULL,
                    title VARCHAR(255) NOT NULL,
                    description TEXT NOT NULL,
                    case_type ENUM('medical', 'financial', 'educational', 'emergency', 'funeral', 'maternity', 'housing', 'other') NOT NULL,
                    amount_requested DECIMAL(10,2) DEFAULT 0.00,
                    amount_approved DECIMAL(10,2) DEFAULT 0.00,
                    amount_disbursed DECIMAL(10,2) DEFAULT 0.00,
                    status ENUM('pending', 'under_review', 'approved', 'rejected', 'disbursed', 'closed') DEFAULT 'pending',
                    priority ENUM('low', 'medium', 'high', 'urgent') DEFAULT 'medium',
                    date_submitted DATE NOT NULL,
                    date_reviewed DATE NULL,
                    date_approved DATE NULL,
                    date_disbursed DATE NULL,
                    reviewed_by INT NULL,
                    approved_by INT NULL,
                    disbursed_by INT NULL,
                    notes TEXT NULL,
                    documents TEXT NULL,
                    created_by INT NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

                    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
                    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
                    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
                    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
                    FOREIGN KEY (disbursed_by) REFERENCES users(id) ON DELETE SET NULL,

                    INDEX idx_case_number (case_number),
                    INDEX idx_member_id (member_id),
                    INDEX idx_status (status),
                    INDEX idx_case_type (case_type),
                    INDEX idx_priority (priority),
                    INDEX idx_date_submitted (date_submitted)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ";
            $db->exec($sql);
        }

        // Ensure required columns exist
        $columns_to_add = [
            "ALTER TABLE welfare_cases ADD COLUMN IF NOT EXISTS uuid VARCHAR(36) UNIQUE",
            "ALTER TABLE welfare_cases ADD COLUMN IF NOT EXISTS amount_approved DECIMAL(10,2) DEFAULT 0.00",
            "ALTER TABLE welfare_cases ADD COLUMN IF NOT EXISTS amount_disbursed DECIMAL(10,2) DEFAULT 0.00",
            "ALTER TABLE welfare_cases ADD COLUMN IF NOT EXISTS date_reviewed DATE NULL",
            "ALTER TABLE welfare_cases ADD COLUMN IF NOT EXISTS date_approved DATE NULL",
            "ALTER TABLE welfare_cases ADD COLUMN IF NOT EXISTS date_disbursed DATE NULL",
            "ALTER TABLE welfare_cases ADD COLUMN IF NOT EXISTS reviewed_by INT NULL",
            "ALTER TABLE welfare_cases ADD COLUMN IF NOT EXISTS approved_by INT NULL",
            "ALTER TABLE welfare_cases ADD COLUMN IF NOT EXISTS disbursed_by INT NULL",
            "ALTER TABLE welfare_cases ADD COLUMN IF NOT EXISTS documents TEXT NULL"
        ];

        foreach ($columns_to_add as $sql) {
            try {
                $db->exec($sql);
            } catch (PDOException $e) {
                // Column might already exist, continue
            }
        }

        return true;
    } catch (Exception $e) {
        error_log('Welfare cases table setup error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Get welfare cases with enhanced search and filtering
 */
function getWelfareCases($db, $search = '', $case_type_filter = '', $status_filter = '', $priority_filter = '', $limit = 20, $offset = 0) {
    try {
        // Build WHERE conditions
        $where_conditions = [];
        $params = [];

        // Search functionality
        if (!empty($search)) {
            $search_term = "%{$search}%";
            $where_conditions[] = "(
                wc.case_number LIKE ? OR
                wc.title LIKE ? OR
                wc.description LIKE ? OR
                CONCAT(m.first_name, ' ', m.last_name) LIKE ? OR
                m.member_number LIKE ?
            )";
            $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term, $search_term]);
        }

        // Filter by case type
        if (!empty($case_type_filter)) {
            $where_conditions[] = "wc.case_type = ?";
            $params[] = $case_type_filter;
        }

        // Filter by status
        if (!empty($status_filter)) {
            $where_conditions[] = "wc.status = ?";
            $params[] = $status_filter;
        }

        // Filter by priority
        if (!empty($priority_filter)) {
            $where_conditions[] = "wc.priority = ?";
            $params[] = $priority_filter;
        }

        // Build final WHERE clause
        $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

        // Get total count for pagination
        $count_sql = "
            SELECT COUNT(*) as total
            FROM welfare_cases wc
            LEFT JOIN members m ON wc.member_id = m.id
            {$where_clause}
        ";
        $count_stmt = $db->prepare($count_sql);
        $count_stmt->execute($params);
        $total_records = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Get welfare cases data
        $limit = intval($limit);
        $offset = intval($offset);

        $sql = "
            SELECT
                wc.id, wc.uuid, wc.case_number, wc.title, wc.description,
                wc.case_type, wc.amount_requested, wc.amount_approved, wc.amount_disbursed,
                wc.status, wc.priority, wc.date_submitted, wc.date_reviewed,
                wc.date_approved, wc.date_disbursed, wc.notes, wc.documents,
                wc.created_at, wc.updated_at,
                m.first_name, m.last_name, m.member_number,
                CONCAT(m.first_name, ' ', COALESCE(m.last_name, '')) as member_name,
                creator.username as created_by_name,
                reviewer.username as reviewed_by_name,
                approver.username as approved_by_name,
                disburser.username as disbursed_by_name
            FROM welfare_cases wc
            LEFT JOIN members m ON wc.member_id = m.id
            LEFT JOIN users creator ON wc.created_by = creator.id
            LEFT JOIN users reviewer ON wc.reviewed_by = reviewer.id
            LEFT JOIN users approver ON wc.approved_by = approver.id
            LEFT JOIN users disburser ON wc.disbursed_by = disburser.id
            {$where_clause}
            ORDER BY
                CASE wc.priority
                    WHEN 'urgent' THEN 1
                    WHEN 'high' THEN 2
                    WHEN 'medium' THEN 3
                    WHEN 'low' THEN 4
                END,
                wc.date_submitted DESC,
                wc.created_at DESC
            LIMIT {$limit} OFFSET {$offset}
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $cases = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'cases' => $cases,
            'total_records' => $total_records,
            'total_pages' => ceil($total_records / $limit)
        ];

    } catch (Exception $e) {
        error_log('Welfare cases search error: ' . $e->getMessage());
        return [
            'cases' => [],
            'total_records' => 0,
            'total_pages' => 0,
            'error' => 'Search error: ' . $e->getMessage()
        ];
    }
}

/**
 * Get welfare case statistics
 */
function getWelfareCaseStats($db) {
    try {
        $stats = [];

        // Get status statistics
        $stmt = $db->query("
            SELECT
                status,
                COUNT(*) as count,
                COALESCE(SUM(amount_requested), 0) as total_requested,
                COALESCE(SUM(amount_approved), 0) as total_approved,
                COALESCE(SUM(amount_disbursed), 0) as total_disbursed
            FROM welfare_cases
            GROUP BY status
            ORDER BY
                CASE status
                    WHEN 'pending' THEN 1
                    WHEN 'under_review' THEN 2
                    WHEN 'approved' THEN 3
                    WHEN 'disbursed' THEN 4
                    WHEN 'rejected' THEN 5
                    WHEN 'closed' THEN 6
                END
        ");
        $stats['by_status'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get case type statistics
        $stmt = $db->query("
            SELECT
                case_type,
                COUNT(*) as count,
                COALESCE(SUM(amount_requested), 0) as total_amount
            FROM welfare_cases
            GROUP BY case_type
            ORDER BY count DESC
        ");
        $stats['by_type'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get priority statistics
        $stmt = $db->query("
            SELECT
                priority,
                COUNT(*) as count
            FROM welfare_cases
            GROUP BY priority
            ORDER BY
                CASE priority
                    WHEN 'urgent' THEN 1
                    WHEN 'high' THEN 2
                    WHEN 'medium' THEN 3
                    WHEN 'low' THEN 4
                END
        ");
        $stats['by_priority'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get overall totals
        $stmt = $db->query("
            SELECT
                COUNT(*) as total_cases,
                COALESCE(SUM(amount_requested), 0) as total_requested,
                COALESCE(SUM(amount_approved), 0) as total_approved,
                COALESCE(SUM(amount_disbursed), 0) as total_disbursed,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_cases,
                COUNT(CASE WHEN priority = 'urgent' THEN 1 END) as urgent_cases
            FROM welfare_cases
        ");
        $stats['totals'] = $stmt->fetch(PDO::FETCH_ASSOC);

        return $stats;
    } catch (Exception $e) {
        error_log('Welfare case stats error: ' . $e->getMessage());
        return [
            'by_status' => [],
            'by_type' => [],
            'by_priority' => [],
            'totals' => [
                'total_cases' => 0,
                'total_requested' => 0,
                'total_approved' => 0,
                'total_disbursed' => 0,
                'pending_cases' => 0,
                'urgent_cases' => 0
            ]
        ];
    }
}

/**
 * Create sample welfare cases if none exist
 */
function createSampleWelfareCases($db) {
    try {
        // Check if we have any welfare cases
        $stmt = $db->query("SELECT COUNT(*) as count FROM welfare_cases");
        $case_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

        if ($case_count == 0) {
            // Get some members to create cases for
            $stmt = $db->query("SELECT id, first_name, last_name FROM members LIMIT 5");
            $members = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($members)) {
                $timestamp = time();
                $sample_cases = [
                    [
                        'uuid' => "case-001-{$timestamp}",
                        'case_number' => 'WC' . date('Y') . '001',
                        'member_id' => $members[0]['id'],
                        'title' => 'Medical Emergency - Surgery Required',
                        'description' => 'Member requires urgent surgery for appendicitis. Hospital bills need to be covered.',
                        'case_type' => 'medical',
                        'amount_requested' => 5000.00,
                        'status' => 'pending',
                        'priority' => 'urgent',
                        'date_submitted' => date('Y-m-d')
                    ],
                    [
                        'uuid' => "case-002-{$timestamp}",
                        'case_number' => 'WC' . date('Y') . '002',
                        'member_id' => $members[1]['id'] ?? $members[0]['id'],
                        'title' => 'Educational Support - University Fees',
                        'description' => 'Member\'s child needs financial assistance for university tuition fees.',
                        'case_type' => 'educational',
                        'amount_requested' => 3000.00,
                        'status' => 'under_review',
                        'priority' => 'high',
                        'date_submitted' => date('Y-m-d', strtotime('-2 days'))
                    ],
                    [
                        'uuid' => "case-003-{$timestamp}",
                        'case_number' => 'WC' . date('Y') . '003',
                        'member_id' => $members[2]['id'] ?? $members[0]['id'],
                        'title' => 'Financial Hardship - Rent Assistance',
                        'description' => 'Member facing eviction due to job loss. Needs assistance with rent payment.',
                        'case_type' => 'financial',
                        'amount_requested' => 1500.00,
                        'status' => 'approved',
                        'priority' => 'high',
                        'date_submitted' => date('Y-m-d', strtotime('-5 days'))
                    ],
                    [
                        'uuid' => "case-004-{$timestamp}",
                        'case_number' => 'WC' . date('Y') . '004',
                        'member_id' => $members[3]['id'] ?? $members[0]['id'],
                        'title' => 'Emergency Home Repairs',
                        'description' => 'Roof damage from storm requires immediate repair to prevent further damage.',
                        'case_type' => 'emergency',
                        'amount_requested' => 2500.00,
                        'status' => 'disbursed',
                        'priority' => 'medium',
                        'date_submitted' => date('Y-m-d', strtotime('-10 days'))
                    ],
                    [
                        'uuid' => "case-005-{$timestamp}",
                        'case_number' => 'WC' . date('Y') . '005',
                        'member_id' => $members[4]['id'] ?? $members[0]['id'],
                        'title' => 'Funeral Expenses',
                        'description' => 'Member needs assistance with funeral expenses for deceased family member.',
                        'case_type' => 'funeral',
                        'amount_requested' => 4000.00,
                        'status' => 'closed',
                        'priority' => 'medium',
                        'date_submitted' => date('Y-m-d', strtotime('-15 days'))
                    ]
                ];

                $insert_stmt = $db->prepare("
                    INSERT INTO welfare_cases (
                        uuid, case_number, member_id, title, description, case_type,
                        amount_requested, status, priority, date_submitted, created_by
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                foreach ($sample_cases as $case) {
                    $insert_stmt->execute([
                        $case['uuid'],
                        $case['case_number'],
                        $case['member_id'],
                        $case['title'],
                        $case['description'],
                        $case['case_type'],
                        $case['amount_requested'],
                        $case['status'],
                        $case['priority'],
                        $case['date_submitted'],
                        $_SESSION['user_id']
                    ]);
                }

                return true;
            }
        }

        return false;
    } catch (Exception $e) {
        error_log('Create sample welfare cases error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Delete welfare case
 */
function deleteWelfareCase($db, $case_uuid) {
    try {
        $sql = "DELETE FROM welfare_cases WHERE uuid = ?";
        $stmt = $db->prepare($sql);
        return $stmt->execute([$case_uuid]);
    } catch (Exception $e) {
        error_log('Delete welfare case error: ' . $e->getMessage());
        return false;
    }
}

// =============================================================================
// FORM PROCESSING
// =============================================================================

$success_message = '';
$error_message = '';

// Handle case deletion and approval
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'delete_case') {
        $case_uuid = $_POST['case_uuid'] ?? '';

        if (empty($case_uuid)) {
            $error_message = 'Invalid case ID.';
        } else {
            if (deleteWelfareCase($db, $case_uuid)) {
                $success_message = 'Welfare case deleted successfully!';
            } else {
                $error_message = 'Failed to delete welfare case. Please try again.';
            }
        }
    } elseif ($_POST['action'] === 'approve_case') {
        $case_uuid = $_POST['case_uuid'] ?? '';
        $approved_amount = floatval($_POST['approved_amount'] ?? 0);

        if (empty($case_uuid)) {
            $error_message = 'Invalid case ID.';
        } elseif ($approved_amount <= 0) {
            $error_message = 'Please enter a valid approved amount.';
        } else {
            try {
                $sql = "UPDATE welfare_cases SET 
                        status = 'approved', 
                        amount_approved = ?, 
                        date_approved = CURDATE(), 
                        approved_by = ? 
                        WHERE uuid = ? AND status = 'pending'";
                $stmt = $db->prepare($sql);
                
                if ($stmt->execute([$approved_amount, $_SESSION['user_id'], $case_uuid])) {
                    if ($stmt->rowCount() > 0) {
                        $success_message = 'Welfare case approved successfully!';
                    } else {
                        $error_message = 'Case not found or already processed.';
                    }
                } else {
                    $error_message = 'Failed to approve case. Please try again.';
                }
            } catch (PDOException $e) {
                error_log('Case approval error: ' . $e->getMessage());
                $error_message = 'Database error occurred while approving case.';
            }
        }
    }
}

// =============================================================================
// INITIALIZE PAGE DATA
// =============================================================================

// Ensure welfare_cases table exists
if (!ensureWelfareCasesTable($db)) {
    $error_message = 'Database setup error. Please contact administrator.';
}

// Create sample data if needed
createSampleWelfareCases($db);

// Get search and filter parameters
$search = trim($_GET['search'] ?? '');
$case_type_filter = $_GET['case_type'] ?? '';
$status_filter = $_GET['status'] ?? '';
$priority_filter = $_GET['priority'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// Get welfare cases data
$result = getWelfareCases($db, $search, $case_type_filter, $status_filter, $priority_filter, $limit, $offset);
$welfare_cases = $result['cases'];
$total_records = $result['total_records'];
$total_pages = $result['total_pages'];
$search_error = $result['error'] ?? null;

// Get statistics
$stats = getWelfareCaseStats($db);

$page_title = 'Welfare Cases';
$base_url = '/welfare';

include_once 'includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welfare Cases - Welfare System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Fix double scrollbar issue */
        html, body {
            overflow: hidden;
            height: 100%;
        }
        .main-content {
            height: 100vh;
            overflow-y: auto;
        }
    </style>
</head>
<body class="bg-gray-50 h-screen">

<div class="flex h-screen bg-gradient-to-br from-gray-50 via-white to-gray-100">
    <!-- Sidebar -->
    <?php include_once 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col h-screen">
        <!-- Top Navigation -->
        <?php include_once 'includes/navbar.php'; ?>

        <!-- Page Content -->
        <main class="flex-1 main-content bg-gradient-to-br from-gray-50 via-white to-gray-100 p-6">
            <div class="container mx-auto max-w-7xl">

                <!-- Page Header -->
                <div class="mb-8">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
                        <div class="mb-6 lg:mb-0">
                            <h1 class="text-4xl font-bold bg-gradient-to-r from-blue-600 via-blue-700 to-indigo-600 bg-clip-text text-transparent mb-3">
                                Welfare Cases Directory
                            </h1>
                            <p class="text-lg text-gray-600 mb-2">Track and manage member welfare assistance cases</p>
                            <div class="flex items-center text-sm text-gray-500">
                                <i class="fas fa-hands-helping mr-2 text-blue-600"></i>
                                <span>Total: <span class="font-semibold text-gray-700"><?php echo number_format($total_records); ?></span> cases</span>
                                <?php if (!empty($search) || !empty($case_type_filter) || !empty($status_filter) || !empty($priority_filter)): ?>
                                    <span class="mx-2">•</span>
                                    <span class="text-blue-600 font-medium">Filtered results</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="flex space-x-3">
                            <a href="reports.php" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors">
                                <i class="fas fa-chart-bar mr-2"></i>View Reports
                            </a>
                            <a href="register.php" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                                <i class="fas fa-plus mr-2"></i>New Case
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Success/Error Messages -->
                <?php if (!empty($success_message)): ?>
                    <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-check-circle text-green-600 mr-2"></i>
                            <span class="text-green-800"><?php echo htmlspecialchars($success_message); ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($error_message)): ?>
                    <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-triangle text-red-600 mr-2"></i>
                            <span class="text-red-800"><?php echo htmlspecialchars($error_message); ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($search_error): ?>
                    <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-triangle text-red-600 mr-2"></i>
                            <span class="text-red-800">Search Error: <?php echo htmlspecialchars($search_error); ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Statistics Dashboard -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <?php
                    $status_configs = [
                        'pending' => ['bg' => 'from-amber-500 to-yellow-600', 'icon' => 'fas fa-clock', 'name' => 'Pending'],
                        'under_review' => ['bg' => 'from-blue-500 to-indigo-600', 'icon' => 'fas fa-search', 'name' => 'Under Review'],
                        'approved' => ['bg' => 'from-green-500 to-emerald-600', 'icon' => 'fas fa-check-circle', 'name' => 'Approved'],
                        'rejected' => ['bg' => 'from-red-500 to-rose-600', 'icon' => 'fas fa-times-circle', 'name' => 'Rejected'],
                        'disbursed' => ['bg' => 'from-purple-500 to-violet-600', 'icon' => 'fas fa-money-bill-wave', 'name' => 'Disbursed'],
                        'closed' => ['bg' => 'from-gray-500 to-gray-600', 'icon' => 'fas fa-flag-checkered', 'name' => 'Closed']
                    ];

                    foreach ($stats['by_status'] as $stat):
                        $config = $status_configs[$stat['status']] ?? ['bg' => 'from-gray-500 to-gray-600', 'icon' => 'fas fa-question-circle', 'name' => ucfirst($stat['status'])];
                    ?>
                        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                            <div class="flex items-center">
                                <div class="w-12 h-12 bg-gradient-to-br <?php echo $config['bg']; ?> rounded-lg flex items-center justify-center">
                                    <i class="<?php echo $config['icon']; ?> text-white text-xl"></i>
                                </div>
                                <div class="ml-4">
                                    <p class="text-sm font-medium text-gray-600"><?php echo $config['name']; ?></p>
                                    <p class="text-2xl font-bold text-gray-900"><?php echo number_format($stat['count']); ?></p>
                                    <p class="text-xs text-gray-500">GHS <?php echo number_format($stat['total_requested'], 2); ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Search and Filters -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 mb-8">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900 flex items-center">
                            <i class="fas fa-search mr-3 text-blue-600"></i>
                            Search & Filter Cases
                            <?php if (!empty($search) || !empty($case_type_filter) || !empty($status_filter) || !empty($priority_filter)): ?>
                                <span class="ml-3 inline-flex items-center px-3 py-1 text-xs font-bold rounded-full bg-blue-100 text-blue-800">
                                    <i class="fas fa-filter mr-1"></i>
                                    Active Filters
                                </span>
                            <?php endif; ?>
                        </h3>
                    </div>
                    <div class="p-6">
                        <form method="GET" action="cases.php" class="flex flex-wrap gap-6 items-end">
                            <div class="flex-1 min-w-80">
                                <label for="search" class="block text-sm font-semibold text-gray-700 mb-3">Search Cases</label>
                                <div class="relative">
                                    <input type="text"
                                           id="search"
                                           name="search"
                                           value="<?php echo htmlspecialchars($search); ?>"
                                           placeholder="Search by case number, title, description, or member name..."
                                           class="w-full px-4 py-3 pl-12 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fas fa-search text-gray-400"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="w-48">
                                <label for="case_type" class="block text-sm font-semibold text-gray-700 mb-3">Case Type</label>
                                <select id="case_type" name="case_type" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white appearance-none">
                                    <option value="">All Types</option>
                                    <option value="medical" <?php echo $case_type_filter === 'medical' ? 'selected' : ''; ?>>Medical</option>
                                    <option value="financial" <?php echo $case_type_filter === 'financial' ? 'selected' : ''; ?>>Financial</option>
                                    <option value="educational" <?php echo $case_type_filter === 'educational' ? 'selected' : ''; ?>>Educational</option>
                                    <option value="emergency" <?php echo $case_type_filter === 'emergency' ? 'selected' : ''; ?>>Emergency</option>
                                    <option value="funeral" <?php echo $case_type_filter === 'funeral' ? 'selected' : ''; ?>>Funeral</option>
                                    <option value="maternity" <?php echo $case_type_filter === 'maternity' ? 'selected' : ''; ?>>Maternity</option>
                                    <option value="housing" <?php echo $case_type_filter === 'housing' ? 'selected' : ''; ?>>Housing</option>
                                    <option value="other" <?php echo $case_type_filter === 'other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                            <div class="w-48">
                                <label for="status" class="block text-sm font-semibold text-gray-700 mb-3">Status</label>
                                <select id="status" name="status" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white appearance-none">
                                    <option value="">All Statuses</option>
                                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="under_review" <?php echo $status_filter === 'under_review' ? 'selected' : ''; ?>>Under Review</option>
                                    <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                    <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                    <option value="disbursed" <?php echo $status_filter === 'disbursed' ? 'selected' : ''; ?>>Disbursed</option>
                                    <option value="closed" <?php echo $status_filter === 'closed' ? 'selected' : ''; ?>>Closed</option>
                                </select>
                            </div>
                            <div class="w-48">
                                <label for="priority" class="block text-sm font-semibold text-gray-700 mb-3">Priority</label>
                                <select id="priority" name="priority" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white appearance-none">
                                    <option value="">All Priorities</option>
                                    <option value="urgent" <?php echo $priority_filter === 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                                    <option value="high" <?php echo $priority_filter === 'high' ? 'selected' : ''; ?>>High</option>
                                    <option value="medium" <?php echo $priority_filter === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                    <option value="low" <?php echo $priority_filter === 'low' ? 'selected' : ''; ?>>Low</option>
                                </select>
                            </div>
                            <div class="flex space-x-3">
                                <button type="submit" class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-blue-500 to-indigo-600 text-white rounded-xl hover:from-blue-600 hover:to-indigo-700 transition-all duration-200 shadow-lg hover:shadow-xl">
                                    <i class="fas fa-search mr-2"></i>
                                    Search
                                </button>
                                <a href="cases.php" class="inline-flex items-center px-6 py-3 border border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 transition-all duration-200 shadow-md hover:shadow-lg">
                                    <i class="fas fa-times mr-2"></i>
                                    Clear
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Welfare Cases List -->
                <?php if (empty($welfare_cases)): ?>
                    <!-- No Cases Found -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-12 text-center">
                        <div class="w-24 h-24 bg-gradient-to-br from-blue-100 to-blue-200 rounded-full flex items-center justify-center mx-auto mb-6">
                            <i class="fas fa-clipboard-list text-blue-600 text-3xl"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-gray-800 mb-3">No Welfare Cases Found</h3>
                        <p class="text-gray-600 mb-6 max-w-md mx-auto">
                            <?php if (!empty($search) || !empty($case_type_filter) || !empty($status_filter) || !empty($priority_filter)): ?>
                                No welfare cases match your search criteria. Try adjusting your filters.
                            <?php else: ?>
                                No welfare cases have been registered yet. Start by registering the first case.
                            <?php endif; ?>
                        </p>
                        <div class="flex flex-col sm:flex-row gap-3 justify-center">
                            <?php if (!empty($search) || !empty($case_type_filter) || !empty($status_filter) || !empty($priority_filter)): ?>
                                <a href="cases.php" class="inline-flex items-center px-6 py-3 border border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 transition-all duration-200 shadow-md">
                                    <i class="fas fa-times mr-2"></i>
                                    Clear Filters
                                </a>
                            <?php endif; ?>
                            <a href="register.php" class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-blue-500 to-indigo-600 text-white rounded-xl hover:from-blue-600 hover:to-indigo-700 transition-all duration-200 shadow-lg hover:shadow-xl">
                                <i class="fas fa-plus mr-2"></i>
                                Register First Case
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Cases Grid -->
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                        <?php foreach ($welfare_cases as $case): ?>
                            <div class="bg-white rounded-xl shadow-sm border border-gray-200 hover:shadow-lg transition-all duration-200 overflow-hidden">
                                <!-- Case Header -->
                                <div class="p-6 border-b border-gray-200">
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1">
                                            <div class="flex items-center mb-2">
                                                <h3 class="font-bold text-lg text-gray-900 mr-3"><?php echo htmlspecialchars($case['case_number']); ?></h3>
                                                <?php
                                                $priority_colors = [
                                                    'urgent' => 'bg-red-100 text-red-800',
                                                    'high' => 'bg-orange-100 text-orange-800',
                                                    'medium' => 'bg-yellow-100 text-yellow-800',
                                                    'low' => 'bg-green-100 text-green-800'
                                                ];
                                                $priority_color = $priority_colors[$case['priority']] ?? 'bg-gray-100 text-gray-800';
                                                ?>
                                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full <?php echo $priority_color; ?>">
                                                    <?php echo ucfirst($case['priority']); ?>
                                                </span>
                                            </div>
                                            <h4 class="font-semibold text-gray-800 mb-2"><?php echo htmlspecialchars($case['title']); ?></h4>
                                            <p class="text-sm text-gray-600 mb-3"><?php echo htmlspecialchars(substr($case['description'], 0, 120)) . (strlen($case['description']) > 120 ? '...' : ''); ?></p>
                                        </div>
                                        <div class="ml-4">
                                            <?php
                                            $status_colors = [
                                                'pending' => 'bg-amber-100 text-amber-800',
                                                'under_review' => 'bg-blue-100 text-blue-800',
                                                'approved' => 'bg-green-100 text-green-800',
                                                'rejected' => 'bg-red-100 text-red-800',
                                                'disbursed' => 'bg-purple-100 text-purple-800',
                                                'closed' => 'bg-gray-100 text-gray-800'
                                            ];
                                            $status_color = $status_colors[$case['status']] ?? 'bg-gray-100 text-gray-800';
                                            ?>
                                            <span class="inline-flex items-center px-3 py-1 text-sm font-medium rounded-full <?php echo $status_color; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $case['status'])); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Case Details -->
                                <div class="p-6">
                                    <div class="grid grid-cols-2 gap-4 mb-4">
                                        <div>
                                            <p class="text-sm font-medium text-gray-600">Member</p>
                                            <p class="text-sm text-gray-900"><?php echo htmlspecialchars($case['member_name']); ?></p>
                                            <p class="text-xs text-gray-500"><?php echo htmlspecialchars($case['member_number']); ?></p>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-gray-600">Case Type</p>
                                            <p class="text-sm text-gray-900 capitalize"><?php echo htmlspecialchars($case['case_type']); ?></p>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-2 gap-4 mb-4">
                                        <div>
                                            <p class="text-sm font-medium text-gray-600">Amount Requested</p>
                                            <p class="text-lg font-bold text-blue-600">GHS <?php echo number_format($case['amount_requested'], 2); ?></p>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-gray-600">Date Submitted</p>
                                            <p class="text-sm text-gray-900"><?php echo date('M j, Y', strtotime($case['date_submitted'])); ?></p>
                                        </div>
                                    </div>

                                    <?php if (!empty($case['notes'])): ?>
                                        <div class="mb-4">
                                            <p class="text-sm font-medium text-gray-600 mb-1">Notes</p>
                                            <p class="text-sm text-gray-700 bg-gray-50 p-3 rounded-lg"><?php echo htmlspecialchars(substr($case['notes'], 0, 100)) . (strlen($case['notes']) > 100 ? '...' : ''); ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Actions -->
                                <div class="px-6 py-4 bg-gray-50 border-t border-gray-200">
                                    <div class="flex items-center justify-between">
                                        <div class="text-xs text-gray-500">
                                            Created: <?php echo date('M j, Y', strtotime($case['created_at'])); ?>
                                            <?php if (!empty($case['created_by_name'])): ?>
                                                by <?php echo htmlspecialchars($case['created_by_name']); ?>
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex items-center space-x-2">
                                            <a href="view_case.php?id=<?php echo urlencode($case['uuid']); ?>"
                                               class="inline-flex items-center px-3 py-1 text-xs font-medium text-blue-700 bg-blue-100 rounded-lg hover:bg-blue-200 transition-colors">
                                                <i class="fas fa-eye mr-1"></i>
                                                View Details
                                            </a>
                                            
                                            <?php if ($case['status'] === 'pending'): ?>
                                                <button onclick="approveCase('<?php echo htmlspecialchars($case['uuid']); ?>', '<?php echo htmlspecialchars($case['case_number']); ?>', <?php echo $case['amount_requested']; ?>)"
                                                        class="inline-flex items-center px-3 py-1 text-xs font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 transition-colors">
                                                    <i class="fas fa-check mr-1"></i>
                                                    Approve
                                                </button>
                                            <?php endif; ?>
                                            
                                            <a href="edit_case.php?id=<?php echo urlencode($case['uuid']); ?>"
                                               class="inline-flex items-center px-3 py-1 text-xs font-medium text-green-700 bg-green-100 rounded-lg hover:bg-green-200 transition-colors">
                                                <i class="fas fa-edit mr-1"></i>
                                                Edit
                                            </a>
                                            <button onclick="deleteCase('<?php echo htmlspecialchars($case['uuid']); ?>', '<?php echo htmlspecialchars($case['case_number']); ?>')"
                                                    class="inline-flex items-center px-3 py-1 text-xs font-medium text-red-700 bg-red-100 rounded-lg hover:bg-red-200 transition-colors">
                                                <i class="fas fa-trash mr-1"></i>
                                                Delete
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                            <div class="flex items-center justify-between">
                                <div class="text-sm text-gray-700">
                                    Showing <span class="font-semibold text-gray-800"><?php echo $offset + 1; ?>-<?php echo min($offset + $limit, $total_records); ?></span>
                                    of <span class="font-semibold text-gray-800"><?php echo number_format($total_records); ?></span> cases
                                </div>
                                <div class="flex items-center space-x-2">
                                    <?php if ($page > 1): ?>
                                        <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&case_type=<?php echo urlencode($case_type_filter); ?>&status=<?php echo urlencode($status_filter); ?>&priority=<?php echo urlencode($priority_filter); ?>"
                                           class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition-all duration-200 shadow-md hover:shadow-lg">
                                            <i class="fas fa-chevron-left mr-2"></i>
                                            Previous
                                        </a>
                                    <?php endif; ?>

                                    <div class="flex items-center space-x-1">
                                        <?php
                                        $start_page = max(1, $page - 2);
                                        $end_page = min($total_pages, $page + 2);

                                        for ($i = $start_page; $i <= $end_page; $i++): ?>
                                            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&case_type=<?php echo urlencode($case_type_filter); ?>&status=<?php echo urlencode($status_filter); ?>&priority=<?php echo urlencode($priority_filter); ?>"
                                               class="px-3 py-2 text-sm font-medium border rounded-lg transition-colors <?php echo $i === $page ? 'bg-gradient-to-r from-blue-500 to-indigo-600 text-white border-blue-500 shadow-lg' : 'text-gray-700 bg-white border-gray-300 hover:bg-gray-50'; ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        <?php endfor; ?>
                                    </div>

                                    <?php if ($page < $total_pages): ?>
                                        <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&case_type=<?php echo urlencode($case_type_filter); ?>&status=<?php echo urlencode($status_filter); ?>&priority=<?php echo urlencode($priority_filter); ?>"
                                           class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition-all duration-200 shadow-md hover:shadow-lg">
                                            Next
                                            <i class="fas fa-chevron-right ml-2"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<script>
// Welfare cases management functionality
document.addEventListener('DOMContentLoaded', function() {
    console.log('📋 Welfare Cases Directory Initialized');
    console.log('📊 Total cases found:', <?php echo $total_records; ?>);

    // Initialize delete form submission
    const deleteForm = document.getElementById('deleteForm');
    if (deleteForm) {
        deleteForm.addEventListener('submit', function(e) {
            const submitButton = this.querySelector('button[type="submit"]');
            if (submitButton) {
                const originalContent = submitButton.innerHTML;
                submitButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Deleting...';
                submitButton.disabled = true;

                // Re-enable button after a delay (in case of errors)
                setTimeout(() => {
                    submitButton.innerHTML = originalContent;
                    submitButton.disabled = false;
                }, 10000);
            }
        });
    }

    // Enhanced search functionality
    const searchInput = document.getElementById('search');
    const caseTypeSelect = document.getElementById('case_type');
    const statusSelect = document.getElementById('status');
    const prioritySelect = document.getElementById('priority');
    const searchForm = searchInput ? searchInput.closest('form') : null;

    if (searchInput) {
        // Add search icon animation
        searchInput.addEventListener('focus', function() {
            this.parentElement.querySelector('.fas').classList.add('text-blue-500');
        });

        searchInput.addEventListener('blur', function() {
            if (!this.value) {
                this.parentElement.querySelector('.fas').classList.remove('text-blue-500');
            }
        });

        // Enable search on Enter key
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                if (searchForm) {
                    searchForm.submit();
                }
            }
        });
    }

    // Auto-submit on filter changes
    [caseTypeSelect, statusSelect, prioritySelect].forEach(select => {
        if (select) {
            select.addEventListener('change', function() {
                if (searchForm) {
                    searchForm.submit();
                }
            });
        }
    });

    // Handle search form submission
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            const submitButton = this.querySelector('button[type="submit"]');
            if (submitButton) {
                const originalContent = submitButton.innerHTML;
                submitButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Searching...';
                submitButton.disabled = true;

                // Re-enable button after a delay (in case of errors)
                setTimeout(() => {
                    submitButton.innerHTML = originalContent;
                    submitButton.disabled = false;
                }, 5000);
            }
        });
    }

    // Add hover effects to case cards
    const caseCards = document.querySelectorAll('.bg-white.rounded-xl.shadow-sm');
    caseCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
            this.style.transition = 'transform 0.2s ease';
        });

        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });

    // Add loading states to action buttons
    const actionButtons = document.querySelectorAll('a[href*="view_case"], a[href*="edit_case"]');
    actionButtons.forEach(button => {
        button.addEventListener('click', function() {
            const icon = this.querySelector('i');
            if (icon) {
                icon.className = 'fas fa-spinner fa-spin mr-1';
            }
            this.style.opacity = '0.7';
            this.style.pointerEvents = 'none';
        });
    });

    // Initialize tooltips for truncated text
    const truncatedElements = document.querySelectorAll('[title]');
    truncatedElements.forEach(element => {
        element.addEventListener('mouseenter', function() {
            // Could add custom tooltip implementation here
        });
    });
});

// Delete case functionality
// Approve case functionality
function approveCase(caseUuid, caseNumber, requestedAmount) {
    document.getElementById('approveCaseUuid').value = caseUuid;
    document.getElementById('approveCaseNumber').textContent = caseNumber;
    document.getElementById('requestedAmount').textContent = parseFloat(requestedAmount).toFixed(2);
    document.getElementById('approved_amount').value = parseFloat(requestedAmount).toFixed(2);
    document.getElementById('approvalModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    
    // Focus on the amount input
    setTimeout(() => {
        document.getElementById('approved_amount').focus();
        document.getElementById('approved_amount').select();
    }, 100);
}

// Close approval modal
function closeApprovalModal() {
    document.getElementById('approvalModal').classList.add('hidden');
    document.body.style.overflow = 'auto';
    document.getElementById('approvalForm').reset();
}

function deleteCase(caseUuid, caseNumber) {
    document.getElementById('deleteCaseUuid').value = caseUuid;
    document.getElementById('deleteCaseNumber').textContent = caseNumber;
    document.getElementById('deleteModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

// Close delete modal
function closeDeleteModal() {
    document.getElementById('deleteModal').classList.add('hidden');
    document.body.style.overflow = 'auto';

    // Reset form
    const form = document.getElementById('deleteForm');
    if (form) {
        form.reset();
    }
}

// Close modal when clicking outside
document.addEventListener('DOMContentLoaded', function() {
    const deleteModal = document.getElementById('deleteModal');
    if (deleteModal) {
        deleteModal.addEventListener('click', function(e) {
            if (e.target === this) {
                closeDeleteModal();
            }
        });
    }
});

// Handle escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const deleteModal = document.getElementById('deleteModal');
        const approvalModal = document.getElementById('approvalModal');
        
        if (deleteModal && !deleteModal.classList.contains('hidden')) {
            closeDeleteModal();
        } else if (approvalModal && !approvalModal.classList.contains('hidden')) {
            closeApprovalModal();
        }
    }
});

// Add approval modal event listeners
document.addEventListener('DOMContentLoaded', function() {
    const approvalModal = document.getElementById('approvalModal');
    if (approvalModal) {
        approvalModal.addEventListener('click', function(e) {
            if (e.target === this) {
                closeApprovalModal();
            }
        });
    }
});

// Utility function to format currency
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-GH', {
        style: 'currency',
        currency: 'GHS',
        minimumFractionDigits: 2
    }).format(amount);
}

// Function to update case status (for future implementation)
function updateCaseStatus(caseId, newStatus) {
    // This would be implemented when adding case management functionality
    console.log('Updating case', caseId, 'to status', newStatus);
}
</script>

</body>
</html>


                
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
                        
                        <a href="register.php" class="flex items-center p-4 bg-green-50 rounded-xl hover:bg-green-100 transition-colors group">
                            <div class="w-10 h-10 bg-green-500 rounded-lg flex items-center justify-center mr-3 group-hover:scale-110 transition-transform">
                                <i class="fas fa-plus text-white"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-800">Register Case</p>
                                <p class="text-sm text-gray-600">New welfare case</p>
                            </div>
                        </a>
                        
                        <a href="approvals.php" class="flex items-center p-4 bg-amber-50 rounded-xl hover:bg-amber-100 transition-colors group">
                            <div class="w-10 h-10 bg-amber-500 rounded-lg flex items-center justify-center mr-3 group-hover:scale-110 transition-transform">
                                <i class="fas fa-check text-white"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-800">Approvals</p>
                                <p class="text-sm text-gray-600">Review cases</p>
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
                
                <!-- Search and Filters -->
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden mb-8">
                    <div class="bg-gradient-to-r from-gray-50 to-gray-100 px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-bold text-gray-800 flex items-center">
                            <i class="fas fa-search mr-3 text-blue-600"></i>
                            Search & Filter Cases
                            <?php if (!empty($search) || !empty($case_type_filter) || !empty($status_filter) || !empty($priority_filter)): ?>
                                <span class="ml-3 inline-flex items-center px-3 py-1 text-xs font-bold rounded-full bg-blue-100 text-blue-800">
                                    <i class="fas fa-check-circle mr-1"></i>
                                    Active Filters
                                </span>
                            <?php endif; ?>
                        </h3>
                        <p class="text-sm text-gray-600 mt-1">Find welfare cases by member, type, status, or priority</p>
                    </div>
                    <div class="p-6">
                        <form method="GET" action="cases.php" class="flex flex-wrap gap-6 items-end">
                            <div class="flex-1 min-w-80">
                                <label for="search" class="block text-sm font-semibold text-gray-700 mb-3">Search Cases</label>
                                <div class="relative">
                                    <input type="text"
                                           id="search"
                                           name="search"
                                           value="<?php echo htmlspecialchars($search); ?>"
                                           placeholder="Search by case number, title, or member name..."
                                           class="w-full px-4 py-3 pl-12 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fas fa-search text-gray-400"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="w-48">
                                <label for="case_type" class="block text-sm font-semibold text-gray-700 mb-3">Case Type</label>
                                <div class="relative">
                                    <select id="case_type" name="case_type" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white appearance-none">
                                        <option value="">All Types</option>
                                        <option value="medical" <?php echo $case_type_filter === 'medical' ? 'selected' : ''; ?>>Medical</option>
                                        <option value="financial" <?php echo $case_type_filter === 'financial' ? 'selected' : ''; ?>>Financial</option>
                                        <option value="educational" <?php echo $case_type_filter === 'educational' ? 'selected' : ''; ?>>Educational</option>
                                        <option value="emergency" <?php echo $case_type_filter === 'emergency' ? 'selected' : ''; ?>>Emergency</option>
                                        <option value="other" <?php echo $case_type_filter === 'other' ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                        <i class="fas fa-chevron-down text-gray-400"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="w-48">
                                <label for="status" class="block text-sm font-semibold text-gray-700 mb-3">Status</label>
                                <div class="relative">
                                    <select id="status" name="status" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white appearance-none">
                                        <option value="">All Statuses</option>
                                        <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="under_review" <?php echo $status_filter === 'under_review' ? 'selected' : ''; ?>>Under Review</option>
                                        <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                        <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                        <option value="disbursed" <?php echo $status_filter === 'disbursed' ? 'selected' : ''; ?>>Disbursed</option>
                                        <option value="closed" <?php echo $status_filter === 'closed' ? 'selected' : ''; ?>>Closed</option>
                                    </select>
                                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                        <i class="fas fa-chevron-down text-gray-400"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="w-48">
                                <label for="priority" class="block text-sm font-semibold text-gray-700 mb-3">Priority</label>
                                <div class="relative">
                                    <select id="priority" name="priority" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white appearance-none">
                                        <option value="">All Priorities</option>
                                        <option value="urgent" <?php echo $priority_filter === 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                                        <option value="high" <?php echo $priority_filter === 'high' ? 'selected' : ''; ?>>High</option>
                                        <option value="medium" <?php echo $priority_filter === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                        <option value="low" <?php echo $priority_filter === 'low' ? 'selected' : ''; ?>>Low</option>
                                    </select>
                                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                        <i class="fas fa-chevron-down text-gray-400"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="flex space-x-3">
                                <button type="submit" class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-blue-500 to-indigo-600 text-white rounded-xl hover:from-blue-600 hover:to-indigo-700 transition-all duration-200 shadow-lg hover:shadow-xl">
                                    <i class="fas fa-search mr-2"></i>
                                    Search
                                </button>
                                <a href="cases.php" class="inline-flex items-center px-6 py-3 border border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 transition-all duration-200 shadow-md hover:shadow-lg">
                                    <i class="fas fa-times mr-2"></i>
                                    Clear
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Welfare Cases List -->
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
                    <div class="bg-gradient-to-r from-gray-50 to-gray-100 px-6 py-4 border-b border-gray-200">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-xl font-bold text-gray-800 flex items-center">
                                    <i class="fas fa-clipboard-list mr-3 text-blue-600"></i>
                                    Welfare Cases Directory
                                </h3>
                                <p class="text-sm text-gray-600 mt-1">
                                    <?php echo number_format($total_records); ?> welfare cases found
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="p-6">
                        <?php if (empty($welfare_cases)): ?>
                            <div class="text-center py-16">
                                <div class="w-24 h-24 bg-gradient-to-br from-blue-100 to-blue-200 rounded-full flex items-center justify-center mx-auto mb-6">
                                    <i class="fas fa-clipboard-list text-blue-600 text-3xl"></i>
                                </div>
                                <h3 class="text-2xl font-bold text-gray-800 mb-3">No Welfare Cases Found</h3>
                                <p class="text-gray-600 mb-6 max-w-md mx-auto">
                                    <?php if (!empty($search) || !empty($case_type_filter) || !empty($status_filter) || !empty($priority_filter)): ?>
                                        No welfare cases match your search criteria. Try adjusting your filters.
                                    <?php else: ?>
                                        No welfare cases have been registered yet. Start by registering the first case.
                                    <?php endif; ?>
                                </p>
                                <div class="flex flex-col sm:flex-row gap-3 justify-center">
                                    <?php if (!empty($search) || !empty($case_type_filter) || !empty($status_filter) || !empty($priority_filter)): ?>
                                        <a href="cases.php" class="inline-flex items-center px-6 py-3 border border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 transition-all duration-200 shadow-md">
                                            <i class="fas fa-times mr-2"></i>
                                            Clear Filters
                                        </a>
                                    <?php endif; ?>
                                    <a href="register.php" class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-blue-500 to-indigo-600 text-white rounded-xl hover:from-blue-600 hover:to-indigo-700 transition-all duration-200 shadow-lg hover:shadow-xl">
                                        <i class="fas fa-plus mr-2"></i>
                                        Register First Case
                                    </a>
                                </div>
                            </div>
                        <?php else: ?>
                            <!-- Cases Table -->
                            <div class="overflow-x-auto">
                                <table class="w-full">
                                    <thead>
                                        <tr class="border-b border-gray-200">
                                            <th class="text-left py-4 px-4 font-semibold text-gray-700">Case Details</th>
                                            <th class="text-left py-4 px-4 font-semibold text-gray-700">Member</th>
                                            <th class="text-left py-4 px-4 font-semibold text-gray-700">Type & Priority</th>
                                            <th class="text-left py-4 px-4 font-semibold text-gray-700">Amount</th>
                                            <th class="text-left py-4 px-4 font-semibold text-gray-700">Status</th>
                                            <th class="text-left py-4 px-4 font-semibold text-gray-700">Date</th>
                                            <th class="text-left py-4 px-4 font-semibold text-gray-700">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        <?php foreach ($welfare_cases as $case): ?>
                                            <tr class="hover:bg-gray-50 transition-colors">
                                                <td class="py-4 px-4">
                                                    <div>
                                                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($case['case_number']); ?></p>
                                                        <p class="text-sm text-gray-600 font-medium"><?php echo htmlspecialchars($case['title']); ?></p>
                                                        <p class="text-xs text-gray-500 mt-1"><?php echo htmlspecialchars(substr($case['description'], 0, 80)) . (strlen($case['description']) > 80 ? '...' : ''); ?></p>
                                                    </div>
                                                </td>
                                                <td class="py-4 px-4">
                                                    <div>
                                                        <p class="font-medium text-gray-800"><?php echo htmlspecialchars($case['member_name']); ?></p>
                                                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($case['member_number']); ?></p>
                                                    </div>
                                                </td>
                                                <td class="py-4 px-4">
                                                    <div class="space-y-1">
                                                        <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-800">
                                                            <?php echo ucfirst($case['case_type']); ?>
                                                        </span>
                                                        <br>
                                                        <?php
                                                        $priority_colors = [
                                                            'urgent' => 'bg-red-100 text-red-800',
                                                            'high' => 'bg-orange-100 text-orange-800',
                                                            'medium' => 'bg-yellow-100 text-yellow-800',
                                                            'low' => 'bg-green-100 text-green-800'
                                                        ];
                                                        $priority_color = $priority_colors[$case['priority']] ?? 'bg-gray-100 text-gray-800';
                                                        ?>
                                                        <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full <?php echo $priority_color; ?>">
                                                            <?php echo ucfirst($case['priority']); ?>
                                                        </span>
                                                    </div>
                                                </td>
                                                <td class="py-4 px-4">
                                                    <p class="font-semibold text-gray-800">₵<?php echo number_format($case['amount_requested'], 2); ?></p>
                                                    <p class="text-xs text-gray-500">Requested</p>
                                                </td>
                                                <td class="py-4 px-4">
                                                    <?php
                                                    $status_colors = [
                                                        'pending' => 'bg-yellow-100 text-yellow-800',
                                                        'under_review' => 'bg-blue-100 text-blue-800',
                                                        'approved' => 'bg-green-100 text-green-800',
                                                        'rejected' => 'bg-red-100 text-red-800',
                                                        'disbursed' => 'bg-purple-100 text-purple-800',
                                                        'closed' => 'bg-gray-100 text-gray-800'
                                                    ];
                                                    $status_color = $status_colors[$case['status']] ?? 'bg-gray-100 text-gray-800';
                                                    ?>
                                                    <span class="inline-flex items-center px-3 py-1 text-xs font-medium rounded-full <?php echo $status_color; ?>">
                                                        <?php echo ucfirst(str_replace('_', ' ', $case['status'])); ?>
                                                    </span>
                                                </td>
                                                <td class="py-4 px-4">
                                                    <p class="text-sm text-gray-800"><?php echo date('M j, Y', strtotime($case['date_submitted'])); ?></p>
                                                    <p class="text-xs text-gray-500"><?php echo date('g:i A', strtotime($case['created_at'])); ?></p>
                                                </td>
                                                <td class="py-4 px-4">
                                                    <div class="flex space-x-2">
                                                        <a href="view_case.php?id=<?php echo urlencode($case['uuid']); ?>"
                                                           class="inline-flex items-center px-3 py-1 text-xs font-medium text-blue-600 bg-blue-50 rounded-lg hover:bg-blue-100 transition-colors"
                                                           title="View Details">
                                                            <i class="fas fa-eye mr-1"></i>
                                                            View
                                                        </a>
                                                        <a href="edit_case.php?id=<?php echo urlencode($case['uuid']); ?>"
                                                           class="inline-flex items-center px-3 py-1 text-xs font-medium text-green-600 bg-green-50 rounded-lg hover:bg-green-100 transition-colors"
                                                           title="Edit Case">
                                                            <i class="fas fa-edit mr-1"></i>
                                                            Edit
                                                        </a>
                                                        <button onclick="deleteCase('<?php echo htmlspecialchars($case['uuid']); ?>', '<?php echo htmlspecialchars($case['case_number']); ?>')"
                                                                class="inline-flex items-center px-3 py-1 text-xs font-medium text-red-600 bg-red-50 rounded-lg hover:bg-red-100 transition-colors"
                                                                title="Delete Case">
                                                            <i class="fas fa-trash mr-1"></i>
                                                            Delete
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Pagination -->
                            <?php if ($total_pages > 1): ?>
                                <div class="mt-6 flex flex-col sm:flex-row justify-between items-center space-y-3 sm:space-y-0">
                                    <div class="text-sm text-gray-600 flex items-center">
                                        <i class="fas fa-info-circle mr-2 text-blue-500"></i>
                                        Showing <span class="font-semibold text-gray-800"><?php echo $offset + 1; ?>-<?php echo min($offset + $limit, $total_records); ?></span>
                                        of <span class="font-semibold text-gray-800"><?php echo number_format($total_records); ?></span> cases
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <?php if ($page > 1): ?>
                                            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&case_type=<?php echo urlencode($case_type_filter); ?>&status=<?php echo urlencode($status_filter); ?>&priority=<?php echo urlencode($priority_filter); ?>"
                                               class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition-all duration-200 shadow-md hover:shadow-lg">
                                                <i class="fas fa-chevron-left mr-2"></i>
                                                Previous
                                            </a>
                                        <?php endif; ?>

                                        <div class="flex space-x-1">
                                            <?php
                                            $start_page = max(1, $page - 2);
                                            $end_page = min($total_pages, $page + 2);

                                            for ($i = $start_page; $i <= $end_page; $i++): ?>
                                                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&case_type=<?php echo urlencode($case_type_filter); ?>&status=<?php echo urlencode($status_filter); ?>&priority=<?php echo urlencode($priority_filter); ?>"
                                                   class="px-3 py-2 text-sm font-medium border rounded-lg transition-colors <?php echo $i === $page ? 'bg-gradient-to-r from-blue-500 to-indigo-600 text-white border-blue-500 shadow-lg' : 'text-gray-700 bg-white border-gray-300 hover:bg-gray-50'; ?>">
                                                    <?php echo $i; ?>
                                                </a>
                                            <?php endfor; ?>
                                        </div>

                                        <?php if ($page < $total_pages): ?>
                                            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&case_type=<?php echo urlencode($case_type_filter); ?>&status=<?php echo urlencode($status_filter); ?>&priority=<?php echo urlencode($priority_filter); ?>"
                                               class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 transition-all duration-200 shadow-md hover:shadow-lg">
                                                Next
                                                <i class="fas fa-chevron-right ml-2"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Approval Modal -->
<div id="approvalModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full">
            <div class="bg-gradient-to-r from-green-500 to-green-600 p-6 text-white rounded-t-2xl">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-green-600 rounded-full flex items-center justify-center mr-4">
                        <i class="fas fa-check-circle text-white text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold">Approve Welfare Case</h3>
                        <p class="text-green-100 text-sm">Set approved amount for disbursement</p>
                    </div>
                </div>
            </div>

            <div class="p-6">
                <p class="text-gray-700 mb-4">
                    Approve case <strong id="approveCaseNumber"></strong>?
                </p>

                <form id="approvalForm" method="POST">
                    <input type="hidden" name="action" value="approve_case">
                    <input type="hidden" name="case_uuid" id="approveCaseUuid">

                    <div class="mb-4">
                        <label for="approved_amount" class="block text-sm font-medium text-gray-700 mb-2">
                            Approved Amount (GHS)
                        </label>
                        <input type="number" 
                               name="approved_amount" 
                               id="approved_amount" 
                               step="0.01" 
                               min="0" 
                               required
                               class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all duration-200"
                               placeholder="Enter approved amount">
                        <p class="text-xs text-gray-500 mt-2">
                            Requested Amount: GHS <span id="requestedAmount" class="font-semibold">0.00</span>
                        </p>
                    </div>

                    <div class="flex items-center justify-end space-x-4 pt-4 border-t border-gray-200">
                        <button type="button" onclick="closeApprovalModal()"
                                class="px-6 py-3 border border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 transition-all duration-200">
                            Cancel
                        </button>
                        <button type="submit"
                                class="px-6 py-3 bg-gradient-to-r from-green-500 to-green-600 text-white rounded-xl hover:from-green-600 hover:to-green-700 transition-all duration-200 shadow-lg hover:shadow-xl">
                            <i class="fas fa-check mr-2"></i>
                            Approve Case
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full">
            <div class="bg-gradient-to-r from-red-500 to-red-600 p-6 text-white rounded-t-2xl">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-red-600 rounded-full flex items-center justify-center mr-4">
                        <i class="fas fa-exclamation-triangle text-white text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold">Delete Welfare Case</h3>
                        <p class="text-red-100 text-sm">This action cannot be undone</p>
                    </div>
                </div>
            </div>

            <div class="p-6">
                <p class="text-gray-700 mb-4">
                    Are you sure you want to delete case <strong id="deleteCaseNumber"></strong>?
                    This will permanently remove all case information and cannot be undone.
                </p>

                <form id="deleteForm" method="POST">
                    <input type="hidden" name="action" value="delete_case">
                    <input type="hidden" name="case_uuid" id="deleteCaseUuid">

                    <div class="flex items-center justify-end space-x-4 pt-4 border-t border-gray-200">
                        <button type="button" onclick="closeDeleteModal()"
                                class="px-6 py-3 border border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 transition-all duration-200">
                            Cancel
                        </button>
                        <button type="submit"
                                class="px-6 py-3 bg-gradient-to-r from-red-500 to-red-600 text-white rounded-xl hover:from-red-600 hover:to-red-700 transition-all duration-200 shadow-lg hover:shadow-xl">
                            <i class="fas fa-trash mr-2"></i>
                            Delete Case
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Enhanced search functionality for welfare cases
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('search');
    const caseTypeSelect = document.getElementById('case_type');
    const statusSelect = document.getElementById('status');
    const prioritySelect = document.getElementById('priority');
    const searchForm = searchInput ? searchInput.closest('form') : null;

    if (searchInput) {
        // Add search icon animation
        searchInput.addEventListener('focus', function() {
            this.parentElement.querySelector('.fas').classList.add('text-blue-500');
        });

        searchInput.addEventListener('blur', function() {
            if (!this.value) {
                this.parentElement.querySelector('.fas').classList.remove('text-blue-500');
            }
        });

        // Enable search on Enter key
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                if (searchForm) {
                    searchForm.submit();
                }
            }
        });
    }

    // Auto-submit on filter changes
    [caseTypeSelect, statusSelect, prioritySelect].forEach(select => {
        if (select) {
            select.addEventListener('change', function() {
                if (searchForm) {
                    searchForm.submit();
                }
            });
        }
    });

    // Handle search form submission
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            const submitButton = this.querySelector('button[type="submit"]');
            if (submitButton) {
                const originalContent = submitButton.innerHTML;
                submitButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Searching...';
                submitButton.disabled = true;

                // Re-enable button after a short delay (in case of errors)
                setTimeout(() => {
                    submitButton.innerHTML = originalContent;
                    submitButton.disabled = false;
                }, 5000);
            }
        });
    }

    // Add hover effects to case rows
    const caseRows = document.querySelectorAll('tbody tr');
    caseRows.forEach(row => {
        row.addEventListener('mouseenter', function() {
            this.style.transform = 'translateX(4px)';
            this.style.transition = 'transform 0.2s ease';
        });

        row.addEventListener('mouseleave', function() {
            this.style.transform = 'translateX(0)';
        });
    });
});
</script>

<?php include_once 'includes/footer.php'; ?>
