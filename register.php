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

$page_title = 'Register Welfare Case';
$breadcrumb = [
    ['title' => 'Welfare Management', 'url' => 'welfare_dashboard.php'],
    ['title' => 'Register New Case']
];

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $member_uuid = $_POST['member_uuid'] ?? '';
    $case_type = sanitizeInput($_POST['case_type'] ?? '');
    $case_title = sanitizeInput($_POST['case_title'] ?? '');
    $case_description = sanitizeInput($_POST['case_description'] ?? '');
    $urgency_level = $_POST['urgency_level'] ?? '';
    $amount_requested = floatval($_POST['amount_requested'] ?? 0);
    $case_notes = sanitizeInput($_POST['case_notes'] ?? '');
    
    if (!empty($member_uuid) && !empty($case_type) && !empty($case_title)) {
        try {
            // Generate case number
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM welfare_cases");
            $stmt->execute();
            $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            $case_number = 'WC' . date('Ymd') . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
            
            // Get member ID from UUID
            $stmt = $db->prepare("SELECT id FROM members WHERE uuid = ?");
            $stmt->execute([$member_uuid]);
            $member_data = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$member_data) {
                throw new Exception("Member not found");
            }
            
            // Map urgency levels to database enum values
            $priority_map = [
                'low' => 'low',
                'medium' => 'medium', 
                'high' => 'high',
                'critical' => 'urgent'
            ];
            $priority = $priority_map[$urgency_level] ?? 'medium';
            
            // Map case types to database enum values
            $type_map = [
                'Medical Emergency' => 'medical',
                'Financial Hardship' => 'financial',
                'Education Support' => 'educational',
                'Housing Assistance' => 'emergency',
                'Bereavement Support' => 'emergency',
                'Other' => 'other'
            ];
            $db_case_type = $type_map[$case_type] ?? 'other';
            
            // Insert welfare case
            $stmt = $db->prepare("
                INSERT INTO welfare_cases (
                    uuid, case_number, member_id, case_type, title, 
                    description, priority, amount_requested, 
                    status, notes, created_by, date_submitted
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, CURDATE())
            ");
            
            $stmt->execute([
                generateUUID(),
                $case_number,
                $member_data['id'],
                $db_case_type,
                $case_title,
                $case_description,
                $priority,
                $amount_requested,
                $case_notes,
                $_SESSION['user_id']
            ]);
            
            $success_message = "Welfare case registered successfully! Case Number: $case_number";
            
            // Clear form data
            $_POST = [];
            
        } catch (Exception $e) {
            logError('Welfare case registration error: ' . $e->getMessage());
            $error_message = 'An error occurred while registering the welfare case. Please try again.';
        }
    } else {
        $error_message = 'Please fill in all required fields (Member, Case Type, Title).';
    }
}

