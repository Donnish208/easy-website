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

// Handle approval actions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = sanitizeInput($_POST['action']);
        $case_uuid = sanitizeInput($_POST['case_uuid']);
        $amount_approved = isset($_POST['amount_approved']) ? floatval($_POST['amount_approved']) : null;
        $notes = sanitizeInput($_POST['notes'] ?? '');
        $rejection_reason = sanitizeInput($_POST['rejection_reason'] ?? '');

        if ($action === 'approve') {
            // Approve the case
            $stmt = $db->prepare("
                UPDATE welfare_cases
                SET status = 'approved',
                    amount_approved = ?,
                    date_approved = NOW(),
                    approved_by = ?,
                    notes = CONCAT(COALESCE(notes, ''), '\n\nApproval Notes: ', ?),
                    updated_at = NOW(),
                    updated_by = ?
                WHERE uuid = ? AND status IN ('pending', 'under_review')
            ");
            $stmt->execute([$amount_approved, $_SESSION['user_id'], $notes, $_SESSION['user_id'], $case_uuid]);

            if ($stmt->rowCount() > 0) {
                // Log the approval in status history
                try {
                    $stmt = $db->prepare("
                        INSERT INTO member_status_history (
                            uuid, member_uuid, old_status, new_status, reason, changed_by
                        ) VALUES (?,
                            (SELECT m.uuid FROM members m JOIN welfare_cases wc ON m.id = wc.member_id WHERE wc.uuid = ?),
                            'pending', 'approved', ?, ?
                        )
                    ");
                    $stmt->execute([generateUUID(), $case_uuid, "Case approved with amount: ₵" . number_format($amount_approved, 2), $_SESSION['user_id']]);
                } catch (PDOException $e) {
                    // Continue even if history logging fails
                    logError('Status history logging failed: ' . $e->getMessage());
                }

                $message = 'Case approved successfully!';
                $message_type = 'success';
            } else {
                $message = 'Failed to approve case. Case may not exist or already processed.';
                $message_type = 'error';
            }

        } elseif ($action === 'reject') {
            // Reject the case
            $stmt = $db->prepare("
                UPDATE welfare_cases
                SET status = 'rejected',
                    date_reviewed = NOW(),
                    reviewed_by = ?,
                    rejection_reason = ?,
                    notes = CONCAT(COALESCE(notes, ''), '\n\nRejection Notes: ', ?),
                    updated_at = NOW(),
                    updated_by = ?
                WHERE uuid = ? AND status IN ('pending', 'under_review')
            ");
            $stmt->execute([$_SESSION['user_id'], $rejection_reason, $notes, $_SESSION['user_id'], $case_uuid]);

            if ($stmt->rowCount() > 0) {
                $message = 'Case rejected successfully.';
                $message_type = 'success';
            } else {
                $message = 'Failed to reject case. Case may not exist or already processed.';
                $message_type = 'error';
            }

        } elseif ($action === 'review') {
            // Mark case as under review
            $stmt = $db->prepare("
                UPDATE welfare_cases
                SET status = 'under_review',
                    date_reviewed = NOW(),
                    reviewed_by = ?,
                    notes = CONCAT(COALESCE(notes, ''), '\n\nReview Notes: ', ?),
                    updated_at = NOW(),
                    updated_by = ?
                WHERE uuid = ? AND status = 'pending'
            ");
            $stmt->execute([$_SESSION['user_id'], $notes, $_SESSION['user_id'], $case_uuid]);

            if ($stmt->rowCount() > 0) {
                $message = 'Case marked as under review.';
                $message_type = 'success';
            } else {
                $message = 'Failed to update case status.';
                $message_type = 'error';
            }
        } elseif ($action === 'delete') {
            // Delete the case
            try {
                // Get case details for confirmation message
                $stmt = $db->prepare("
                    SELECT wc.case_number, wc.title, CONCAT(m.first_name, ' ', m.last_name) as member_name 
                    FROM welfare_cases wc 
                    JOIN members m ON wc.member_id = m.id 
                    WHERE wc.uuid = ?
                ");
                $stmt->execute([$case_uuid]);
                $case_details = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($case_details) {
                    // Delete the case
                    $stmt = $db->prepare("DELETE FROM welfare_cases WHERE uuid = ?");
                    $stmt->execute([$case_uuid]);

                    if ($stmt->rowCount() > 0) {
                        $message = "Case \"{$case_details['case_number']}\" has been deleted successfully.";
                        $message_type = 'success';
                    } else {
                        $message = 'Failed to delete case. Please try again.';
                        $message_type = 'error';
                    }
                } else {
                    $message = 'Case not found.';
                    $message_type = 'error';
                }
            } catch (PDOException $e) {
                $message = 'Error deleting case: ' . $e->getMessage();
                $message_type = 'error';
                logError('Case deletion failed: ' . $e->getMessage());
            }
        }

    } catch (PDOException $e) {
        $message = 'Database error: ' . $e->getMessage();
        $message_type = 'error';
        logError('Approval action failed: ' . $e->getMessage());
    }
}

// Get pending cases for approval
try {
    $stmt = $db->prepare("
        SELECT
            wc.*,
            m.first_name,
            m.last_name,
            m.member_number,
            m.email,
            m.phone,
            CONCAT(m.first_name, ' ', m.last_name) as member_name,
            u.username as created_by_name
        FROM welfare_cases wc
        JOIN members m ON wc.member_id = m.id
        LEFT JOIN users u ON wc.created_by = u.id
        WHERE wc.status IN ('pending', 'under_review')
        ORDER BY
            CASE wc.priority
                WHEN 'urgent' THEN 1
                WHEN 'high' THEN 2
                WHEN 'medium' THEN 3
                WHEN 'low' THEN 4
            END,
            wc.date_submitted ASC
    ");
    $stmt->execute();
    $pending_cases = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get approval statistics
    $stmt = $db->prepare("
        SELECT
            COUNT(*) as total_pending,
            COUNT(CASE WHEN priority = 'urgent' THEN 1 END) as urgent_count,
            COUNT(CASE WHEN priority = 'high' THEN 1 END) as high_count,
            COUNT(CASE WHEN status = 'under_review' THEN 1 END) as under_review_count,
            SUM(amount_requested) as total_amount_pending
        FROM welfare_cases
        WHERE status IN ('pending', 'under_review')
    ");
    $stmt->execute();
    $approval_stats = $stmt->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error_message = "Error fetching approval data: " . $e->getMessage();
    logError($error_message);
}

$page_title = 'Case Approvals';
$breadcrumb = [
    ['title' => 'Welfare Management', 'url' => 'welfare_dashboard.php'],
    ['title' => 'Case Approvals']
];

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
                <!-- Message Display -->
                <?php if (!empty($message)): ?>
                    <div class="<?php echo $message_type === 'success' ? 'bg-green-50 border-l-4 border-green-400' : 'bg-red-50 border-l-4 border-red-400'; ?> p-6 mb-8 rounded-r-xl shadow-lg">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-10 h-10 <?php echo $message_type === 'success' ? 'bg-green-100' : 'bg-red-100'; ?> rounded-full flex items-center justify-center">
                                    <i class="fas <?php echo $message_type === 'success' ? 'fa-check-circle text-green-600' : 'fa-exclamation-circle text-red-600'; ?>"></i>
                                </div>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-lg font-semibold <?php echo $message_type === 'success' ? 'text-green-800' : 'text-red-800'; ?> mb-1">
                                    <?php echo $message_type === 'success' ? '✅ Success!' : '❌ Error!'; ?>
                                </h3>
                                <p class="<?php echo $message_type === 'success' ? 'text-green-700' : 'text-red-700'; ?>">
                                    <?php echo htmlspecialchars($message); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Approval Statistics -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <!-- Total Pending -->
                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 hover:shadow-xl transition-shadow">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Pending Cases</p>
                                <p class="text-3xl font-bold text-gray-900"><?php echo number_format($approval_stats['total_pending'] ?? 0); ?></p>
                                <p class="text-sm text-gray-500 mt-1">Awaiting approval</p>
                            </div>
                            <div class="w-12 h-12 bg-yellow-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-clock text-yellow-600 text-xl"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Urgent Cases -->
                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 hover:shadow-xl transition-shadow">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Urgent Cases</p>
                                <p class="text-3xl font-bold text-red-600"><?php echo number_format($approval_stats['urgent_count'] ?? 0); ?></p>
                                <p class="text-sm text-gray-500 mt-1">Immediate attention</p>
                            </div>
                            <div class="w-12 h-12 bg-red-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Under Review -->
                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 hover:shadow-xl transition-shadow">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Under Review</p>
                                <p class="text-3xl font-bold text-blue-600"><?php echo number_format($approval_stats['under_review_count'] ?? 0); ?></p>
                                <p class="text-sm text-gray-500 mt-1">Being reviewed</p>
                            </div>
                            <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-search text-blue-600 text-xl"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Total Amount -->
                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 hover:shadow-xl transition-shadow">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-600">Total Amount</p>
                                <p class="text-3xl font-bold text-green-600">₵<?php echo number_format($approval_stats['total_amount_pending'] ?? 0, 0); ?></p>
                                <p class="text-sm text-gray-500 mt-1">Pending approval</p>
                            </div>
                            <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-money-bill-wave text-green-600 text-xl"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Page Header -->
                <div class="mb-8">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
                        <div class="mb-6 lg:mb-0">
                            <h1 class="text-4xl font-bold bg-gradient-to-r from-green-600 via-green-700 to-emerald-600 bg-clip-text text-transparent mb-3">
                                Case Approvals
                            </h1>
                            <p class="text-lg text-gray-600 mb-2">Review and approve pending welfare assistance cases</p>
                            <div class="flex items-center text-sm text-gray-500">
                                <i class="fas fa-clock mr-2 text-green-600"></i>
                                <span>Pending cases prioritized by urgency level</span>
                            </div>
                        </div>
                        <div class="flex flex-col sm:flex-row gap-3">
                            <a href="cases.php" class="inline-flex items-center px-5 py-3 border border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 transition-all duration-200 shadow-md hover:shadow-lg">
                                <i class="fas fa-list mr-2"></i>
                                All Cases
                            </a>
                            <a href="register.php" class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-green-500 to-emerald-600 text-white rounded-xl hover:from-green-600 hover:to-emerald-700 transition-all duration-200 shadow-lg hover:shadow-xl transform hover:-translate-y-0.5">
                                <i class="fas fa-plus mr-2"></i>
                                New Case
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
                
                <!-- Pending Cases for Approval -->
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
                    <div class="bg-gradient-to-r from-gray-50 to-gray-100 px-6 py-4 border-b border-gray-200">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-xl font-bold text-gray-800 flex items-center">
                                    <i class="fas fa-clipboard-check mr-3 text-green-600"></i>
                                    Pending Approvals
                                </h3>
                                <p class="text-sm text-gray-600 mt-1">Cases awaiting approval (sorted by urgency)</p>
                            </div>
                        </div>
                    </div>

                    <div class="p-6">
                        <?php if (empty($pending_cases)): ?>
                            <div class="text-center py-16">
                                <div class="w-24 h-24 bg-gradient-to-br from-green-100 to-green-200 rounded-full flex items-center justify-center mx-auto mb-6">
                                    <i class="fas fa-check-circle text-green-600 text-3xl"></i>
                                </div>
                                <h3 class="text-2xl font-bold text-gray-800 mb-3">All Caught Up!</h3>
                                <p class="text-gray-600 mb-6 max-w-md mx-auto">
                                    There are no pending welfare cases requiring approval at this time.
                                </p>
                                <div class="flex flex-col sm:flex-row gap-3 justify-center">
                                    <a href="cases.php" class="inline-flex items-center px-6 py-3 border border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 transition-all duration-200 shadow-md">
                                        <i class="fas fa-list mr-2"></i>
                                        View All Cases
                                    </a>
                                    <a href="register.php" class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-green-500 to-emerald-600 text-white rounded-xl hover:from-green-600 hover:to-emerald-700 transition-all duration-200 shadow-lg hover:shadow-xl">
                                        <i class="fas fa-plus mr-2"></i>
                                        Register New Case
                                    </a>
                                </div>
                            </div>
                        <?php else: ?>
                            <!-- Cases List -->
                            <div class="space-y-6">
                                <?php foreach ($pending_cases as $case): ?>
                                    <div class="border border-gray-200 rounded-2xl p-6 hover:shadow-lg transition-shadow">
                                        <!-- Case Header -->
                                        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between mb-6">
                                            <div class="flex-1">
                                                <div class="flex items-center mb-3">
                                                    <h4 class="text-xl font-bold text-gray-800 mr-4"><?php echo htmlspecialchars($case['case_number']); ?></h4>
                                                    <?php
                                                    $priority_colors = [
                                                        'urgent' => 'bg-red-100 text-red-800 border-red-200',
                                                        'high' => 'bg-orange-100 text-orange-800 border-orange-200',
                                                        'medium' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
                                                        'low' => 'bg-green-100 text-green-800 border-green-200'
                                                    ];
                                                    $priority_color = $priority_colors[$case['priority']] ?? 'bg-gray-100 text-gray-800 border-gray-200';
                                                    ?>
                                                    <span class="inline-flex items-center px-3 py-1 text-xs font-bold rounded-full border <?php echo $priority_color; ?>">
                                                        <?php echo ucfirst($case['priority']); ?> Priority
                                                    </span>
                                                    <?php
                                                    $status_colors = [
                                                        'pending' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
                                                        'under_review' => 'bg-blue-100 text-blue-800 border-blue-200'
                                                    ];
                                                    $status_color = $status_colors[$case['status']] ?? 'bg-gray-100 text-gray-800 border-gray-200';
                                                    ?>
                                                    <span class="ml-2 inline-flex items-center px-3 py-1 text-xs font-bold rounded-full border <?php echo $status_color; ?>">
                                                        <?php echo ucfirst(str_replace('_', ' ', $case['status'])); ?>
                                                    </span>
                                                </div>
                                                <h5 class="text-lg font-semibold text-gray-700 mb-2"><?php echo htmlspecialchars($case['title']); ?></h5>
                                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-gray-600">
                                                    <div>
                                                        <p><strong>Member:</strong> <?php echo htmlspecialchars($case['member_name']); ?> (<?php echo htmlspecialchars($case['member_number']); ?>)</p>
                                                        <p><strong>Type:</strong> <?php echo ucfirst($case['case_type']); ?></p>
                                                        <p><strong>Submitted:</strong> <?php echo date('M j, Y', strtotime($case['date_submitted'])); ?></p>
                                                    </div>
                                                    <div>
                                                        <p><strong>Amount Requested:</strong> ₵<?php echo number_format($case['amount_requested'], 2); ?></p>
                                                        <p><strong>Contact:</strong> <?php echo htmlspecialchars($case['phone'] ?: 'N/A'); ?></p>
                                                        <p><strong>Created by:</strong> <?php echo htmlspecialchars($case['created_by_name'] ?: 'Unknown'); ?></p>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Case Action Buttons -->
                                            <div class="lg:flex-shrink-0 lg:ml-6">
                                                <div class="flex flex-wrap gap-2 lg:flex-col lg:gap-3">
                                                    <!-- View Case Button -->
                                                    <button onclick="viewCase('<?php echo htmlspecialchars($case['uuid']); ?>')"
                                                            class="inline-flex items-center px-3 py-2 text-sm font-medium text-blue-700 bg-blue-100 rounded-lg hover:bg-blue-200 transition-colors"
                                                            title="View Case Details">
                                                        <i class="fas fa-eye mr-2"></i>
                                                        View
                                                    </button>

                                                    <!-- Edit Case Button -->
                                                    <button onclick="editCase('<?php echo htmlspecialchars($case['uuid']); ?>')"
                                                            class="inline-flex items-center px-3 py-2 text-sm font-medium text-yellow-700 bg-yellow-100 rounded-lg hover:bg-yellow-200 transition-colors"
                                                            title="Edit Case">
                                                        <i class="fas fa-edit mr-2"></i>
                                                        Edit
                                                    </button>

                                                    <!-- Delete Case Button -->
                                                    <button onclick="deleteCase('<?php echo htmlspecialchars($case['uuid']); ?>', '<?php echo htmlspecialchars($case['case_number']); ?>', '<?php echo htmlspecialchars($case['title']); ?>')"
                                                            class="inline-flex items-center px-3 py-2 text-sm font-medium text-red-700 bg-red-100 rounded-lg hover:bg-red-200 transition-colors"
                                                            title="Delete Case">
                                                        <i class="fas fa-trash mr-2"></i>
                                                        Delete
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Case Description -->
                                        <div class="mb-6">
                                            <h6 class="font-semibold text-gray-700 mb-2">Case Description:</h6>
                                            <p class="text-gray-600 bg-gray-50 p-4 rounded-xl"><?php echo nl2br(htmlspecialchars($case['description'])); ?></p>
                                            <?php if (!empty($case['notes'])): ?>
                                                <div class="mt-3">
                                                    <h6 class="font-semibold text-gray-700 mb-2">Additional Notes:</h6>
                                                    <p class="text-gray-600 bg-blue-50 p-4 rounded-xl"><?php echo nl2br(htmlspecialchars($case['notes'])); ?></p>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Approval Actions -->
                                        <div class="border-t border-gray-200 pt-6">
                                            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                                                <!-- Approve Form -->
                                                <div class="bg-green-50 p-4 rounded-xl border border-green-200">
                                                    <h6 class="font-semibold text-green-800 mb-3 flex items-center">
                                                        <i class="fas fa-check-circle mr-2"></i>
                                                        Approve Case
                                                    </h6>
                                                    <form method="POST" class="space-y-3">
                                                        <input type="hidden" name="action" value="approve">
                                                        <input type="hidden" name="case_uuid" value="<?php echo htmlspecialchars($case['uuid']); ?>">
                                                        <div>
                                                            <label class="block text-sm font-medium text-gray-700 mb-1">Approved Amount (₵)</label>
                                                            <input type="number"
                                                                   name="amount_approved"
                                                                   value="<?php echo $case['amount_requested']; ?>"
                                                                   min="0"
                                                                   step="0.01"
                                                                   required
                                                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500">
                                                        </div>
                                                        <div>
                                                            <label class="block text-sm font-medium text-gray-700 mb-1">Approval Notes</label>
                                                            <textarea name="notes"
                                                                      rows="2"
                                                                      placeholder="Optional approval notes..."
                                                                      class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 resize-none"></textarea>
                                                        </div>
                                                        <button type="submit"
                                                                class="w-full inline-flex items-center justify-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors font-medium">
                                                            <i class="fas fa-check mr-2"></i>
                                                            Approve Case
                                                        </button>
                                                    </form>
                                                </div>

                                                <!-- Review Form -->
                                                <div class="bg-blue-50 p-4 rounded-xl border border-blue-200">
                                                    <h6 class="font-semibold text-blue-800 mb-3 flex items-center">
                                                        <i class="fas fa-search mr-2"></i>
                                                        Mark for Review
                                                    </h6>
                                                    <form method="POST" class="space-y-3">
                                                        <input type="hidden" name="action" value="review">
                                                        <input type="hidden" name="case_uuid" value="<?php echo htmlspecialchars($case['uuid']); ?>">
                                                        <div>
                                                            <label class="block text-sm font-medium text-gray-700 mb-1">Review Notes</label>
                                                            <textarea name="notes"
                                                                      rows="3"
                                                                      placeholder="Reason for review, additional information needed..."
                                                                      class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 resize-none"></textarea>
                                                        </div>
                                                        <button type="submit"
                                                                class="w-full inline-flex items-center justify-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-medium">
                                                            <i class="fas fa-search mr-2"></i>
                                                            Mark for Review
                                                        </button>
                                                    </form>
                                                </div>

                                                <!-- Reject Form -->
                                                <div class="bg-red-50 p-4 rounded-xl border border-red-200">
                                                    <h6 class="font-semibold text-red-800 mb-3 flex items-center">
                                                        <i class="fas fa-times-circle mr-2"></i>
                                                        Reject Case
                                                    </h6>
                                                    <form method="POST" class="space-y-3">
                                                        <input type="hidden" name="action" value="reject">
                                                        <input type="hidden" name="case_uuid" value="<?php echo htmlspecialchars($case['uuid']); ?>">
                                                        <div>
                                                            <label class="block text-sm font-medium text-gray-700 mb-1">Rejection Reason</label>
                                                            <textarea name="rejection_reason"
                                                                      rows="2"
                                                                      required
                                                                      placeholder="Reason for rejection..."
                                                                      class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 resize-none"></textarea>
                                                        </div>
                                                        <div>
                                                            <label class="block text-sm font-medium text-gray-700 mb-1">Additional Notes</label>
                                                            <textarea name="notes"
                                                                      rows="2"
                                                                      placeholder="Optional additional notes..."
                                                                      class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-red-500 resize-none"></textarea>
                                                        </div>
                                                        <button type="submit"
                                                                class="w-full inline-flex items-center justify-center px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors font-medium"
                                                                onclick="return confirm('Are you sure you want to reject this case? This action cannot be undone.')">
                                                            <i class="fas fa-times mr-2"></i>
                                                            Reject Case
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
// Enhanced approval functionality
document.addEventListener('DOMContentLoaded', function() {
    // Auto-calculate approval amounts
    const approvalForms = document.querySelectorAll('form[method="POST"]');

    approvalForms.forEach(form => {
        const action = form.querySelector('input[name="action"]')?.value;

        if (action === 'approve') {
            const amountInput = form.querySelector('input[name="amount_approved"]');

            if (amountInput) {
                // Format amount input
                amountInput.addEventListener('input', function() {
                    let value = this.value.replace(/[^\d.]/g, '');
                    if (value) {
                        this.value = parseFloat(value).toFixed(2);
                    }
                });

                amountInput.addEventListener('blur', function() {
                    if (this.value && !isNaN(this.value)) {
                        this.value = parseFloat(this.value).toFixed(2);
                    }
                });
            }
        }

        // Form submission handling
        form.addEventListener('submit', function(e) {
            const submitButton = this.querySelector('button[type="submit"]');
            const action = this.querySelector('input[name="action"]')?.value;

            // Show confirmation for rejection
            if (action === 'reject') {
                const rejectionReason = this.querySelector('textarea[name="rejection_reason"]')?.value;
                if (!rejectionReason || rejectionReason.trim().length < 10) {
                    e.preventDefault();
                    showNotification('Please provide a detailed rejection reason (at least 10 characters)', 'error');
                    return;
                }
            }

            // Show confirmation for approval
            if (action === 'approve') {
                const amount = this.querySelector('input[name="amount_approved"]')?.value;
                if (!amount || parseFloat(amount) <= 0) {
                    e.preventDefault();
                    showNotification('Please enter a valid approval amount', 'error');
                    return;
                }

                if (!confirm(`Are you sure you want to approve this case for ₵${parseFloat(amount).toLocaleString()}?`)) {
                    e.preventDefault();
                    return;
                }
            }

            // Show loading state
            if (submitButton) {
                const originalContent = submitButton.innerHTML;
                const loadingText = action === 'approve' ? 'Approving...' :
                                   action === 'reject' ? 'Rejecting...' : 'Processing...';

                submitButton.innerHTML = `<i class="fas fa-spinner fa-spin mr-2"></i>${loadingText}`;
                submitButton.disabled = true;

                // Re-enable button after timeout (in case of errors)
                setTimeout(() => {
                    submitButton.innerHTML = originalContent;
                    submitButton.disabled = false;
                }, 10000);
            }
        });
    });

    // Add hover effects to case cards
    const caseCards = document.querySelectorAll('.border.border-gray-200.rounded-2xl');
    caseCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
            this.style.transition = 'transform 0.2s ease, box-shadow 0.2s ease';
        });

        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });

    // Character counter for textareas
    const textareas = document.querySelectorAll('textarea');
    textareas.forEach(textarea => {
        const maxLength = 500;
        const counter = document.createElement('div');
        counter.className = 'text-xs text-gray-500 mt-1 text-right';
        textarea.parentNode.appendChild(counter);

        function updateCounter() {
            const remaining = maxLength - textarea.value.length;
            counter.textContent = `${textarea.value.length}/${maxLength} characters`;

            if (remaining < 50) {
                counter.className = 'text-xs text-orange-500 mt-1 text-right';
            } else if (remaining < 20) {
                counter.className = 'text-xs text-red-500 mt-1 text-right';
            } else {
                counter.className = 'text-xs text-gray-500 mt-1 text-right';
            }
        }

        textarea.addEventListener('input', updateCounter);
        updateCounter();
    });
});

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

// Auto-refresh page every 5 minutes to check for new cases
setInterval(() => {
    if (document.visibilityState === 'visible') {
        window.location.reload();
    }
}, 300000); // 5 minutes

// Case management functions
function viewCase(caseUuid) {
    showCaseModal(caseUuid, 'view');
}

function editCase(caseUuid) {
    showCaseModal(caseUuid, 'edit');
}

function deleteCase(caseUuid, caseNumber, caseTitle) {
    showDeleteModal(caseUuid, caseNumber, caseTitle);
}

// Show case view/edit modal
function showCaseModal(caseUuid, mode) {
    const modalTitle = mode === 'view' ? 'View Case Details' : 'Edit Case';
    const modalIcon = mode === 'view' ? 'fas fa-eye' : 'fas fa-edit';
    const modalColor = mode === 'view' ? 'blue' : 'yellow';

    // For now, redirect to a case details page (you can implement modal later)
    if (mode === 'view') {
        window.open(`case-details.php?uuid=${caseUuid}`, '_blank');
    } else {
        window.location.href = `edit-case.php?uuid=${caseUuid}`;
    }
}

// Show delete confirmation modal
function showDeleteModal(caseUuid, caseNumber, caseTitle) {
    const modalHTML = `
        <div id="deleteCaseModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 flex items-center justify-center">
            <div class="relative bg-white rounded-xl shadow-2xl max-w-md w-full mx-4 transform transition-all">
                <!-- Modal Header -->
                <div class="bg-red-50 px-6 py-4 border-b border-red-100 rounded-t-xl">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-exclamation-triangle text-red-600 text-lg"></i>
                            </div>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-lg font-semibold text-red-900">Delete Case</h3>
                            <p class="text-sm text-red-700">This action cannot be undone</p>
                        </div>
                    </div>
                </div>

                <!-- Modal Body -->
                <div class="px-6 py-4">
                    <p class="text-gray-700 mb-4">Are you sure you want to delete this welfare case?</p>

                    <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                        <div class="space-y-2">
                            <div class="flex justify-between">
                                <span class="text-sm font-medium text-gray-600">Case Number:</span>
                                <span class="text-sm text-gray-900 font-semibold">${caseNumber}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-sm font-medium text-gray-600">Case Title:</span>
                                <span class="text-sm text-gray-900 font-semibold">${caseTitle}</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 p-3 bg-yellow-50 border border-yellow-200 rounded-lg">
                        <div class="flex items-start">
                            <i class="fas fa-info-circle text-yellow-600 mt-0.5 mr-2"></i>
                            <p class="text-sm text-yellow-800">
                                <strong>Warning:</strong> This will permanently delete the case and all associated data.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="bg-gray-50 px-6 py-4 border-t border-gray-200 rounded-b-xl flex justify-end space-x-3">
                    <button type="button" onclick="closeDeleteModal()"
                            class="px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors focus:outline-none focus:ring-2 focus:ring-gray-500">
                        <i class="fas fa-times mr-2"></i>Cancel
                    </button>
                    <button type="button" onclick="confirmDeleteCase('${caseUuid}')"
                            class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors focus:outline-none focus:ring-2 focus:ring-red-500">
                        <i class="fas fa-trash mr-2"></i>Delete Case
                    </button>
                </div>
            </div>
        </div>
    `;

    // Add modal to page
    document.body.insertAdjacentHTML('beforeend', modalHTML);

    // Add animation
    setTimeout(() => {
        const modal = document.getElementById('deleteCaseModal');
        if (modal) {
            modal.classList.add('opacity-100');
        }
    }, 10);
}

// Close delete modal
function closeDeleteModal() {
    const modal = document.getElementById('deleteCaseModal');
    if (modal) {
        modal.classList.add('opacity-0');
        setTimeout(() => {
            modal.remove();
        }, 200);
    }
}

// Confirm deletion and submit form
function confirmDeleteCase(caseUuid) {
    // Create a form to submit the delete request
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '';

    // Add hidden inputs
    const actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'action';
    actionInput.value = 'delete';
    form.appendChild(actionInput);

    const uuidInput = document.createElement('input');
    uuidInput.type = 'hidden';
    uuidInput.name = 'case_uuid';
    uuidInput.value = caseUuid;
    form.appendChild(uuidInput);

    // Submit the form
    document.body.appendChild(form);
    form.submit();
}

// Close modal when clicking outside
document.addEventListener('click', function(event) {
    const modal = document.getElementById('deleteCaseModal');
    if (modal && event.target === modal) {
        closeDeleteModal();
    }
});

// Close modal with Escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeDeleteModal();
    }
});
</script>

<?php include_once 'includes/footer.php'; ?>
