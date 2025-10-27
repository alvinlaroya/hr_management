<?php
$page_title = "Payroll Management";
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

// Handle payroll generation
if ($_POST && $action === 'generate') {
    $staff_id = intval($_POST['staff_id']);
    $pay_period_start = $_POST['pay_period_start'];
    $pay_period_end = $_POST['pay_period_end'];
    $overtime_hours = floatval($_POST['overtime_hours']);
    $bonuses = floatval($_POST['bonuses']);
    $other_deductions = floatval($_POST['other_deductions']);
    
    try {
        // Get staff basic salary
        $stmt = $pdo->prepare("SELECT basic_salary FROM staff WHERE id=?");
        $stmt->execute([$staff_id]);
        $staff = $stmt->fetch();
        
        if ($staff) {
            $basic_salary = $staff['basic_salary'];
            $overtime_rate = $basic_salary / 8 * 1.25; // 125% of hourly rate
            
            // Calculate gross salary
            $gross_salary = $basic_salary + ($overtime_hours * $overtime_rate) + $bonuses;
            
            // Calculate deductions
            $tax_deduction = calculateTax($gross_salary);
            $sss_deduction = calculateSSS($gross_salary);
            $philhealth_deduction = calculatePhilHealth($gross_salary);
            $pagibig_deduction = calculatePagibig($gross_salary);
            
            $total_deductions = $tax_deduction + $sss_deduction + $philhealth_deduction + $pagibig_deduction + $other_deductions;
            $net_salary = $gross_salary - $total_deductions;
            
            // Insert payroll record
            $stmt = $pdo->prepare("
                INSERT INTO payroll (staff_id, pay_period_start, pay_period_end, basic_salary, overtime_hours, overtime_rate, 
                                   bonuses, gross_salary, tax_deduction, sss_deduction, philhealth_deduction, 
                                   pagibig_deduction, other_deductions, net_salary) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $staff_id, $pay_period_start, $pay_period_end, $basic_salary, $overtime_hours, $overtime_rate,
                $bonuses, $gross_salary, $tax_deduction, $sss_deduction, $philhealth_deduction, 
                $pagibig_deduction, $other_deductions, $net_salary
            ]);
            
            $message = 'Payroll generated successfully';
            $action = 'list';
        } else {
            $error = 'Staff member not found';
        }
    } catch (PDOException $e) {
        $error = 'Database error: ' . $e->getMessage();
    }
}

// Handle delete
if ($action === 'delete' && isset($_GET['id'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM payroll WHERE id=?");
        $stmt->execute([intval($_GET['id'])]);
        $message = 'Payroll record deleted successfully';
        $action = 'list';
    } catch (PDOException $e) {
        $error = 'Error deleting payroll record';
    }
}
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-money-check-alt"></i> Payroll Management</h2>
            <?php if ($action === 'list'): ?>
            <a href="payroll.php?action=generate" class="btn btn-primary">
                <i class="fas fa-calculator"></i> Generate Payroll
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
                $stmt = $pdo->query("
                    SELECT p.*, s.first_name, s.last_name, s.employee_id 
                    FROM payroll p 
                    JOIN staff s ON p.staff_id = s.id 
                    ORDER BY p.created_at DESC
                ");
                $payrolls = $stmt->fetchAll();
            } catch (PDOException $e) {
                $payrolls = [];
            }
            ?>
            
            <?php if (empty($payrolls)): ?>
                <div class="text-center py-4">
                    <i class="fas fa-money-check-alt fa-3x text-muted mb-3"></i>
                    <h5>No payroll records found</h5>
                    <p class="text-muted">Generate your first payroll to get started.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Pay Period</th>
                                <th>Gross Salary</th>
                                <th>Deductions</th>
                                <th>Net Salary</th>
                                <th>Generated</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payrolls as $payroll): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($payroll['first_name'] . ' ' . $payroll['last_name']) ?></strong><br>
                                    <small class="text-muted"><?= htmlspecialchars($payroll['employee_id']) ?></small>
                                </td>
                                <td>
                                    <?= date('M j', strtotime($payroll['pay_period_start'])) ?> - 
                                    <?= date('M j, Y', strtotime($payroll['pay_period_end'])) ?>
                                </td>
                                <td><?= formatCurrency($payroll['gross_salary']) ?></td>
                                <td>
                                    <?php 
                                    $total_deductions = $payroll['tax_deduction'] + $payroll['sss_deduction'] + 
                                                       $payroll['philhealth_deduction'] + $payroll['pagibig_deduction'] + 
                                                       $payroll['other_deductions'];
                                    echo formatCurrency($total_deductions);
                                    ?>
                                </td>
                                <td><strong><?= formatCurrency($payroll['net_salary']) ?></strong></td>
                                <td><?= date('M j, Y', strtotime($payroll['created_at'])) ?></td>
                                <td>
                                    <a href="payroll.php?action=view&id=<?= $payroll['id'] ?>" class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="payroll.php?action=print&id=<?= $payroll['id'] ?>" class="btn btn-sm btn-success" target="_blank">
                                        <i class="fas fa-print"></i>
                                    </a>
                                    <a href="payroll.php?action=delete&id=<?= $payroll['id'] ?>" class="btn btn-sm btn-danger" 
                                       onclick="return confirm('Are you sure you want to delete this payroll record?')">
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

