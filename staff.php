<?php
$page_title = "Staff Records";
require_once 'includes/header.php';

// Check permissions
if (!canAccess(['admin', 'hr'])) {
    echo '<div class="alert alert-danger">Access denied. You do not have permission to access this page.</div>';
    require_once 'includes/footer.php';
    exit;
}

$action = $_GET['action'] ?? 'list';
$message = '';
$error = '';

// Handle form submissions
if ($_POST) {
    if ($action === 'add' || $action === 'edit') {
        $employee_id = sanitize($_POST['employee_id']);
        $first_name = sanitize($_POST['first_name']);
        $last_name = sanitize($_POST['last_name']);
        $email = sanitize($_POST['email']);
        $phone = sanitize($_POST['phone']);
        $address = sanitize($_POST['address']);
        $position = sanitize($_POST['position']);
        $department = sanitize($_POST['department']);
        $hire_date = $_POST['hire_date'];
        $basic_salary = floatval($_POST['basic_salary']);
        
        try {
            if ($action === 'add') {
                $stmt = $pdo->prepare("
                    INSERT INTO staff (employee_id, first_name, last_name, email, phone, address, position, department, hire_date, basic_salary) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$employee_id, $first_name, $last_name, $email, $phone, $address, $position, $department, $hire_date, $basic_salary]);
                $message = 'Staff member added successfully';
            } else {
                $id = intval($_POST['id']);
                $stmt = $pdo->prepare("
                    UPDATE staff SET employee_id=?, first_name=?, last_name=?, email=?, phone=?, address=?, position=?, department=?, hire_date=?, basic_salary=? 
                    WHERE id=?
                ");
                $stmt->execute([$employee_id, $first_name, $last_name, $email, $phone, $address, $position, $department, $hire_date, $basic_salary, $id]);
                $message = 'Staff member updated successfully';
            }
            $action = 'list';
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Handle delete
if ($action === 'delete' && isset($_GET['id'])) {
    try {
        $stmt = $pdo->prepare("UPDATE staff SET status='inactive' WHERE id=?");
        $stmt->execute([intval($_GET['id'])]);
        $message = 'Staff member deactivated successfully';
        $action = 'list';
    } catch (PDOException $e) {
        $error = 'Error deactivating staff member';
    }
}

// Get staff data for editing
$staff_data = null;
if ($action === 'edit' && isset($_GET['id'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM staff WHERE id=?");
        $stmt->execute([intval($_GET['id'])]);
        $staff_data = $stmt->fetch();
        if (!$staff_data) {
            $action = 'list';
            $error = 'Staff member not found';
        }
    } catch (PDOException $e) {
        $action = 'list';
        $error = 'Database error';
    }
}
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-users"></i> Staff Records</h2>
            <?php if ($action === 'list'): ?>
            <a href="staff.php?action=add" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add New Staff
            </a>
            <?php endif; ?>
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
    <div class="card">
        <div class="card-body">
            <?php
            try {
                $stmt = $pdo->query("SELECT * FROM staff WHERE status='active' ORDER BY created_at DESC");
                $staff_members = $stmt->fetchAll();
            } catch (PDOException $e) {
                $staff_members = [];
            }
            ?>
            
            <?php if (empty($staff_members)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                    <h5>No staff members found</h5>
                    <p class="text-muted">Add your first staff member to get started.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Employee ID</th>
                                <th>Name</th>
                                <th>Position</th>
                                <th>Department</th>
                                <th>Basic Salary</th>
                                <th>Hire Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($staff_members as $staff): ?>
                            <tr>
                                <td><?= htmlspecialchars($staff['employee_id']) ?></td>
                                <td><?= htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']) ?></td>
                                <td><?= htmlspecialchars($staff['position']) ?></td>
                                <td><?= htmlspecialchars($staff['department']) ?></td>
                                <td><?= formatCurrency($staff['basic_salary']) ?></td>
                                <td><?= date('M j, Y', strtotime($staff['hire_date'])) ?></td>
                                <td>
                                    <a href="staff.php?action=view&id=<?= $staff['id'] ?>" class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="staff.php?action=edit&id=<?= $staff['id'] ?>" class="btn btn-sm btn-warning">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="staff.php?action=delete&id=<?= $staff['id'] ?>" class="btn btn-sm btn-danger" 
                                       onclick="return confirm('Are you sure you want to deactivate this staff member?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

<?php elseif ($action === 'add' || $action === 'edit'): ?>
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-user-plus"></i> <?= $action === 'add' ? 'Add New' : 'Edit' ?> Staff Member</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?php if ($action === 'edit'): ?>
                            <input type="hidden" name="id" value="<?= $staff_data['id'] ?>">
                        <?php endif; ?>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="employee_id" class="form-label">Employee ID</label>
                                    <input type="text" class="form-control" id="employee_id" name="employee_id" 
                                           value="<?= $staff_data['employee_id'] ?? '' ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="hire_date" class="form-label">Hire Date</label>
                                    <input type="date" class="form-control" id="hire_date" name="hire_date" 
                                           value="<?= $staff_data['hire_date'] ?? '' ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="first_name" class="form-label">First Name</label>
                                    <input type="text" class="form-control" id="first_name" name="first_name" 
                                           value="<?= $staff_data['first_name'] ?? '' ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="last_name" class="form-label">Last Name</label>
                                    <input type="text" class="form-control" id="last_name" name="last_name" 
                                           value="<?= $staff_data['last_name'] ?? '' ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?= $staff_data['email'] ?? '' ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="phone" class="form-label">Phone</label>
                                    <input type="text" class="form-control" id="phone" name="phone" 
                                           value="<?= $staff_data['phone'] ?? '' ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="2"><?= $staff_data['address'] ?? '' ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="position" class="form-label">Position</label>
                                    <input type="text" class="form-control" id="position" name="position" 
                                           value="<?= $staff_data['position'] ?? '' ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="department" class="form-label">Department</label>
                                    <select class="form-select" id="department" name="department" required>
                                        <option value="">Select Department</option>
                                        <option value="Human Resources" <?= ($staff_data['department'] ?? '') === 'Human Resources' ? 'selected' : '' ?>>Human Resources</option>
                                        <option value="IT" <?= ($staff_data['department'] ?? '') === 'IT' ? 'selected' : '' ?>>IT</option>
                                        <option value="Finance" <?= ($staff_data['department'] ?? '') === 'Finance' ? 'selected' : '' ?>>Finance</option>
                                        <option value="Marketing" <?= ($staff_data['department'] ?? '') === 'Marketing' ? 'selected' : '' ?>>Marketing</option>
                                        <option value="Operations" <?= ($staff_data['department'] ?? '') === 'Operations' ? 'selected' : '' ?>>Operations</option>
                                        <option value="Administration" <?= ($staff_data['department'] ?? '') === 'Administration' ? 'selected' : '' ?>>Administration</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="basic_salary" class="form-label">Basic Salary (₱)</label>
                            <input type="number" class="form-control" id="basic_salary" name="basic_salary" 
                                   value="<?= $staff_data['basic_salary'] ?? '' ?>" step="0.01" min="0" required>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save
                            </button>
                            <a href="staff.php" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

<?php elseif ($action === 'view' && isset($_GET['id'])): ?>
    <?php
    try {
        $stmt = $pdo->prepare("SELECT * FROM staff WHERE id=?");
        $stmt->execute([intval($_GET['id'])]);
        $staff = $stmt->fetch();
        
        if ($staff) {
            // Get qualifications
            $stmt = $pdo->prepare("SELECT * FROM qualifications WHERE staff_id=? ORDER BY year_obtained DESC");
            $stmt->execute([$staff['id']]);
            $qualifications = $stmt->fetchAll();
        }
    } catch (PDOException $e) {
        $staff = null;
    }
    ?>
    
    <?php if ($staff): ?>
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between">
                    <h5><i class="fas fa-user"></i> Staff Details</h5>
                    <a href="staff.php?action=edit&id=<?= $staff['id'] ?>" class="btn btn-sm btn-warning">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Employee ID:</strong> <?= htmlspecialchars($staff['employee_id']) ?></p>
                            <p><strong>Name:</strong> <?= htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']) ?></p>
                            <p><strong>Email:</strong> <?= htmlspecialchars($staff['email']) ?></p>
                            <p><strong>Phone:</strong> <?= htmlspecialchars($staff['phone']) ?></p>
                            <p><strong>Address:</strong> <?= nl2br(htmlspecialchars($staff['address'])) ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Position:</strong> <?= htmlspecialchars($staff['position']) ?></p>
                            <p><strong>Department:</strong> <?= htmlspecialchars($staff['department']) ?></p>
                            <p><strong>Hire Date:</strong> <?= date('F j, Y', strtotime($staff['hire_date'])) ?></p>
                            <p><strong>Basic Salary:</strong> <?= formatCurrency($staff['basic_salary']) ?></p>
                            <p><strong>Status:</strong> <span class="badge bg-<?= $staff['status'] === 'active' ? 'success' : 'secondary' ?>"><?= ucfirst($staff['status']) ?></span></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h6><i class="fas fa-certificate"></i> Qualifications</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($qualifications)): ?>
                        <p class="text-muted">No qualifications recorded.</p>
                    <?php else: ?>
                        <?php foreach ($qualifications as $qual): ?>
                        <div class="mb-3 pb-2 border-bottom">
                            <h6 class="mb-1"><?= htmlspecialchars($qual['title']) ?></h6>
                            <small class="text-muted">
                                <?= htmlspecialchars($qual['institution']) ?> (<?= $qual['year_obtained'] ?>)<br>
                                <em><?= ucfirst($qual['qualification_type']) ?></em>
                            </small>
                            <?php if ($qual['description']): ?>
                                <p class="small mt-1"><?= htmlspecialchars($qual['description']) ?></p>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php else: ?>
        <div class="alert alert-danger">Staff member not found.</div>
    <?php endif; ?>
    
    <div class="mt-3">
        <a href="staff.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to List
        </a>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>