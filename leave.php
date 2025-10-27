<?php
$page_title = "Leave Management";
require_once 'includes/header.php';

$action = $_GET['action'] ?? 'list';
$message = '';
$error = '';

// Check for session messages
if (isset($_SESSION['success_message'])) {
    $message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

if (isset($_SESSION['error_message'])) {
    $error = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

// Debug information (remove in production)
if (isset($_POST) && !empty($_POST) && $action === 'apply') {
    error_log('Leave application POST data: ' . print_r($_POST, true));
    error_log('Current action: ' . $action);
}

// Handle form submissions
if ($_POST) {
    if ($action === 'apply') {
        // Validate required fields
        if (empty($_POST['leave_type_id']) || empty($_POST['start_date']) || empty($_POST['end_date']) || empty($_POST['reason'])) {
            $error = 'All fields are required';
        } else {
            $leave_type_id = intval($_POST['leave_type_id']);
            $start_date = $_POST['start_date'];
            $end_date = $_POST['end_date'];
            $reason = sanitize($_POST['reason']);
            
            // Validate dates
            if (strtotime($end_date) < strtotime($start_date)) {
                $error = 'End date must be after start date';
            } else {
                // Calculate days
                $start = new DateTime($start_date);
                $end = new DateTime($end_date);
                $days_requested = $end->diff($start)->days + 1;
                
                try {
                    // Get staff ID
                    if ($_SESSION['role'] === 'employee') {
                        // For demo purposes, we'll use the first active staff member
                        // In a real application, you'd link users table to staff table
                        $stmt = $pdo->prepare("SELECT id FROM staff WHERE status='active' ORDER BY id LIMIT 1");
                        $stmt->execute();
                        $staff = $stmt->fetch();
                        
                        if (!$staff) {
                            $error = 'No staff record found. Please contact HR.';
                        } else {
                            $staff_id = $staff['id'];
                        }
                    } else {
                        if (empty($_POST['staff_id'])) {
                            $error = 'Please select an employee';
                        } else {
                            $staff_id = intval($_POST['staff_id']);
                        }
                    }
                    
                    // Proceed if no errors
                    if (empty($error)) {
                        // Check if leave type exists
                        $stmt = $pdo->prepare("SELECT id, type_name, days_allowed FROM leave_types WHERE id = ?");
                        $stmt->execute([$leave_type_id]);
                        $leave_type = $stmt->fetch();
                        
                        if (!$leave_type) {
                            $error = 'Invalid leave type selected';
                        } else {
                            // Check available leave balance
                            $current_year = date('Y');
                            $stmt = $pdo->prepare("
                                SELECT lb.total_days, lb.used_days, lb.remaining_days 
                                FROM leave_balances lb 
                                WHERE lb.staff_id = ? AND lb.leave_type_id = ? AND lb.year = ?
                            ");
                            $stmt->execute([$staff_id, $leave_type_id, $current_year]);
                            $balance = $stmt->fetch();
                            
                            // Initialize balance if not exists
                            if (!$balance) {
                                $stmt = $pdo->prepare("
                                    INSERT INTO leave_balances (staff_id, leave_type_id, year, total_days, used_days, remaining_days) 
                                    VALUES (?, ?, ?, ?, 0, ?)
                                ");
                                $stmt->execute([$staff_id, $leave_type_id, $current_year, $leave_type['days_allowed'], $leave_type['days_allowed']]);
                                
                                // Fetch the newly created balance
                                $stmt = $pdo->prepare("
                                    SELECT total_days, used_days, remaining_days 
                                    FROM leave_balances 
                                    WHERE staff_id = ? AND leave_type_id = ? AND year = ?
                                ");
                                $stmt->execute([$staff_id, $leave_type_id, $current_year]);
                                $balance = $stmt->fetch();
                            }
                            
                            // Check if enough days available
                            if ($balance && $balance['remaining_days'] < $days_requested) {
                                $error = "Insufficient leave balance. Available: {$balance['remaining_days']} days, Requested: {$days_requested} days";
                            } else {
                                // Insert leave application
                                $stmt = $pdo->prepare("
                                    INSERT INTO leave_applications (staff_id, leave_type_id, start_date, end_date, days_requested, reason) 
                                    VALUES (?, ?, ?, ?, ?, ?)
                                ");
                                $stmt->execute([$staff_id, $leave_type_id, $start_date, $end_date, $days_requested, $reason]);
                                
                                $message = 'Leave application submitted successfully';
                                $action = 'list';
                            }
                        }
                    }
                } catch (PDOException $e) {
                    $error = 'Database error: ' . $e->getMessage();
                }
            }
        }
    }
    
    if (isset($_POST['action']) && ($_POST['action'] === 'approve' || $_POST['action'] === 'reject')) {
        if (canAccess(['admin', 'hr'])) {
            $leave_id = intval($_POST['leave_id']);
            $status = $_POST['action'] === 'approve' ? 'approved' : 'rejected';
            
            // Debug logging
            error_log("Processing leave approval - ID: $leave_id, Status: $status, User: " . $_SESSION['user_id']);
            
            try {
                // Get leave application details first
                $stmt = $pdo->prepare("
                    SELECT staff_id, leave_type_id, days_requested, status 
                    FROM leave_applications 
                    WHERE id = ?
                ");
                $stmt->execute([$leave_id]);
                $leave_app = $stmt->fetch();
                
                if ($leave_app) {
                    // Update leave application status
                    $stmt = $pdo->prepare("
                        UPDATE leave_applications 
                        SET status = ?, approved_by = ?, approved_date = NOW() 
                        WHERE id = ?
                    ");
                    $stmt->execute([$status, $_SESSION['user_id'], $leave_id]);
                    
                    // Check if update was successful
                    $rows_affected = $stmt->rowCount();
                    error_log("Leave status update - Rows affected: $rows_affected");
                    
                    if ($rows_affected > 0) {
                        // Update leave balance only if approving
                        if ($status === 'approved' && $leave_app['status'] === 'pending') {
                            $current_year = date('Y');
                            
                            // Update leave balance
                            $stmt = $pdo->prepare("
                                UPDATE leave_balances 
                                SET used_days = used_days + ?, 
                                    remaining_days = remaining_days - ? 
                                WHERE staff_id = ? AND leave_type_id = ? AND year = ?
                            ");
                            $stmt->execute([
                                $leave_app['days_requested'], 
                                $leave_app['days_requested'],
                                $leave_app['staff_id'], 
                                $leave_app['leave_type_id'], 
                                $current_year
                            ]);
                            
                            $balance_rows_affected = $stmt->rowCount();
                            error_log("Leave balance update - Rows affected: $balance_rows_affected");
                        }
                        
                        $message = 'Leave application ' . $status . ' successfully';
                        // Redirect to prevent form resubmission
                        $_SESSION['success_message'] = $message;
                        header('Location: leave.php');
                        exit;
                    } else {
                        $error = 'Failed to update leave application status';
                    }
                } else {
                    $error = 'Leave application not found';
                }
                
                $action = 'list';
            } catch (PDOException $e) {
                $_SESSION['error_message'] = 'Error updating leave application: ' . $e->getMessage();
                error_log('Leave approval error: ' . $e->getMessage());
                header('Location: leave.php');
                exit;
            }
        } else {
            $_SESSION['error_message'] = 'Access denied. You do not have permission to approve/reject leave applications.';
            header('Location: leave.php');
            exit;
        }
    }
}

// Initialize leave balances for new staff
try {
    // Check if leave types exist first
    $stmt = $pdo->query("SELECT COUNT(*) FROM leave_types");
    $leave_types_count = $stmt->fetchColumn();
    
    if ($leave_types_count > 0) {
        $stmt = $pdo->query("
            INSERT IGNORE INTO leave_balances (staff_id, leave_type_id, year, total_days, used_days, remaining_days)
            SELECT s.id, lt.id, YEAR(NOW()), lt.days_allowed, 0, lt.days_allowed
            FROM staff s 
            CROSS JOIN leave_types lt 
            WHERE s.status = 'active'
        ");
    }
} catch (PDOException $e) {
    // Silently handle initialization errors
}
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-calendar-alt"></i> Leave Management</h2>
            <a href="leave.php?action=apply" class="btn btn-primary">
                <i class="fas fa-plus"></i> Apply for Leave
            </a>
        </div>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= htmlspecialchars($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($action === 'list'): ?>
    <!-- Leave Balances Card -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-chart-bar"></i> Leave Balances (<?= date('Y') ?>)</h5>
                </div>
                <div class="card-body">
                    <?php
                    try {
                        $stmt = $pdo->query("
                            SELECT s.first_name, s.last_name, s.employee_id,
                                   lt.type_name, lb.total_days, lb.used_days, lb.remaining_days
                            FROM leave_balances lb
                            JOIN staff s ON lb.staff_id = s.id
                            JOIN leave_types lt ON lb.leave_type_id = lt.id
                            WHERE lb.year = YEAR(NOW()) AND s.status = 'active'
                            ORDER BY s.first_name, lt.type_name
                        ");
                        $balances = $stmt->fetchAll();
                        
                        // Group by staff
                        $staff_balances = [];
                        foreach ($balances as $balance) {
                            $staff_key = $balance['employee_id'] . ' - ' . $balance['first_name'] . ' ' . $balance['last_name'];
                            $staff_balances[$staff_key][] = $balance;
                        }
                    } catch (PDOException $e) {
                        $staff_balances = [];
                    }
                    ?>
                    
                    <?php if (empty($staff_balances)): ?>
                        <p class="text-muted">No leave balance data available.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Vacation Leave</th>
                                        <th>Sick Leave</th>
                                        <th>Emergency Leave</th>
                                        <th>Other Leaves</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($staff_balances as $staff_name => $balances): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($staff_name) ?></td>
                                        <?php
                                        $leave_data = [];
                                        foreach ($balances as $balance) {
                                            $leave_data[$balance['type_name']] = $balance;
                                        }
                                        
                                        $leave_types = ['Vacation Leave', 'Sick Leave', 'Emergency Leave'];
                                        foreach ($leave_types as $type):
                                            $data = $leave_data[$type] ?? null;
                                        ?>
                                        <td>
                                            <?php if ($data): ?>
                                                <span class="badge bg-<?= $data['remaining_days'] > 0 ? 'success' : 'warning' ?>">
                                                    <?= $data['remaining_days'] ?>/<?= $data['total_days'] ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <?php endforeach; ?>
                                        <td>
                                            <?php
                                            $other_leaves = array_filter($leave_data, function($key) {
                                                return !in_array($key, ['Vacation Leave', 'Sick Leave', 'Emergency Leave']);
                                            }, ARRAY_FILTER_USE_KEY);
                                            
                                            if ($other_leaves):
                                                foreach ($other_leaves as $type_name => $data):
                                            ?>
                                                <small><?= htmlspecialchars($type_name) ?>: <?= $data['remaining_days'] ?>/<?= $data['total_days'] ?></small><br>
                                            <?php endforeach; else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Leave Applications -->
    <div class="card">
        <div class="card-header">
            <h5><i class="fas fa-list"></i> Leave Applications</h5>
        </div>
        <div class="card-body">
            <?php
            try {
                $where_clause = "";
                $params = [];
                
                // If employee role, show only their applications (demo: show all for now)
                if ($_SESSION['role'] === 'employee') {
                    // $where_clause = "WHERE s.user_id = ?";
                    // $params = [$_SESSION['user_id']];
                }
                
                $stmt = $pdo->prepare("
                    SELECT la.*, s.first_name, s.last_name, s.employee_id, lt.type_name,
                           u.username as approved_by_name
                    FROM leave_applications la
                    JOIN staff s ON la.staff_id = s.id
                    JOIN leave_types lt ON la.leave_type_id = lt.id
                    LEFT JOIN users u ON la.approved_by = u.id
                    $where_clause
                    ORDER BY la.created_at DESC
                ");
                $stmt->execute($params);
                $applications = $stmt->fetchAll();
            } catch (PDOException $e) {
                $applications = [];
            }
            ?>
            
            <?php if (empty($applications)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-calendar-alt fa-3x text-muted mb-3"></i>
                    <h5>No leave applications found</h5>
                    <p class="text-muted">Submit your first leave application to get started.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Leave Type</th>
                                <th>Dates</th>
                                <th>Days</th>
                                <th>Status</th>
                                <th>Applied</th>
                                <?php if (canAccess(['admin', 'hr'])): ?>
                                <th>Actions</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($applications as $app): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($app['first_name'] . ' ' . $app['last_name']) ?></strong><br>
                                    <small class="text-muted"><?= htmlspecialchars($app['employee_id']) ?></small>
                                </td>
                                <td><?= htmlspecialchars($app['type_name']) ?></td>
                                <td>
                                    <?= date('M j', strtotime($app['start_date'])) ?> - 
                                    <?= date('M j, Y', strtotime($app['end_date'])) ?>
                                </td>
                                <td><?= $app['days_requested'] ?> days</td>
                                <td>
                                    <span class="badge bg-<?= $app['status'] === 'pending' ? 'warning' : ($app['status'] === 'approved' ? 'success' : 'danger') ?>">
                                        <?= ucfirst($app['status']) ?>
                                    </span>
                                    <?php if ($app['approved_by_name']): ?>
                                        <br><small class="text-muted">by <?= htmlspecialchars($app['approved_by_name']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?= date('M j, Y', strtotime($app['created_at'])) ?></td>
                                <?php if (canAccess(['admin', 'hr'])): ?>
                                <td>
                                    <?php if ($app['status'] === 'pending'): ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="leave_id" value="<?= $app['id'] ?>">
                                            <button type="submit" name="action" value="approve" class="btn btn-sm btn-success" 
                                                    onclick="return confirm('Approve this leave application?')">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="leave_id" value="<?= $app['id'] ?>">
                                            <button type="submit" name="action" value="reject" class="btn btn-sm btn-danger" 
                                                    onclick="return confirm('Reject this leave application?')">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <tr>
                                <td colspan="<?= canAccess(['admin', 'hr']) ? '7' : '6' ?>" class="border-0 pt-0">
                                    <small class="text-muted"><strong>Reason:</strong> <?= htmlspecialchars($app['reason']) ?></small>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

<?php elseif ($action === 'apply'): ?>
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-plus"></i> Apply for Leave</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="leave.php?action=apply">
                        <?php if (canAccess(['admin', 'hr'])): ?>
                        <div class="mb-3">
                            <label for="staff_id" class="form-label">Employee</label>
                            <select class="form-select" id="staff_id" name="staff_id" required>
                                <option value="">Select Employee</option>
                                <?php
                                try {
                                    $stmt = $pdo->query("SELECT id, employee_id, first_name, last_name FROM staff WHERE status='active' ORDER BY first_name");
                                    while ($staff = $stmt->fetch()):
                                ?>
                                    <option value="<?= $staff['id'] ?>">
                                        <?= htmlspecialchars($staff['employee_id'] . ' - ' . $staff['first_name'] . ' ' . $staff['last_name']) ?>
                                    </option>
                                <?php endwhile; } catch (PDOException $e) {} ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        
                        <div class="mb-3">
                            <label for="leave_type_id" class="form-label">Leave Type</label>
                            <select class="form-select" id="leave_type_id" name="leave_type_id" required>
                                <option value="">Select Leave Type</option>
                                <?php
                                try {
                                    $stmt = $pdo->query("SELECT id, type_name, days_allowed, description FROM leave_types ORDER BY type_name");
                                    while ($type = $stmt->fetch()):
                                ?>
                                    <option value="<?= $type['id'] ?>" title="<?= htmlspecialchars($type['description']) ?>">
                                        <?= htmlspecialchars($type['type_name']) ?> (<?= $type['days_allowed'] ?> days/year)
                                    </option>
                                <?php endwhile; } catch (PDOException $e) {} ?>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="start_date" class="form-label">Start Date</label>
                                    <input type="date" class="form-control" id="start_date" name="start_date" required onchange="calculateDays()">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="end_date" class="form-label">End Date</label>
                                    <input type="date" class="form-control" id="end_date" name="end_date" required onchange="calculateDays()">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="alert alert-info" id="days_info" style="display: none;">
                                <strong>Duration:</strong> <span id="days_count">0</span> day(s)
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="reason" class="form-label">Reason</label>
                            <textarea class="form-control" id="reason" name="reason" rows="3" required 
                                      placeholder="Please provide a detailed reason for your leave application..."></textarea>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane"></i> Submit Application
                            </button>
                            <a href="leave.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
    function calculateDays() {
        const startDate = document.getElementById('start_date').value;
        const endDate = document.getElementById('end_date').value;
        
        if (startDate && endDate) {
            const start = new Date(startDate);
            const end = new Date(endDate);
            
            if (end >= start) {
                const timeDiff = end.getTime() - start.getTime();
                const daysDiff = Math.ceil(timeDiff / (1000 * 3600 * 24)) + 1;
                
                document.getElementById('days_count').textContent = daysDiff;
                document.getElementById('days_info').style.display = 'block';
                
                // Enable submit button if valid
                const submitBtn = document.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = false;
                }
            } else {
                document.getElementById('days_info').style.display = 'none';
                // Disable submit button if dates are invalid
                const submitBtn = document.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                }
                alert('End date must be after start date');
            }
        } else {
            document.getElementById('days_info').style.display = 'none';
        }
    }
    
    // Form validation
    function validateLeaveForm() {
        const leaveType = document.getElementById('leave_type_id').value;
        const startDate = document.getElementById('start_date').value;
        const endDate = document.getElementById('end_date').value;
        const reason = document.getElementById('reason').value;
        
        if (!leaveType) {
            alert('Please select a leave type');
            return false;
        }
        
        if (!startDate || !endDate) {
            alert('Please select both start and end dates');
            return false;
        }
        
        if (new Date(endDate) < new Date(startDate)) {
            alert('End date must be after start date');
            return false;
        }
        
        if (!reason.trim()) {
            alert('Please provide a reason for your leave');
            return false;
        }
        
        return true;
    }
    
    // Set minimum date to today
    document.addEventListener('DOMContentLoaded', function() {
        const today = new Date().toISOString().split('T')[0];
        const startDateInput = document.getElementById('start_date');
        const endDateInput = document.getElementById('end_date');
        
        if (startDateInput) {
            startDateInput.setAttribute('min', today);
            startDateInput.addEventListener('change', function() {
                if (endDateInput) {
                    endDateInput.setAttribute('min', this.value);
                }
                calculateDays();
            });
        }
        
        if (endDateInput) {
            endDateInput.setAttribute('min', today);
            endDateInput.addEventListener('change', calculateDays);
        }
        
        // Add form validation on submit
        const form = document.querySelector('form[method="POST"]');
        if (form && document.getElementById('leave_type_id')) {
            form.addEventListener('submit', function(e) {
                if (!validateLeaveForm()) {
                    e.preventDefault();
                }
            });
        }
    });
    </script>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>