<?php elseif ($action === 'generate'): ?>
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-calculator"></i> Generate Payroll</h5>
                </div>
                <div class="card-body">
                    <form method="POST" id="payrollForm">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="staff_id" class="form-label">Employee</label>
                                    <select class="form-select" id="staff_id" name="staff_id" required onchange="loadStaffInfo()">
                                        <option value="">Select Employee</option>
                                        <?php
                                        try {
                                            $stmt = $pdo->query("SELECT id, employee_id, first_name, last_name, basic_salary FROM staff WHERE status='active' ORDER BY first_name");
                                            while ($staff = $stmt->fetch()):
                                        ?>
                                            <option value="<?= $staff['id'] ?>" data-salary="<?= $staff['basic_salary'] ?>">
                                                <?= htmlspecialchars($staff['employee_id'] . ' - ' . $staff['first_name'] . ' ' . $staff['last_name']) ?>
                                            </option>
                                        <?php endwhile; } catch (PDOException $e) {} ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="basic_salary_display" class="form-label">Basic Salary</label>
                                    <input type="text" class="form-control" id="basic_salary_display" readonly>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="pay_period_start" class="form-label">Pay Period Start</label>
                                    <input type="date" class="form-control" id="pay_period_start" name="pay_period_start" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="pay_period_end" class="form-label">Pay Period End</label>
                                    <input type="date" class="form-control" id="pay_period_end" name="pay_period_end" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="overtime_hours" class="form-label">Overtime Hours</label>
                                    <input type="number" class="form-control" id="overtime_hours" name="overtime_hours" 
                                           value="0" step="0.5" min="0" onchange="calculateSalary()">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="bonuses" class="form-label">Bonuses (₱)</label>
                                    <input type="number" class="form-control" id="bonuses" name="bonuses" 
                                           value="0" step="0.01" min="0" onchange="calculateSalary()">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="other_deductions" class="form-label">Other Deductions (₱)</label>
                            <input type="number" class="form-control" id="other_deductions" name="other_deductions" 
                                   value="0" step="0.01" min="0" onchange="calculateSalary()">
                        </div>
                        
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6>Salary Breakdown</h6>
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>Gross Salary:</strong> <span id="gross_salary">₱0.00</span></p>
                                        <p><strong>Tax Deduction:</strong> <span id="tax_deduction">₱0.00</span></p>
                                        <p><strong>SSS Contribution:</strong> <span id="sss_deduction">₱0.00</span></p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>PhilHealth:</strong> <span id="philhealth_deduction">₱0.00</span></p>
                                        <p><strong>Pag-IBIG:</strong> <span id="pagibig_deduction">₱0.00</span></p>
                                        <p><strong>Other Deductions:</strong> <span id="other_deductions_display">₱0.00</span></p>
                                    </div>
                                </div>
                                <hr>
                                <h5><strong>Net Salary: <span id="net_salary">₱0.00</span></strong></h5>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-2 mt-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-calculator"></i> Generate Payroll
                            </button>
                            <a href="payroll.php" class="btn btn-secondary">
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
        $stmt = $pdo->prepare("
            SELECT p.*, s.first_name, s.last_name, s.employee_id, s.position, s.department 
            FROM payroll p 
            JOIN staff s ON p.staff_id = s.id 
            WHERE p.id = ?
        ");
        $stmt->execute([intval($_GET['id'])]);
        $payroll = $stmt->fetch();
    } catch (PDOException $e) {
        $payroll = null;
    }
    ?>
    
    <?php if ($payroll): ?>
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between">
                    <h5><i class="fas fa-file-invoice"></i> Payroll Details</h5>
                    <a href="payroll.php?action=print&id=<?= $payroll['id'] ?>" class="btn btn-sm btn-success" target="_blank">
                        <i class="fas fa-print"></i> Print
                    </a>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6>Employee Information</h6>
                            <p><strong>Name:</strong> <?= htmlspecialchars($payroll['first_name'] . ' ' . $payroll['last_name']) ?></p>
                            <p><strong>Employee ID:</strong> <?= htmlspecialchars($payroll['employee_id']) ?></p>
                            <p><strong>Position:</strong> <?= htmlspecialchars($payroll['position']) ?></p>
                            <p><strong>Department:</strong> <?= htmlspecialchars($payroll['department']) ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6>Pay Period</h6>
                            <p><strong>Start Date:</strong> <?= date('F j, Y', strtotime($payroll['pay_period_start'])) ?></p>
                            <p><strong>End Date:</strong> <?= date('F j, Y', strtotime($payroll['pay_period_end'])) ?></p>
                            <p><strong>Generated:</strong> <?= date('F j, Y g:i A', strtotime($payroll['created_at'])) ?></p>
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table">
                            <tr>
                                <td><strong>Basic Salary</strong></td>
                                <td class="text-end"><?= formatCurrency($payroll['basic_salary']) ?></td>
                            </tr>
                            <?php if ($payroll['overtime_hours'] > 0): ?>
                            <tr>
                                <td><strong>Overtime (<?= $payroll['overtime_hours'] ?> hrs @ <?= formatCurrency($payroll['overtime_rate']) ?>/hr)</strong></td>
                                <td class="text-end"><?= formatCurrency($payroll['overtime_hours'] * $payroll['overtime_rate']) ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($payroll['bonuses'] > 0): ?>
                            <tr>
                                <td><strong>Bonuses</strong></td>
                                <td class="text-end"><?= formatCurrency($payroll['bonuses']) ?></td>
                            </tr>
                            <?php endif; ?>
                            <tr class="table-secondary">
                                <td><strong>Gross Salary</strong></td>
                                <td class="text-end"><strong><?= formatCurrency($payroll['gross_salary']) ?></strong></td>
                            </tr>
                            <tr>
                                <td>Tax Deduction</td>
                                <td class="text-end">(<?= formatCurrency($payroll['tax_deduction']) ?>)</td>
                            </tr>
                            <tr>
                                <td>SSS Contribution</td>
                                <td class="text-end">(<?= formatCurrency($payroll['sss_deduction']) ?>)</td>
                            </tr>
                            <tr>
                                <td>PhilHealth Contribution</td>
                                <td class="text-end">(<?= formatCurrency($payroll['philhealth_deduction']) ?>)</td>
                            </tr>
                            <tr>
                                <td>Pag-IBIG Contribution</td>
                                <td class="text-end">(<?= formatCurrency($payroll['pagibig_deduction']) ?>)</td>
                            </tr>
                            <?php if ($payroll['other_deductions'] > 0): ?>
                            <tr>
                                <td>Other Deductions</td>
                                <td class="text-end">(<?= formatCurrency($payroll['other_deductions']) ?>)</td>
                            </tr>
                            <?php endif; ?>
                            <tr class="table-primary">
                                <td><strong>Net Salary</strong></td>
                                <td class="text-end"><strong><?= formatCurrency($payroll['net_salary']) ?></strong></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php else: ?>
        <div class="alert alert-danger">Payroll record not found.</div>
    <?php endif; ?>
    
    <div class="mt-3">
        <a href="payroll.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to List
        </a>
    </div>

