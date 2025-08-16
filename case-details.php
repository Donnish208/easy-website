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

// Get case UUID from URL
$case_uuid = $_GET['uuid'] ?? '';

if (empty($case_uuid)) {
    header('Location: approvals.php?error=invalid_case');
    exit();
}

// Fetch case details
try {
    $stmt = $db->prepare("
        SELECT 
            wc.*,
            m.first_name, m.last_name, m.member_number, m.phone, m.email,
            CONCAT(m.first_name, ' ', m.last_name) as member_name,
            cb.first_name as created_by_first_name, cb.last_name as created_by_last_name,
            CONCAT(cb.first_name, ' ', cb.last_name) as created_by_name,
            ab.first_name as approved_by_first_name, ab.last_name as approved_by_last_name,
            CONCAT(ab.first_name, ' ', ab.last_name) as approved_by_name,
            rb.first_name as reviewed_by_first_name, rb.last_name as reviewed_by_last_name,
            CONCAT(rb.first_name, ' ', rb.last_name) as reviewed_by_name
        FROM welfare_cases wc
        LEFT JOIN members m ON wc.member_uuid = m.uuid
        LEFT JOIN users cb ON wc.created_by = cb.id
        LEFT JOIN users ab ON wc.approved_by = ab.id
        LEFT JOIN users rb ON wc.reviewed_by = rb.id
        WHERE wc.uuid = ?
    ");
    $stmt->execute([$case_uuid]);
    $case = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$case) {
        header('Location: approvals.php?error=case_not_found');
        exit();
    }
} catch (PDOException $e) {
    logError('Case details fetch error: ' . $e->getMessage());
    header('Location: approvals.php?error=database_error');
    exit();
}

$page_title = 'Case Details - ' . $case['case_number'];
$base_url = '/welfare';

include_once 'includes/header.php';
?>

