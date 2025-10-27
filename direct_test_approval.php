<?php
session_start();
require_once 'includes/config.php';

// Set up admin session for testing
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'admin';
$_SESSION['role'] = 'admin';

echo "<h2>Direct Leave Approval Test</h2>";

// First, let's see if we have any pending leave applications
try {
    $stmt = $pdo->query("
        SELECT la.*, s.first_name, s.last_name 
        FROM leave_applications la 
        JOIN staff s ON la.staff_id = s.id 
        WHERE la.status = 'pending' 
        LIMIT 1
    ");
    $pending_leave = $stmt->fetch();
    
    if (!$pending_leave) {
        echo "<p>No pending leave found. Creating a test leave application...</p>";
        
        // Create a test leave application
        $stmt = $pdo->query("SELECT id FROM staff WHERE status='active' LIMIT 1");
        $staff = $stmt->fetch();
        
        $stmt = $pdo->query("SELECT id FROM leave_types LIMIT 1");
        $leave_type = $stmt->fetch();
        
        if ($staff && $leave_type) {
            $stmt = $pdo->prepare("
                INSERT INTO leave_applications (staff_id, leave_type_id, start_date, end_date, days_requested, reason, status) 
                VALUES (?, ?, ?, ?, ?, ?, 'pending')
            ");
            $stmt->execute([
                $staff['id'], 
                $leave_type['id'], 
                '2025-11-01', 
                '2025-11-03', 
                3, 
                'Test leave for direct approval test'
            ]);
            
            $leave_id = $pdo->lastInsertId();
            echo "<p style='color: green;'>Test leave application created with ID: $leave_id</p>";
        }
    } else {
        $leave_id = $pending_leave['id'];
        echo "<p>Found pending leave ID: $leave_id for {$pending_leave['first_name']} {$pending_leave['last_name']}</p>";
    }
    
    if (isset($leave_id)) {
        echo "<h3>Testing Direct Approval</h3>";
        
        // Test direct approval
        $stmt = $pdo->prepare("
            UPDATE leave_applications 
            SET status = 'approved', approved_by = ?, approved_date = NOW() 
            WHERE id = ?
        ");
        $result = $stmt->execute([1, $leave_id]); // User ID 1 (admin)
        $rows_affected = $stmt->rowCount();
        
        echo "<p>Direct SQL Update Result: " . ($result ? 'SUCCESS' : 'FAILED') . "</p>";
        echo "<p>Rows Affected: $rows_affected</p>";
        
        // Check the result
        $stmt = $pdo->prepare("SELECT status, approved_by, approved_date FROM leave_applications WHERE id = ?");
        $stmt->execute([$leave_id]);
        $updated_leave = $stmt->fetch();
        
        if ($updated_leave) {
            echo "<p><strong>Updated Status:</strong> {$updated_leave['status']}</p>";
            echo "<p><strong>Approved By:</strong> {$updated_leave['approved_by']}</p>";
            echo "<p><strong>Approved Date:</strong> {$updated_leave['approved_date']}</p>";
        }
        
        // Now test the POST simulation
        echo "<h3>Testing POST Simulation</h3>";
        
        // Reset to pending first
        $stmt = $pdo->prepare("UPDATE leave_applications SET status = 'pending', approved_by = NULL, approved_date = NULL WHERE id = ?");
        $stmt->execute([$leave_id]);
        echo "<p>Reset leave to pending status</p>";
        
        // Simulate the POST request
        $_POST['action'] = 'approve';
        $_POST['leave_id'] = $leave_id;
        
        echo "<p>Simulating POST data: action='approve', leave_id='$leave_id'</p>";
        
        // Execute the approval logic
        if (isset($_POST['action']) && ($_POST['action'] === 'approve' || $_POST['action'] === 'reject')) {
            $leave_id_post = intval($_POST['leave_id']);
            $status = $_POST['action'] === 'approve' ? 'approved' : 'rejected';
            
            echo "<p>Processing: Leave ID = $leave_id_post, Status = $status</p>";
            
            // Get leave application details first
            $stmt = $pdo->prepare("
                SELECT staff_id, leave_type_id, days_requested, status 
                FROM leave_applications 
                WHERE id = ?
            ");
            $stmt->execute([$leave_id_post]);
            $leave_app = $stmt->fetch();
            
            if ($leave_app) {
                echo "<p>Found leave app with current status: {$leave_app['status']}</p>";
                
                // Update leave application status
                $stmt = $pdo->prepare("
                    UPDATE leave_applications 
                    SET status = ?, approved_by = ?, approved_date = NOW() 
                    WHERE id = ?
                ");
                $result = $stmt->execute([$status, $_SESSION['user_id'], $leave_id_post]);
                $rows_affected = $stmt->rowCount();
                
                echo "<p>POST Simulation Result: " . ($result ? 'SUCCESS' : 'FAILED') . "</p>";
                echo "<p>Rows Affected: $rows_affected</p>";
                
                // Verify
                $stmt = $pdo->prepare("SELECT status, approved_by, approved_date FROM leave_applications WHERE id = ?");
                $stmt->execute([$leave_id_post]);
                $final_leave = $stmt->fetch();
                
                if ($final_leave) {
                    echo "<p><strong>Final Status:</strong> {$final_leave['status']}</p>";
                    echo "<p><strong>Final Approved By:</strong> {$final_leave['approved_by']}</p>";
                    echo "<p><strong>Final Approved Date:</strong> {$final_leave['approved_date']}</p>";
                    
                    if ($final_leave['status'] === 'approved') {
                        echo "<p style='color: green; font-weight: bold;'>✓ APPROVAL TEST SUCCESSFUL!</p>";
                    } else {
                        echo "<p style='color: red; font-weight: bold;'>✗ APPROVAL TEST FAILED!</p>";
                    }
                }
            } else {
                echo "<p style='color: red;'>Leave application not found in POST simulation</p>";
            }
        } else {
            echo "<p style='color: red;'>POST condition not met</p>";
        }
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Database error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='leave.php'>Go to Leave Management</a></p>";
?>