<?php elseif ($action === 'print' && isset($_GET['id'])): ?>
    <?php
    try {
        $stmt = $pdo->prepare("
            SELECT p.*, s.first_name, s.last_name, s.employee_id, s.position, s.department 
            FROM payroll p 
            JOIN staff s ON p.staff_id = s.id 
            WHERE p.id = ?
        ");
        $stmt->execute([intval($_GET['id'])]);
        $payroll = $stmt->fetch();
    } catch (PDOException $e) {
        $payroll = null;
    }
    
    if (!$payroll) {
        echo '<div class="alert alert-danger">Payroll record not found.</div>';
        require_once 'includes/footer.php';
        exit;
    }
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Payslip - <?= htmlspecialchars($payroll['first_name'] . ' ' . $payroll['last_name']) ?></title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <style>
            @media print {
                .no-print { display: none !important; }
                body { font-size: 12px; }
            }
        </style>
    </head>
    <body>
        <div class="container mt-4">
            <div class="no-print mb-3">
                <button onclick="window.print()" class="btn btn-primary">Print</button>
                <button onclick="window.close()" class="btn btn-secondary">Close</button>
            </div>
            
            <div class="border p-4">
                <div class="text-center mb-4">
                    <h3>PAYSLIP</h3>
                    <p>Pay Period: <?= date('F j, Y', strtotime($payroll['pay_period_start'])) ?> - <?= date('F j, Y', strtotime($payroll['pay_period_end'])) ?></p>
                </div>
                
                <div class="row mb-4">
                    <div class="col-6">
                        <strong>Employee Information:</strong><br>
                        Name: <?= htmlspecialchars($payroll['first_name'] . ' ' . $payroll['last_name']) ?><br>
                        Employee ID: <?= htmlspecialchars($payroll['employee_id']) ?><br>
                        Position: <?= htmlspecialchars($payroll['position']) ?><br>
                        Department: <?= htmlspecialchars($payroll['department']) ?>
                    </div>
                    <div class="col-6 text-end">
                        <strong>Pay Date:</strong><br>
                        <?= date('F j, Y', strtotime($payroll['created_at'])) ?>
                    </div>
                </div>
                
                <table class="table table-bordered">
                    <tr>
                        <td><strong>EARNINGS</strong></td>
                        <td class="text-end"><strong>AMOUNT</strong></td>
                    </tr>
                    <tr>
                        <td>Basic Salary</td>
                        <td class="text-end"><?= formatCurrency($payroll['basic_salary']) ?></td>
                    </tr>
                    <?php if ($payroll['overtime_hours'] > 0): ?>
                    <tr>
                        <td>Overtime (<?= $payroll['overtime_hours'] ?> hrs @ <?= formatCurrency($payroll['overtime_rate']) ?>/hr)</td>
                        <td class="text-end"><?= formatCurrency($payroll['overtime_hours'] * $payroll['overtime_rate']) ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($payroll['bonuses'] > 0): ?>
                    <tr>
                        <td>Bonuses</td>
                        <td class="text-end"><?= formatCurrency($payroll['bonuses']) ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr class="table-secondary">
                        <td><strong>GROSS SALARY</strong></td>
                        <td class="text-end"><strong><?= formatCurrency($payroll['gross_salary']) ?></strong></td>
                    </tr>
                    <tr>
                        <td><strong>DEDUCTIONS</strong></td>
                        <td></td>
                    </tr>
                    <tr>
                        <td>Income Tax</td>
                        <td class="text-end"><?= formatCurrency($payroll['tax_deduction']) ?></td>
                    </tr>
                    <tr>
                        <td>SSS Contribution</td>
                        <td class="text-end"><?= formatCurrency($payroll['sss_deduction']) ?></td>
                    </tr>
                    <tr>
                        <td>PhilHealth Contribution</td>
                        <td class="text-end"><?= formatCurrency($payroll['philhealth_deduction']) ?></td>
                    </tr>
                    <tr>
                        <td>Pag-IBIG Contribution</td>
                        <td class="text-end"><?= formatCurrency($payroll['pagibig_deduction']) ?></td>
                    </tr>
                    <?php if ($payroll['other_deductions'] > 0): ?>
                    <tr>
                        <td>Other Deductions</td>
                        <td class="text-end"><?= formatCurrency($payroll['other_deductions']) ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr class="table-primary">
                        <td><strong>NET SALARY</strong></td>
                        <td class="text-end"><strong><?= formatCurrency($payroll['net_salary']) ?></strong></td>
                    </tr>
                </table>
            </div>
        </div>
    </body>
    </html>
    <?php exit; ?>
<?php endif; ?>

<script>
function loadStaffInfo() {
    const select = document.getElementById('staff_id');
    const salaryDisplay = document.getElementById('basic_salary_display');
    
    if (select.value) {
        const selectedOption = select.options[select.selectedIndex];
        const salary = selectedOption.getAttribute('data-salary');
        salaryDisplay.value = '₱' + parseFloat(salary).toLocaleString('en-US', {minimumFractionDigits: 2});
        calculateSalary();
    } else {
        salaryDisplay.value = '';
    }
}

function calculateSalary() {
    const select = document.getElementById('staff_id');
    if (!select.value) return;
    
    const selectedOption = select.options[select.selectedIndex];
    const basicSalary = parseFloat(selectedOption.getAttribute('data-salary'));
    const overtimeHours = parseFloat(document.getElementById('overtime_hours').value) || 0;
    const bonuses = parseFloat(document.getElementById('bonuses').value) || 0;
    const otherDeductions = parseFloat(document.getElementById('other_deductions').value) || 0;
    
    const overtimeRate = basicSalary / 8 * 1.25; // 125% of hourly rate
    const grossSalary = basicSalary + (overtimeHours * overtimeRate) + bonuses;
    
    // Calculate deductions (simplified JavaScript version)
    const taxDeduction = calculateTaxJS(grossSalary);
    const sssDeduction = calculateSSSJS(grossSalary);
    const philhealthDeduction = calculatePhilHealthJS(grossSalary);
    const pagibigDeduction = calculatePagibigJS(grossSalary);
    
    const totalDeductions = taxDeduction + sssDeduction + philhealthDeduction + pagibigDeduction + otherDeductions;
    const netSalary = grossSalary - totalDeductions;
    
    // Update display
    document.getElementById('gross_salary').textContent = '₱' + grossSalary.toLocaleString('en-US', {minimumFractionDigits: 2});
    document.getElementById('tax_deduction').textContent = '₱' + taxDeduction.toLocaleString('en-US', {minimumFractionDigits: 2});
    document.getElementById('sss_deduction').textContent = '₱' + sssDeduction.toLocaleString('en-US', {minimumFractionDigits: 2});
    document.getElementById('philhealth_deduction').textContent = '₱' + philhealthDeduction.toLocaleString('en-US', {minimumFractionDigits: 2});
    document.getElementById('pagibig_deduction').textContent = '₱' + pagibigDeduction.toLocaleString('en-US', {minimumFractionDigits: 2});
    document.getElementById('other_deductions_display').textContent = '₱' + otherDeductions.toLocaleString('en-US', {minimumFractionDigits: 2});
    document.getElementById('net_salary').textContent = '₱' + netSalary.toLocaleString('en-US', {minimumFractionDigits: 2});
}

function calculateTaxJS(grossSalary) {
    if (grossSalary <= 20833) return 0;
    else if (grossSalary <= 33333) return (grossSalary - 20833) * 0.20;
    else if (grossSalary <= 66667) return 2500 + ((grossSalary - 33333) * 0.25);
    else if (grossSalary <= 166667) return 10833 + ((grossSalary - 66667) * 0.30);
    else if (grossSalary <= 666667) return 40833 + ((grossSalary - 166667) * 0.32);
    else return 200833 + ((grossSalary - 666667) * 0.35);
}

function calculateSSSJS(grossSalary) {
    if (grossSalary <= 3250) return 135;
    if (grossSalary <= 3750) return 157.50;
    if (grossSalary <= 4250) return 180;
    // Add more brackets as needed
    return 900; // Maximum
}

function calculatePhilHealthJS(grossSalary) {
    const premium = grossSalary * 0.0275;
    if (premium < 200) return 200;
    if (premium > 1750) return 1750;
    return premium;
}

function calculatePagibigJS(grossSalary) {
    if (grossSalary <= 1500) return grossSalary * 0.01;
    else return grossSalary * 0.02;
}

// Set default dates
document.addEventListener('DOMContentLoaded', function() {
    const today = new Date();
    const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
    const lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);
    
    document.getElementById('pay_period_start').value = firstDay.toISOString().split('T')[0];
    document.getElementById('pay_period_end').value = lastDay.toISOString().split('T')[0];
});
</script>

<?php require_once 'includes/footer.php'; ?>