<div class="flex h-screen bg-gradient-to-br from-gray-50 via-white to-gray-100">
    <!-- Sidebar -->
    <?php include_once 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col overflow-hidden">
        <!-- Header -->
        <header class="bg-white shadow-sm border-b border-gray-200 px-6 py-4">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">Case Details</h1>
                    <p class="text-gray-600 mt-1">Viewing welfare case information</p>
                </div>
                <div class="flex space-x-3">
                    <a href="approvals.php" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Approvals
                    </a>
                    <a href="edit-case.php?uuid=<?php echo urlencode($case['uuid']); ?>" class="px-4 py-2 bg-yellow-600 text-white rounded-lg hover:bg-yellow-700 transition-colors">
                        <i class="fas fa-edit mr-2"></i>Edit Case
                    </a>
                </div>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="flex-1 overflow-y-auto p-6">
            <div class="max-w-4xl mx-auto">
                <!-- Case Header -->
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 mb-6">
                    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between mb-6">
                        <div class="flex-1">
                            <div class="flex items-center mb-3">
                                <h2 class="text-2xl font-bold text-gray-800 mr-4"><?php echo htmlspecialchars($case['case_number']); ?></h2>
                                <?php
                                $priority_colors = [
                                    'urgent' => 'bg-red-100 text-red-800 border-red-200',
                                    'high' => 'bg-orange-100 text-orange-800 border-orange-200',
                                    'medium' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
                                    'low' => 'bg-green-100 text-green-800 border-green-200'
                                ];
                                $priority_color = $priority_colors[$case['priority']] ?? 'bg-gray-100 text-gray-800 border-gray-200';
                                ?>
                                <span class="inline-flex items-center px-3 py-1 text-sm font-bold rounded-full border <?php echo $priority_color; ?>">
                                    <?php echo ucfirst($case['priority']); ?> Priority
                                </span>
                                <?php
                                $status_colors = [
                                    'pending' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
                                    'under_review' => 'bg-blue-100 text-blue-800 border-blue-200',
                                    'approved' => 'bg-green-100 text-green-800 border-green-200',
                                    'rejected' => 'bg-red-100 text-red-800 border-red-200'
                                ];
                                $status_color = $status_colors[$case['status']] ?? 'bg-gray-100 text-gray-800 border-gray-200';
                                ?>
                                <span class="ml-2 inline-flex items-center px-3 py-1 text-sm font-bold rounded-full border <?php echo $status_color; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $case['status'])); ?>
                                </span>
                            </div>
                            <h3 class="text-xl font-semibold text-gray-700 mb-4"><?php echo htmlspecialchars($case['title']); ?></h3>
                        </div>
                    </div>

                    <!-- Case Information Grid -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <!-- Member Information -->
                        <div class="bg-blue-50 p-4 rounded-xl border border-blue-200">
                            <h4 class="font-semibold text-blue-800 mb-3 flex items-center">
                                <i class="fas fa-user mr-2"></i>Member Information
                            </h4>
                            <div class="space-y-2 text-sm">
                                <p><strong>Name:</strong> <?php echo htmlspecialchars($case['member_name']); ?></p>
                                <p><strong>Member #:</strong> <?php echo htmlspecialchars($case['member_number']); ?></p>
                                <p><strong>Phone:</strong> <?php echo htmlspecialchars($case['phone'] ?: 'N/A'); ?></p>
                                <p><strong>Email:</strong> <?php echo htmlspecialchars($case['email'] ?: 'N/A'); ?></p>
                            </div>
                        </div>

                        <!-- Case Details -->
                        <div class="bg-green-50 p-4 rounded-xl border border-green-200">
                            <h4 class="font-semibold text-green-800 mb-3 flex items-center">
                                <i class="fas fa-file-alt mr-2"></i>Case Details
                            </h4>
                            <div class="space-y-2 text-sm">
                                <p><strong>Type:</strong> <?php echo ucfirst($case['case_type']); ?></p>
                                <p><strong>Submitted:</strong> <?php echo date('M j, Y g:i A', strtotime($case['date_submitted'])); ?></p>
                                <p><strong>Amount Requested:</strong> ₵<?php echo number_format($case['amount_requested'], 2); ?></p>
                                <?php if ($case['amount_approved']): ?>
                                    <p><strong>Amount Approved:</strong> ₵<?php echo number_format($case['amount_approved'], 2); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Status Information -->
                        <div class="bg-purple-50 p-4 rounded-xl border border-purple-200">
                            <h4 class="font-semibold text-purple-800 mb-3 flex items-center">
                                <i class="fas fa-info-circle mr-2"></i>Status Information
                            </h4>
                            <div class="space-y-2 text-sm">
                                <p><strong>Created by:</strong> <?php echo htmlspecialchars($case['created_by_name'] ?: 'Unknown'); ?></p>
                                <?php if ($case['reviewed_by_name']): ?>
                                    <p><strong>Reviewed by:</strong> <?php echo htmlspecialchars($case['reviewed_by_name']); ?></p>
                                    <p><strong>Review Date:</strong> <?php echo date('M j, Y g:i A', strtotime($case['date_reviewed'])); ?></p>
                                <?php endif; ?>
                                <?php if ($case['approved_by_name']): ?>
                                    <p><strong>Approved by:</strong> <?php echo htmlspecialchars($case['approved_by_name']); ?></p>
                                    <p><strong>Approval Date:</strong> <?php echo date('M j, Y g:i A', strtotime($case['date_approved'])); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Case Description -->
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 mb-6">
                    <h4 class="font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-align-left mr-2 text-blue-600"></i>Case Description
                    </h4>
                    <div class="bg-gray-50 p-4 rounded-xl">
                        <p class="text-gray-700 whitespace-pre-wrap"><?php echo htmlspecialchars($case['description']); ?></p>
                    </div>
                </div>

                <!-- Additional Notes -->
                <?php if (!empty($case['notes'])): ?>
                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6">
                        <h4 class="font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-sticky-note mr-2 text-yellow-600"></i>Additional Notes
                        </h4>
                        <div class="bg-yellow-50 p-4 rounded-xl border border-yellow-200">
                            <p class="text-gray-700 whitespace-pre-wrap"><?php echo htmlspecialchars($case['notes']); ?></p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('📋 Case Details Page Loaded');
    console.log('Case UUID:', '<?php echo $case['uuid']; ?>');
});
</script>

<?php include_once 'includes/footer.php'; ?>
