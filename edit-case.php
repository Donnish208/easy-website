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

$message = '';
$message_type = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $case_type = $_POST['case_type'] ?? '';
        $priority = $_POST['priority'] ?? '';
        $amount_requested = floatval($_POST['amount_requested'] ?? 0);
        $notes = trim($_POST['notes'] ?? '');

        // Validation
        if (empty($title) || empty($description) || empty($case_type) || empty($priority) || $amount_requested <= 0) {
            $message = 'Please fill in all required fields with valid values.';
            $message_type = 'error';
        } else {
            // Update the case
            $stmt = $db->prepare("
                UPDATE welfare_cases 
                SET title = ?, 
                    description = ?, 
                    case_type = ?, 
                    priority = ?, 
                    amount_requested = ?, 
                    notes = ?,
                    updated_at = NOW(),
                    updated_by = ?
                WHERE uuid = ?
            ");
            
            if ($stmt->execute([$title, $description, $case_type, $priority, $amount_requested, $notes, $_SESSION['user_id'], $case_uuid])) {
                $message = 'Case updated successfully!';
                $message_type = 'success';
            } else {
                $message = 'Failed to update case. Please try again.';
                $message_type = 'error';
            }
        }
    } catch (PDOException $e) {
        $message = 'Database error: ' . $e->getMessage();
        $message_type = 'error';
        logError('Case update error: ' . $e->getMessage());
    }
}

// Fetch case details
try {
    $stmt = $db->prepare("
        SELECT 
            wc.*,
            m.first_name, m.last_name, m.member_number, m.phone, m.email,
            CONCAT(m.first_name, ' ', m.last_name) as member_name
        FROM welfare_cases wc
        LEFT JOIN members m ON wc.member_uuid = m.uuid
        WHERE wc.uuid = ?
    ");
    $stmt->execute([$case_uuid]);
    $case = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$case) {
        header('Location: approvals.php?error=case_not_found');
        exit();
    }
} catch (PDOException $e) {
    logError('Case fetch error: ' . $e->getMessage());
    header('Location: approvals.php?error=database_error');
    exit();
}

