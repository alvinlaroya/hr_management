<?php
// Simple test for leave approval
session_start();
require_once 'includes/config.php';

// Set a test user session if not logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // Admin user
    $_SESSION['username'] = 'admin';
    $_SESSION['role'] = 'admin';
}

echo "<h2>Leave Approval Test Handler</h2>";

if ($_POST && isset($_POST['action']) && isset($_POST['leave_id'])) {
    $leave_id = intval($_POST['leave_id']);
    $action = $_POST['action'];
    $status = $action === 'approve' ? 'approved' : 'rejected';
    
    echo "<p>Processing: Leave ID = $leave_id, Action = $action, Status = $status</p>";
    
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
            echo "<p>Found leave application: Staff ID = {$leave_app['staff_id']}, Current Status = {$leave_app['status']}</p>";
            
            // Update leave application status
            $stmt = $pdo->prepare("
                UPDATE leave_applications 
                SET status = ?, approved_by = ?, approved_date = NOW() 
                WHERE id = ?
            ");
            $result = $stmt->execute([$status, $_SESSION['user_id'], $leave_id]);
            $rows_affected = $stmt->rowCount();
            
            echo "<p>Update result: " . ($result ? 'SUCCESS' : 'FAILED') . ", Rows affected: $rows_affected</p>";
            
            if ($rows_affected > 0) {
                echo "<p style='color: green;'>Leave application $status successfully!</p>";
                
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
                    $balance_result = $stmt->execute([
                        $leave_app['days_requested'], 
                        $leave_app['days_requested'],
                        $leave_app['staff_id'], 
                        $leave_app['leave_type_id'], 
                        $current_year
                    ]);
                    $balance_rows_affected = $stmt->rowCount();
                    
                    echo "<p>Balance update result: " . ($balance_result ? 'SUCCESS' : 'FAILED') . ", Rows affected: $balance_rows_affected</p>";
                }
            } else {
                echo "<p style='color: red;'>Failed to update leave application status</p>";
            }
            
            // Verify the update
            $stmt = $pdo->prepare("SELECT status, approved_by, approved_date FROM leave_applications WHERE id = ?");
            $stmt->execute([$leave_id]);
            $updated_app = $stmt->fetch();
            
            if ($updated_app) {
                echo "<p><strong>Verification:</strong> Current status = {$updated_app['status']}, Approved by = {$updated_app['approved_by']}, Date = {$updated_app['approved_date']}</p>";
            }
            
        } else {
            echo "<p style='color: red;'>Leave application not found</p>";
        }
        
    } catch (PDOException $e) {
        echo "<p style='color: red;'>Database error: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p>No action specified</p>";
}

echo "<hr>";
echo "<p><a href='test_leave_approval.php'>Back to Test Page</a> | <a href='leave.php'>Go to Leave Management</a></p>";
?>