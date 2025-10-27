<?php
$page_title = "Dashboard";
require_once 'includes/header.php';

// Get summary statistics
try {
    $staff_count = $pdo->query("SELECT COUNT(*) FROM staff WHERE status = 'active'")->fetchColumn();
    $pending_leaves = $pdo->query("SELECT COUNT(*) FROM leave_applications WHERE status = 'pending'")->fetchColumn();
    $current_month_payroll = $pdo->query("SELECT COUNT(*) FROM payroll WHERE MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())")->fetchColumn();
    
    // Recent activities
    $recent_leaves = $pdo->query("
        SELECT la.*, s.first_name, s.last_name, lt.type_name 
        FROM leave_applications la 
        JOIN staff s ON la.staff_id = s.id 
        JOIN leave_types lt ON la.leave_type_id = lt.id 
        ORDER BY la.created_at DESC 
        LIMIT 5
    ")->fetchAll();
    
} catch (PDOException $e) {
    $staff_count = $pending_leaves = $current_month_payroll = 0;
    $recent_leaves = [];
}
?>

<div class="row">
    <div class="col-12">
        <h2><i class="fas fa-tachometer-alt"></i> Dashboard</h2>
        <p class="text-muted">Welcome back, <?= htmlspecialchars($_SESSION['username']) ?>!</p>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4><?= $staff_count ?></h4>
                        <p>Active Staff</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-users fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4><?= $pending_leaves ?></h4>
                        <p>Pending Leaves</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-calendar-alt fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4><?= $current_month_payroll ?></h4>
                        <p>Payrolls This Month</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-money-check-alt fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4><?= date('Y') ?></h4>
                        <p>Current Year</p>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-calendar fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-calendar-check"></i> Recent Leave Applications</h5>
            </div>
            <div class="card-body">
                <?php if (empty($recent_leaves)): ?>
                    <p class="text-muted">No recent leave applications.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Employee</th>
                                    <th>Leave Type</th>
                                    <th>Dates</th>
                                    <th>Status</th>
                                    <th>Applied</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_leaves as $leave): ?>
                                <tr>
                                    <td><?= htmlspecialchars($leave['first_name'] . ' ' . $leave['last_name']) ?></td>
                                    <td><?= htmlspecialchars($leave['type_name']) ?></td>
                                    <td><?= date('M j', strtotime($leave['start_date'])) ?> - <?= date('M j', strtotime($leave['end_date'])) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $leave['status'] === 'pending' ? 'warning' : ($leave['status'] === 'approved' ? 'success' : 'danger') ?>">
                                            <?= ucfirst($leave['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('M j, Y', strtotime($leave['created_at'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-tasks"></i> Quick Actions</h5>
            </div>
            <div class="card-body">
                <?php if (canAccess(['admin', 'hr'])): ?>
                <div class="d-grid gap-2">
                    <a href="staff.php?action=add" class="btn btn-outline-primary">
                        <i class="fas fa-user-plus"></i> Add New Staff
                    </a>
                    <a href="payroll.php?action=generate" class="btn btn-outline-success">
                        <i class="fas fa-calculator"></i> Generate Payroll
                    </a>
                    <a href="leave.php" class="btn btn-outline-info">
                        <i class="fas fa-eye"></i> Review Leave Applications
                    </a>
                </div>
                <?php else: ?>
                <div class="d-grid gap-2">
                    <a href="leave.php?action=apply" class="btn btn-outline-primary">
                        <i class="fas fa-plus"></i> Apply for Leave
                    </a>
                    <a href="leave.php" class="btn btn-outline-info">
                        <i class="fas fa-list"></i> My Leave Applications
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>