$page_title = 'Edit Case - ' . $case['case_number'];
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
                    <h1 class="text-2xl font-bold text-gray-800">Edit Case</h1>
                    <p class="text-gray-600 mt-1">Modify welfare case information</p>
                </div>
                <div class="flex space-x-3">
                    <a href="approvals.php" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Approvals
                    </a>
                    <a href="case-details.php?uuid=<?php echo urlencode($case['uuid']); ?>" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                        <i class="fas fa-eye mr-2"></i>View Details
                    </a>
                </div>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="flex-1 overflow-y-auto p-6">
            <div class="max-w-4xl mx-auto">
                <!-- Success/Error Messages -->
                <?php if (!empty($message)): ?>
                    <div class="mb-6 p-4 rounded-xl border <?php echo $message_type === 'success' ? 'bg-green-50 border-green-200 text-green-800' : 'bg-red-50 border-red-200 text-red-800'; ?>">
                        <div class="flex items-center">
                            <i class="fas <?php echo $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?> mr-3"></i>
                            <p class="font-medium"><?php echo htmlspecialchars($message); ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Case Information -->
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6 mb-6">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-yellow-500 to-orange-600 rounded-xl flex items-center justify-center shadow-lg mr-4">
                            <i class="fas fa-edit text-white text-xl"></i>
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-gray-800">Case: <?php echo htmlspecialchars($case['case_number']); ?></h2>
                            <p class="text-gray-600">Member: <?php echo htmlspecialchars($case['member_name']); ?> (<?php echo htmlspecialchars($case['member_number']); ?>)</p>
                        </div>
                    </div>
                </div>

                <!-- Edit Form -->
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 p-6">
                    <form method="POST" class="space-y-6">
                        <!-- Case Title -->
                        <div>
                            <label for="title" class="block text-sm font-semibold text-gray-700 mb-3">
                                Case Title <span class="text-red-500">*</span>
                            </label>
                            <input type="text" 
                                   id="title" 
                                   name="title" 
                                   value="<?php echo htmlspecialchars($case['title']); ?>"
                                   required
                                   class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 transition-all duration-200">
                        </div>

                        <!-- Case Type and Priority -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="case_type" class="block text-sm font-semibold text-gray-700 mb-3">
                                    Case Type <span class="text-red-500">*</span>
                                </label>
                                <select id="case_type" 
                                        name="case_type" 
                                        required
                                        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 transition-all duration-200">
                                    <option value="">Select case type...</option>
                                    <option value="medical" <?php echo $case['case_type'] === 'medical' ? 'selected' : ''; ?>>Medical</option>
                                    <option value="financial" <?php echo $case['case_type'] === 'financial' ? 'selected' : ''; ?>>Financial</option>
                                    <option value="emergency" <?php echo $case['case_type'] === 'emergency' ? 'selected' : ''; ?>>Emergency</option>
                                    <option value="education" <?php echo $case['case_type'] === 'education' ? 'selected' : ''; ?>>Education</option>
                                    <option value="other" <?php echo $case['case_type'] === 'other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>

                            <div>
                                <label for="priority" class="block text-sm font-semibold text-gray-700 mb-3">
                                    Priority <span class="text-red-500">*</span>
                                </label>
                                <select id="priority" 
                                        name="priority" 
                                        required
                                        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 transition-all duration-200">
                                    <option value="">Select priority...</option>
                                    <option value="low" <?php echo $case['priority'] === 'low' ? 'selected' : ''; ?>>Low</option>
                                    <option value="medium" <?php echo $case['priority'] === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                    <option value="high" <?php echo $case['priority'] === 'high' ? 'selected' : ''; ?>>High</option>
                                    <option value="urgent" <?php echo $case['priority'] === 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                                </select>
                            </div>
                        </div>

                        <!-- Amount Requested -->
                        <div>
                            <label for="amount_requested" class="block text-sm font-semibold text-gray-700 mb-3">
                                Amount Requested (₵) <span class="text-red-500">*</span>
                            </label>
                            <input type="number" 
                                   id="amount_requested" 
                                   name="amount_requested" 
                                   value="<?php echo $case['amount_requested']; ?>"
                                   min="0" 
                                   step="0.01" 
                                   required
                                   class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 transition-all duration-200">
                        </div>

                        <!-- Case Description -->
                        <div>
                            <label for="description" class="block text-sm font-semibold text-gray-700 mb-3">
                                Case Description <span class="text-red-500">*</span>
                            </label>
                            <textarea id="description" 
                                      name="description" 
                                      rows="6" 
                                      required
                                      class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 transition-all duration-200 resize-none"
                                      placeholder="Provide detailed description of the case..."><?php echo htmlspecialchars($case['description']); ?></textarea>
                        </div>

                        <!-- Additional Notes -->
                        <div>
                            <label for="notes" class="block text-sm font-semibold text-gray-700 mb-3">Additional Notes</label>
                            <textarea id="notes" 
                                      name="notes" 
                                      rows="4"
                                      class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:border-yellow-500 transition-all duration-200 resize-none"
                                      placeholder="Any additional notes or comments..."><?php echo htmlspecialchars($case['notes']); ?></textarea>
                        </div>

                        <!-- Form Actions -->
                        <div class="flex justify-end space-x-4 pt-6 border-t border-gray-200">
                            <a href="approvals.php" 
                               class="px-6 py-3 border border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 transition-colors">
                                <i class="fas fa-times mr-2"></i>Cancel
                            </a>
                            <button type="submit" 
                                    class="px-6 py-3 bg-gradient-to-r from-yellow-500 to-orange-600 text-white rounded-xl hover:from-yellow-600 hover:to-orange-700 transition-all duration-200 shadow-lg">
                                <i class="fas fa-save mr-2"></i>Update Case
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('✏️ Edit Case Page Loaded');
    console.log('Case UUID:', '<?php echo $case['uuid']; ?>');
    
    // Form validation
    const form = document.querySelector('form');
    form.addEventListener('submit', function(e) {
        const title = document.getElementById('title').value.trim();
        const description = document.getElementById('description').value.trim();
        const caseType = document.getElementById('case_type').value;
        const priority = document.getElementById('priority').value;
        const amount = parseFloat(document.getElementById('amount_requested').value);
        
        if (!title || !description || !caseType || !priority || amount <= 0) {
            e.preventDefault();
            alert('Please fill in all required fields with valid values.');
            return false;
        }
    });
});
</script>

<?php include_once 'includes/footer.php'; ?>
