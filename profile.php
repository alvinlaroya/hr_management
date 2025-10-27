<?php
$page_title = "Profile";
require_once 'includes/header.php';

$message = '';
$error = '';

// Handle password change
if ($_POST && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if ($new_password === $confirm_password) {
        try {
            // Verify current password
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($current_password, $user['password'])) {
                // Update password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashed_password, $_SESSION['user_id']]);
                
                $message = 'Password updated successfully';
            } else {
                $error = 'Current password is incorrect';
            }
        } catch (PDOException $e) {
            $error = 'Database error occurred';
        }
    } else {
        $error = 'New passwords do not match';
    }
}

// Get user info
try {
    $stmt = $pdo->prepare("SELECT username, role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    $user = null;
}
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <h2><i class="fas fa-user-edit"></i> Profile</h2>
        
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
        
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-info-circle"></i> Account Information</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($user): ?>
                            <p><strong>Username:</strong> <?= htmlspecialchars($user['username']) ?></p>
                            <p><strong>Role:</strong> 
                                <span class="badge bg-<?= $user['role'] === 'admin' ? 'danger' : ($user['role'] === 'hr' ? 'warning' : 'info') ?>">
                                    <?= ucfirst($user['role']) ?>
                                </span>
                            </p>
                            <p><strong>Login Status:</strong> 
                                <span class="badge bg-success">Active</span>
                            </p>
                        <?php else: ?>
                            <p class="text-muted">Unable to load user information.</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-line"></i> Quick Stats</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        try {
                            if ($_SESSION['role'] === 'employee') {
                                // Show employee-specific stats
                                echo '<p class="text-muted">Employee dashboard statistics would go here.</p>';
                            } else {
                                // Show admin/HR stats
                                $total_staff = $pdo->query("SELECT COUNT(*) FROM staff WHERE status='active'")->fetchColumn();
                                $pending_leaves = $pdo->query("SELECT COUNT(*) FROM leave_applications WHERE status='pending'")->fetchColumn();
                                echo '<p><strong>Total Active Staff:</strong> ' . $total_staff . '</p>';
                                echo '<p><strong>Pending Leave Applications:</strong> ' . $pending_leaves . '</p>';
                            }
                        } catch (PDOException $e) {
                            echo '<p class="text-muted">Unable to load statistics.</p>';
                        }
                        ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-lock"></i> Change Password</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label for="current_password" class="form-label">Current Password</label>
                                <input type="password" class="form-control" id="current_password" name="current_password" required>
                            </div>
                            <div class="mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" required minlength="6">
                                <div class="form-text">Password must be at least 6 characters long.</div>
                            </div>
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            </div>
                            <button type="submit" name="change_password" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Password
                            </button>
                        </form>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-cog"></i> System Information</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Application Version:</strong> 1.0.0</p>
                        <p><strong>Database Status:</strong> 
                            <span class="badge bg-success">Connected</span>
                        </p>
                        <p><strong>Session Started:</strong> <?= date('Y-m-d H:i:s') ?></p>
                        <p><strong>Time Zone:</strong> <?= date_default_timezone_get() ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('confirm_password').addEventListener('input', function() {
    var newPassword = document.getElementById('new_password').value;
    var confirmPassword = this.value;
    
    if (newPassword !== confirmPassword) {
        this.setCustomValidity('Passwords do not match');
    } else {
        this.setCustomValidity('');
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>