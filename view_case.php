<?php
/**
 * VIEW WELFARE CASE PAGE
 * Display detailed information about a specific welfare case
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

// Get case ID from URL
$case_id = $_GET['id'] ?? '';

if (empty($case_id)) {
    header('Location: cases.php?error=invalid_case_id');
    exit();
}

// Get case details
try {
    $sql = "
        SELECT 
            wc.*, 
            m.first_name, m.last_name, m.member_number, m.email, m.phone,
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
        WHERE wc.uuid = ?
    ";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([$case_id]);
    $case = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$case) {
        header('Location: cases.php?error=case_not_found');
        exit();
    }
} catch (Exception $e) {
    error_log('View case error: ' . $e->getMessage());
    header('Location: cases.php?error=database_error');
    exit();
}

$page_title = 'View Welfare Case - ' . $case['case_number'];
include_once 'includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Welfare Case - <?php echo htmlspecialchars($case['case_number']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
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
            <div class="container mx-auto max-w-4xl">
                
                <!-- Page Header -->
                <div class="mb-8">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
                        <div class="mb-6 lg:mb-0">
                            <div class="flex items-center mb-3">
                                <a href="cases.php" class="text-blue-600 hover:text-blue-800 mr-3">
                                    <i class="fas fa-arrow-left"></i>
                                </a>
                                <h1 class="text-3xl font-bold text-gray-800">
                                    Case Details: <?php echo htmlspecialchars($case['case_number']); ?>
                                </h1>
                            </div>
                            <p class="text-lg text-gray-600">Complete information about this welfare case</p>
                        </div>
                        <div class="flex space-x-3">
                            <a href="edit_case.php?id=<?php echo urlencode($case['uuid']); ?>" 
                               class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                                <i class="fas fa-edit mr-2"></i>Edit Case
                            </a>
                            <a href="cases.php" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors">
                                <i class="fas fa-list mr-2"></i>Back to Cases
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Case Information Cards -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                    <!-- Status Card -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <div class="flex items-center mb-4">
                            <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-info-circle text-blue-600 text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-lg font-semibold text-gray-800">Status</h3>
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
                                <span class="inline-flex items-center px-3 py-1 text-sm font-medium rounded-full <?php echo $status_color; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $case['status'])); ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Priority Card -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <div class="flex items-center mb-4">
                            <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-exclamation-triangle text-orange-600 text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-lg font-semibold text-gray-800">Priority</h3>
                                <?php
                                $priority_colors = [
                                    'urgent' => 'bg-red-100 text-red-800',
                                    'high' => 'bg-orange-100 text-orange-800',
                                    'medium' => 'bg-yellow-100 text-yellow-800',
                                    'low' => 'bg-green-100 text-green-800'
                                ];
                                $priority_color = $priority_colors[$case['priority']] ?? 'bg-gray-100 text-gray-800';
                                ?>
                                <span class="inline-flex items-center px-3 py-1 text-sm font-medium rounded-full <?php echo $priority_color; ?>">
                                    <?php echo ucfirst($case['priority']); ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Amount Card -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <div class="flex items-center mb-4">
                            <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-money-bill-wave text-green-600 text-xl"></i>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-lg font-semibold text-gray-800">Amount</h3>
                                <p class="text-2xl font-bold text-green-600">
                                    GHS <?php echo number_format($case['amount_requested'], 2); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Case Details -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <!-- Case Information -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <h3 class="text-xl font-semibold text-gray-800 mb-6 flex items-center">
                            <i class="fas fa-clipboard-list mr-3 text-blue-600"></i>
                            Case Information
                        </h3>
                        
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600 mb-1">Case Number</label>
                                <p class="text-gray-800 font-semibold"><?php echo htmlspecialchars($case['case_number']); ?></p>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-600 mb-1">Title</label>
                                <p class="text-gray-800"><?php echo htmlspecialchars($case['title']); ?></p>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-600 mb-1">Case Type</label>
                                <span class="inline-flex items-center px-3 py-1 text-sm font-medium rounded-full bg-blue-100 text-blue-800">
                                    <?php echo ucfirst($case['case_type']); ?>
                                </span>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-600 mb-1">Description</label>
                                <p class="text-gray-800 bg-gray-50 p-4 rounded-lg"><?php echo nl2br(htmlspecialchars($case['description'])); ?></p>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-600 mb-1">Date Submitted</label>
                                <p class="text-gray-800"><?php echo date('F j, Y', strtotime($case['date_submitted'])); ?></p>
                            </div>
                            
                            <?php if (!empty($case['notes'])): ?>
                            <div>
                                <label class="block text-sm font-medium text-gray-600 mb-1">Notes</label>
                                <p class="text-gray-800 bg-gray-50 p-4 rounded-lg"><?php echo nl2br(htmlspecialchars($case['notes'])); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Member Information -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                        <h3 class="text-xl font-semibold text-gray-800 mb-6 flex items-center">
                            <i class="fas fa-user mr-3 text-green-600"></i>
                            Member Information
                        </h3>
                        
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-600 mb-1">Member Name</label>
                                <p class="text-gray-800 font-semibold"><?php echo htmlspecialchars($case['member_name']); ?></p>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-600 mb-1">Member Number</label>
                                <p class="text-gray-800"><?php echo htmlspecialchars($case['member_number']); ?></p>
                            </div>
                            
                            <?php if (!empty($case['email'])): ?>
                            <div>
                                <label class="block text-sm font-medium text-gray-600 mb-1">Email</label>
                                <p class="text-gray-800"><?php echo htmlspecialchars($case['email']); ?></p>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($case['phone'])): ?>
                            <div>
                                <label class="block text-sm font-medium text-gray-600 mb-1">Phone</label>
                                <p class="text-gray-800"><?php echo htmlspecialchars($case['phone']); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- Case Timeline -->
                        <div class="mt-8">
                            <h4 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                <i class="fas fa-clock mr-2 text-purple-600"></i>
                                Case Timeline
                            </h4>
                            
                            <div class="space-y-3">
                                <div class="flex items-center text-sm">
                                    <div class="w-3 h-3 bg-blue-500 rounded-full mr-3"></div>
                                    <div>
                                        <span class="font-medium">Created:</span> 
                                        <?php echo date('M j, Y g:i A', strtotime($case['created_at'])); ?>
                                        <?php if (!empty($case['created_by_name'])): ?>
                                            by <?php echo htmlspecialchars($case['created_by_name']); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <?php if (!empty($case['date_reviewed'])): ?>
                                <div class="flex items-center text-sm">
                                    <div class="w-3 h-3 bg-yellow-500 rounded-full mr-3"></div>
                                    <div>
                                        <span class="font-medium">Reviewed:</span> 
                                        <?php echo date('M j, Y', strtotime($case['date_reviewed'])); ?>
                                        <?php if (!empty($case['reviewed_by_name'])): ?>
                                            by <?php echo htmlspecialchars($case['reviewed_by_name']); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($case['date_approved'])): ?>
                                <div class="flex items-center text-sm">
                                    <div class="w-3 h-3 bg-green-500 rounded-full mr-3"></div>
                                    <div>
                                        <span class="font-medium">Approved:</span> 
                                        <?php echo date('M j, Y', strtotime($case['date_approved'])); ?>
                                        <?php if (!empty($case['approved_by_name'])): ?>
                                            by <?php echo htmlspecialchars($case['approved_by_name']); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($case['date_disbursed'])): ?>
                                <div class="flex items-center text-sm">
                                    <div class="w-3 h-3 bg-purple-500 rounded-full mr-3"></div>
                                    <div>
                                        <span class="font-medium">Disbursed:</span> 
                                        <?php echo date('M j, Y', strtotime($case['date_disbursed'])); ?>
                                        <?php if (!empty($case['disbursed_by_name'])): ?>
                                            by <?php echo htmlspecialchars($case['disbursed_by_name']); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

</body>
</html>