// Get members for dropdown
try {
    $stmt = $db->prepare("
        SELECT uuid, member_number, first_name, last_name,
               CONCAT(first_name, ' ', last_name, ' (', member_number, ')') as display_name
        FROM members 
        WHERE membership_status = 'active'
        ORDER BY first_name, last_name
    ");
    $stmt->execute();
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $members = [];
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
            <div class="container mx-auto max-w-4xl">

                
                <!-- Page Header -->
                <div class="mb-8">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
                        <div class="mb-4 lg:mb-0">
                            <h1 class="text-4xl font-bold bg-gradient-to-r from-blue-600 via-blue-700 to-indigo-600 bg-clip-text text-transparent mb-3">
                                Register Welfare Case
                            </h1>
                            <p class="text-lg text-gray-600 mb-2">Create a new welfare assistance case for a member</p>
                            <div class="flex items-center text-sm text-gray-500">
                                <i class="fas fa-info-circle mr-2 text-blue-600"></i>
                                <span>All cases will be reviewed and processed according to urgency level</span>
                            </div>
                        </div>
                        <div class="flex items-center space-x-3">
                            <div class="text-right hidden lg:block">
                                <p class="text-sm text-gray-500">Registration Date</p>
                                <p class="text-lg font-semibold text-gray-800"><?php echo date('M j, Y'); ?></p>
                            </div>
                            <div class="w-16 h-16 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-2xl flex items-center justify-center shadow-lg">
                                <i class="fas fa-plus text-white text-2xl"></i>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Success/Error Messages -->
                <?php if ($error_message): ?>
                    <div class="bg-red-50 border-l-4 border-red-400 p-6 mb-8 rounded-r-xl shadow-lg">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center">
                                    <i class="fas fa-exclamation-triangle text-red-600"></i>
                                </div>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-lg font-semibold text-red-800 mb-1">Registration Error</h3>
                                <p class="text-red-700"><?php echo htmlspecialchars($error_message); ?></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php if ($success_message): ?>
                    <div class="bg-green-50 border-l-4 border-green-400 p-6 mb-8 rounded-r-xl shadow-lg">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center">
                                    <i class="fas fa-check-circle text-green-600"></i>
                                </div>
                            </div>
                            <div class="ml-4 flex-1">
                                <h3 class="text-lg font-semibold text-green-800 mb-1">Case Registered Successfully!</h3>
                                <p class="text-green-700 mb-3"><?php echo htmlspecialchars($success_message); ?></p>
                                <div class="flex flex-wrap gap-3">
                                    <a href="cases.php" class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors duration-200 shadow-md">
                                        <i class="fas fa-list mr-2"></i>
                                        View All Cases
                                    </a>
                                    <a href="register.php" class="inline-flex items-center px-4 py-2 bg-white text-green-600 border border-green-600 rounded-lg hover:bg-green-50 transition-colors duration-200 shadow-md">
                                        <i class="fas fa-plus mr-2"></i>
                                        Register Another Case
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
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
                
                <!-- Registration Form -->
                <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
                    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 px-6 py-4 border-b border-gray-200">
                        <div class="flex items-center justify-between">
                            <h2 class="text-xl font-bold text-gray-800">Welfare Case Registration Form</h2>
                            <div class="flex items-center space-x-2">
                                <div class="w-3 h-3 bg-green-500 rounded-full"></div>
                                <span class="text-sm font-medium text-gray-600">Ready for registration</span>
                            </div>
                        </div>
                    </div>

                    <div class="p-8">
                        <?php if (empty($members)): ?>
                            <div class="text-center py-16">
                                <div class="w-24 h-24 bg-gradient-to-br from-orange-100 to-orange-200 rounded-full flex items-center justify-center mx-auto mb-6">
                                    <i class="fas fa-users text-orange-600 text-3xl"></i>
                                </div>
                                <h3 class="text-2xl font-bold text-gray-800 mb-3">No Active Members Found</h3>
                                <p class="text-gray-600 mb-6 max-w-md mx-auto">
                                    You need to have active members in the system before registering welfare cases.
                                </p>
                                <div class="flex flex-col sm:flex-row gap-3 justify-center">
                                    <a href="members/register.php" class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-green-500 to-emerald-600 text-white rounded-xl hover:from-green-600 hover:to-emerald-700 transition-all duration-200 shadow-lg hover:shadow-xl">
                                        <i class="fas fa-user-plus mr-2"></i>
                                        Add Members First
                                    </a>
                                    <a href="members/index.php" class="inline-flex items-center px-6 py-3 border border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 transition-all duration-200 shadow-md">
                                        <i class="fas fa-users mr-2"></i>
                                        View Members
                                    </a>
                                </div>
                            </div>
                        <?php else: ?>
                            <form method="POST" id="welfareRegistrationForm" class="space-y-8">
                                <!-- Member Selection -->
                                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                                    <div class="lg:col-span-2">
                                        <label for="member_uuid" class="block text-sm font-bold text-gray-700 mb-3">
                                            Select Member <span class="text-red-500">*</span>
                                            <span class="text-xs text-gray-500 font-normal">(<?php echo count($members); ?> active members available)</span>
                                        </label>
                                        <div class="relative">
                                            <select id="member_uuid" name="member_uuid" required
                                                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white appearance-none">
                                                <option value="">Choose a member...</option>
                                                <?php foreach ($members as $member): ?>
                                                    <option value="<?php echo htmlspecialchars($member['uuid']); ?>"
                                                            <?php echo (isset($_POST['member_uuid']) && $_POST['member_uuid'] === $member['uuid']) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($member['display_name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                                <i class="fas fa-chevron-down text-gray-400"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Case Details -->
                                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                                    <div>
                                        <label for="case_type" class="block text-sm font-bold text-gray-700 mb-3">
                                            Case Type <span class="text-red-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <select id="case_type" name="case_type" required
                                                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white appearance-none">
                                                <option value="">Select case type...</option>
                                                <option value="Medical Emergency" <?php echo (isset($_POST['case_type']) && $_POST['case_type'] === 'Medical Emergency') ? 'selected' : ''; ?>>Medical Emergency</option>
                                                <option value="Financial Hardship" <?php echo (isset($_POST['case_type']) && $_POST['case_type'] === 'Financial Hardship') ? 'selected' : ''; ?>>Financial Hardship</option>
                                                <option value="Education Support" <?php echo (isset($_POST['case_type']) && $_POST['case_type'] === 'Education Support') ? 'selected' : ''; ?>>Education Support</option>
                                                <option value="Housing Assistance" <?php echo (isset($_POST['case_type']) && $_POST['case_type'] === 'Housing Assistance') ? 'selected' : ''; ?>>Housing Assistance</option>
                                                <option value="Bereavement Support" <?php echo (isset($_POST['case_type']) && $_POST['case_type'] === 'Bereavement Support') ? 'selected' : ''; ?>>Bereavement Support</option>
                                                <option value="Other" <?php echo (isset($_POST['case_type']) && $_POST['case_type'] === 'Other') ? 'selected' : ''; ?>>Other</option>
                                            </select>
                                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                                <i class="fas fa-chevron-down text-gray-400"></i>
                                            </div>
                                        </div>
                                    </div>

                                    <div>
                                        <label for="urgency_level" class="block text-sm font-bold text-gray-700 mb-3">
                                            Urgency Level <span class="text-red-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <select id="urgency_level" name="urgency_level" required
                                                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white appearance-none">
                                                <option value="">Select urgency level...</option>
                                                <option value="low" <?php echo (isset($_POST['urgency_level']) && $_POST['urgency_level'] === 'low') ? 'selected' : ''; ?>>Low - Can wait 2-4 weeks</option>
                                                <option value="medium" <?php echo (isset($_POST['urgency_level']) && $_POST['urgency_level'] === 'medium') ? 'selected' : ''; ?>>Medium - Needs attention within 1-2 weeks</option>
                                                <option value="high" <?php echo (isset($_POST['urgency_level']) && $_POST['urgency_level'] === 'high') ? 'selected' : ''; ?>>High - Needs attention within days</option>
                                                <option value="critical" <?php echo (isset($_POST['urgency_level']) && $_POST['urgency_level'] === 'critical') ? 'selected' : ''; ?>>Critical - Immediate attention required</option>
                                            </select>
                                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                                <i class="fas fa-chevron-down text-gray-400"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Case Title -->
                                <div>
                                    <label for="case_title" class="block text-sm font-bold text-gray-700 mb-3">
                                        Case Title <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text"
                                           id="case_title"
                                           name="case_title"
                                           value="<?php echo htmlspecialchars($_POST['case_title'] ?? ''); ?>"
                                           required
                                           placeholder="Brief title describing the welfare case..."
                                           class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white">
                                </div>

                                <!-- Case Description -->
                                <div>
                                    <label for="case_description" class="block text-sm font-bold text-gray-700 mb-3">
                                        Case Description <span class="text-red-500">*</span>
                                    </label>
                                    <textarea id="case_description"
                                              name="case_description"
                                              required
                                              rows="6"
                                              placeholder="Provide detailed description of the welfare case, including circumstances, needs, and any relevant background information..."
                                              class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white resize-vertical"><?php echo htmlspecialchars($_POST['case_description'] ?? ''); ?></textarea>
                                </div>

                                <!-- Amount and Notes -->
                                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                                    <div>
                                        <label for="amount_requested" class="block text-sm font-bold text-gray-700 mb-3">
                                            Amount Requested (₵)
                                        </label>
                                        <div class="relative">
                                            <input type="number"
                                                   id="amount_requested"
                                                   name="amount_requested"
                                                   value="<?php echo htmlspecialchars($_POST['amount_requested'] ?? ''); ?>"
                                                   min="0"
                                                   step="0.01"
                                                   placeholder="0.00"
                                                   class="w-full px-4 py-3 pl-8 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white">
                                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                <span class="text-gray-500">₵</span>
                                            </div>
                                        </div>
                                        <p class="text-xs text-gray-500 mt-1">Leave blank if no specific amount is requested</p>
                                    </div>

                                    <div>
                                        <label for="case_notes" class="block text-sm font-bold text-gray-700 mb-3">
                                            Additional Notes
                                        </label>
                                        <textarea id="case_notes"
                                                  name="case_notes"
                                                  rows="4"
                                                  placeholder="Any additional notes or special considerations..."
                                                  class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 bg-gray-50 focus:bg-white resize-vertical"><?php echo htmlspecialchars($_POST['case_notes'] ?? ''); ?></textarea>
                                    </div>
                                </div>

                                <!-- Form Actions -->
                                <div class="flex flex-col sm:flex-row gap-4 pt-6 border-t border-gray-200">
                                    <button type="submit"
                                            class="flex-1 inline-flex items-center justify-center px-8 py-4 bg-gradient-to-r from-blue-500 to-indigo-600 text-white rounded-xl hover:from-blue-600 hover:to-indigo-700 transition-all duration-200 shadow-lg hover:shadow-xl transform hover:-translate-y-0.5 font-semibold">
                                        <i class="fas fa-save mr-3"></i>
                                        Register Welfare Case
                                    </button>
                                    <a href="cases.php"
                                       class="flex-1 inline-flex items-center justify-center px-8 py-4 border border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 transition-all duration-200 shadow-md hover:shadow-lg font-semibold">
                                        <i class="fas fa-list mr-3"></i>
                                        View All Cases
                                    </a>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
// Enhanced form functionality for welfare case registration
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('welfareRegistrationForm');
    const memberSelect = document.getElementById('member_uuid');
    const caseTypeSelect = document.getElementById('case_type');
    const urgencySelect = document.getElementById('urgency_level');
    const caseTitleInput = document.getElementById('case_title');
    const amountInput = document.getElementById('amount_requested');

    // Auto-generate case title based on selections
    function updateCaseTitle() {
        if (memberSelect && caseTypeSelect && caseTitleInput) {
            const memberText = memberSelect.options[memberSelect.selectedIndex]?.text || '';
            const caseType = caseTypeSelect.value;

            if (memberText && caseType && !caseTitleInput.value) {
                const memberName = memberText.split('(')[0].trim();
                caseTitleInput.value = `${caseType} - ${memberName}`;
            }
        }
    }

    // Add event listeners for auto-generation
    if (memberSelect) {
        memberSelect.addEventListener('change', updateCaseTitle);
    }

    if (caseTypeSelect) {
        caseTypeSelect.addEventListener('change', updateCaseTitle);
    }

    // Format amount input
    if (amountInput) {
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

    // Add urgency level color coding
    if (urgencySelect) {
        urgencySelect.addEventListener('change', function() {
            const urgencyColors = {
                'low': 'border-green-300 bg-green-50 focus:ring-green-500 focus:border-green-500',
                'medium': 'border-yellow-300 bg-yellow-50 focus:ring-yellow-500 focus:border-yellow-500',
                'high': 'border-orange-300 bg-orange-50 focus:ring-orange-500 focus:border-orange-500',
                'critical': 'border-red-300 bg-red-50 focus:ring-red-500 focus:border-red-500'
            };

            // Reset classes
            this.className = this.className.replace(/border-\w+-300|bg-\w+-50|focus:ring-\w+-500|focus:border-\w+-500/g, '');
            this.className = this.className.replace('border-gray-300 bg-gray-50 focus:ring-blue-500 focus:border-blue-500', '');

            if (urgencyColors[this.value]) {
                this.className += ' ' + urgencyColors[this.value];
            } else {
                this.className += ' border-gray-300 bg-gray-50 focus:ring-blue-500 focus:border-blue-500';
            }
        });
    }

    // Form validation and submission
    if (form) {
        form.addEventListener('submit', function(e) {
            const submitButton = this.querySelector('button[type="submit"]');
            const memberUuid = memberSelect?.value;
            const caseType = caseTypeSelect?.value;
            const caseTitle = caseTitleInput?.value;
            const urgencyLevel = urgencySelect?.value;

            // Basic validation
            if (!memberUuid || !caseType || !caseTitle || !urgencyLevel) {
                e.preventDefault();
                showNotification('Please fill in all required fields', 'error');
                return;
            }

            // Show loading state
            if (submitButton) {
                const originalContent = submitButton.innerHTML;
                submitButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-3"></i>Registering Case...';
                submitButton.disabled = true;

                // Re-enable button after timeout (in case of errors)
                setTimeout(() => {
                    submitButton.innerHTML = originalContent;
                    submitButton.disabled = false;
                }, 10000);
            }
        });
    }

    // Character counter for description
    const descriptionTextarea = document.getElementById('case_description');
    if (descriptionTextarea) {
        const maxLength = 1000;
        const counter = document.createElement('div');
        counter.className = 'text-xs text-gray-500 mt-1 text-right';
        descriptionTextarea.parentNode.appendChild(counter);

        function updateCounter() {
            const remaining = maxLength - descriptionTextarea.value.length;
            counter.textContent = `${descriptionTextarea.value.length}/${maxLength} characters`;

            if (remaining < 100) {
                counter.className = 'text-xs text-orange-500 mt-1 text-right';
            } else if (remaining < 50) {
                counter.className = 'text-xs text-red-500 mt-1 text-right';
            } else {
                counter.className = 'text-xs text-gray-500 mt-1 text-right';
            }
        }

        descriptionTextarea.addEventListener('input', updateCounter);
        updateCounter();
    }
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
</script>

<?php include_once 'includes/footer.php'; ?>
