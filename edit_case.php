<?php
/**
 * EDIT WELFARE CASE PAGE
 * Edit welfare case information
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

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $case_type = $_POST['case_type'] ?? '';
    $amount_requested = floatval($_POST['amount_requested'] ?? 0);
    $status = $_POST['status'] ?? '';
    $priority = $_POST['priority'] ?? '';
    $notes = trim($_POST['notes'] ?? '');
    
    // Validation
    if (empty($title) || empty($description) || empty($case_type)) {
        $error_message = 'Title, description, and case type are required.';
    } elseif ($amount_requested < 0) {
        $error_message = 'Amount requested must be a positive number.';
    } else {
        try {
            $sql = "
                UPDATE welfare_cases SET 
                    title = ?, description = ?, case_type = ?, 
                    amount_requested = ?, status = ?, priority = ?, 
                    notes = ?, updated_at = CURRENT_TIMESTAMP
                WHERE uuid = ?
            ";
            
            $stmt = $db->prepare($sql);
            if ($stmt->execute([$title, $description, $case_type, $amount_requested, $status, $priority, $notes, $case_id])) {
                $success_message = 'Welfare case updated successfully!';
            } else {
                $error_message = 'Failed to update welfare case. Please try again.';
            }
        } catch (Exception $e) {
            error_log('Update case error: ' . $e->getMessage());
            $error_message = 'Database error occurred. Please try again.';
        }
    }
}

// Get case details
try {
    $sql = "
        SELECT wc.*, m.first_name, m.last_name, m.member_number,
               CONCAT(m.first_name, ' ', COALESCE(m.last_name, '')) as member_name
        FROM welfare_cases wc
        LEFT JOIN members m ON wc.member_id = m.id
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
    error_log('Get case error: ' . $e->getMessage());
    header('Location: cases.php?error=database_error');
    exit();
}

$page_title = 'Edit Welfare Case - ' . $case['case_number'];
include_once 'includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Welfare Case - <?php echo htmlspecialchars($case['case_number']); ?></title>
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
                                    Edit Case: <?php echo htmlspecialchars($case['case_number']); ?>
                                </h1>
                            </div>
                            <p class="text-lg text-gray-600">Update welfare case information</p>
                        </div>
                        <div class="flex space-x-3">
                            <a href="view_case.php?id=<?php echo urlencode($case['uuid']); ?>" 
                               class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                                <i class="fas fa-eye mr-2"></i>View Case
                            </a>
                            <a href="cases.php" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors">
                                <i class="fas fa-list mr-2"></i>Back to Cases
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

                <!-- Edit Form -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8">
                    <form method="POST" class="space-y-6">
                        
                        <!-- Member Information (Read-only) -->
                        <div class="bg-gray-50 p-6 rounded-lg">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                                <i class="fas fa-user mr-2 text-blue-600"></i>
                                Member Information
                            </h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-600 mb-1">Member Name</label>
                                    <p class="text-gray-800 font-semibold"><?php echo htmlspecialchars($case['member_name']); ?></p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-600 mb-1">Member Number</label>
                                    <p class="text-gray-800"><?php echo htmlspecialchars($case['member_number']); ?></p>
                                </div>
                            </div>
                        </div>

                        <!-- Case Details -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Title -->
                            <div class="md:col-span-2">
                                <label for="title" class="block text-sm font-semibold text-gray-700 mb-3">
                                    <i class="fas fa-heading text-blue-600 mr-2"></i>Case Title <span class="text-red-500">*</span>
                                </label>
                                <input type="text" id="title" name="title" required
                                       value="<?php echo htmlspecialchars($case['title']); ?>"
                                       class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white"
                                       placeholder="Enter case title">
                            </div>

                            <!-- Case Type -->
                            <div>
                                <label for="case_type" class="block text-sm font-semibold text-gray-700 mb-3">
                                    <i class="fas fa-tag text-blue-600 mr-2"></i>Case Type <span class="text-red-500">*</span>
                                </label>
                                <select id="case_type" name="case_type" required
                                        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white appearance-none">
                                    <option value="">Select case type...</option>
                                    <option value="medical" <?php echo $case['case_type'] === 'medical' ? 'selected' : ''; ?>>Medical</option>
                                    <option value="financial" <?php echo $case['case_type'] === 'financial' ? 'selected' : ''; ?>>Financial</option>
                                    <option value="educational" <?php echo $case['case_type'] === 'educational' ? 'selected' : ''; ?>>Educational</option>
                                    <option value="emergency" <?php echo $case['case_type'] === 'emergency' ? 'selected' : ''; ?>>Emergency</option>
                                    <option value="funeral" <?php echo $case['case_type'] === 'funeral' ? 'selected' : ''; ?>>Funeral</option>
                                    <option value="maternity" <?php echo $case['case_type'] === 'maternity' ? 'selected' : ''; ?>>Maternity</option>
                                    <option value="housing" <?php echo $case['case_type'] === 'housing' ? 'selected' : ''; ?>>Housing</option>
                                    <option value="other" <?php echo $case['case_type'] === 'other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>

                            <!-- Amount Requested -->
                            <div>
                                <label for="amount_requested" class="block text-sm font-semibold text-gray-700 mb-3">
                                    <i class="fas fa-money-bill-wave text-blue-600 mr-2"></i>Amount Requested (GHS)
                                </label>
                                <input type="number" id="amount_requested" name="amount_requested" step="0.01" min="0"
                                       value="<?php echo htmlspecialchars($case['amount_requested']); ?>"
                                       class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white"
                                       placeholder="0.00">
                            </div>

                            <!-- Status -->
                            <div>
                                <label for="status" class="block text-sm font-semibold text-gray-700 mb-3">
                                    <i class="fas fa-flag text-blue-600 mr-2"></i>Status
                                </label>
                                <select id="status" name="status"
                                        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white appearance-none">
                                    <option value="pending" <?php echo $case['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="under_review" <?php echo $case['status'] === 'under_review' ? 'selected' : ''; ?>>Under Review</option>
                                    <option value="approved" <?php echo $case['status'] === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                    <option value="rejected" <?php echo $case['status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                    <option value="disbursed" <?php echo $case['status'] === 'disbursed' ? 'selected' : ''; ?>>Disbursed</option>
                                    <option value="closed" <?php echo $case['status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
                                </select>
                            </div>

                            <!-- Priority -->
                            <div>
                                <label for="priority" class="block text-sm font-semibold text-gray-700 mb-3">
                                    <i class="fas fa-exclamation-triangle text-blue-600 mr-2"></i>Priority
                                </label>
                                <select id="priority" name="priority"
                                        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white appearance-none">
                                    <option value="low" <?php echo $case['priority'] === 'low' ? 'selected' : ''; ?>>Low</option>
                                    <option value="medium" <?php echo $case['priority'] === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                    <option value="high" <?php echo $case['priority'] === 'high' ? 'selected' : ''; ?>>High</option>
                                    <option value="urgent" <?php echo $case['priority'] === 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                                </select>
                            </div>
                        </div>

                        <!-- Description -->
                        <div>
                            <label for="description" class="block text-sm font-semibold text-gray-700 mb-3">
                                <i class="fas fa-align-left text-blue-600 mr-2"></i>Description <span class="text-red-500">*</span>
                            </label>
                            <textarea id="description" name="description" rows="4" required
                                      class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white resize-none"
                                      placeholder="Describe the welfare case in detail..."><?php echo htmlspecialchars($case['description']); ?></textarea>
                        </div>

                        <!-- Notes -->
                        <div>
                            <label for="notes" class="block text-sm font-semibold text-gray-700 mb-3">
                                <i class="fas fa-sticky-note text-blue-600 mr-2"></i>Additional Notes
                            </label>
                            <textarea id="notes" name="notes" rows="3"
                                      class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white resize-none"
                                      placeholder="Any additional notes or comments..."><?php echo htmlspecialchars($case['notes']); ?></textarea>
                        </div>

                        <!-- Form Actions -->
                        <div class="flex items-center justify-end space-x-4 pt-6 border-t border-gray-200">
                            <a href="cases.php" 
                               class="px-6 py-3 border border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 transition-all duration-200">
                                Cancel
                            </a>
                            <button type="submit" 
                                    class="px-6 py-3 bg-gradient-to-r from-blue-500 to-indigo-600 text-white rounded-xl hover:from-blue-600 hover:to-indigo-700 transition-all duration-200 shadow-lg hover:shadow-xl">
                                <i class="fas fa-save mr-2"></i>
                                Update Case
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
</div>

</body>
</html>
