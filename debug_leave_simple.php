<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/auth.php';
requireLogin();

echo "<!DOCTYPE html><html><head><title>Leave Debug</title>";
echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">';
echo "</head><body><div class='container mt-4'>";

echo "<h2>Leave Approval Debug Page</h2>";

// Show current user info
echo "<p><strong>Current User:</strong> {$_SESSION['username']} (Role: {$_SESSION['role']})</p>";

// Handle approval/rejection
if ($_POST) {
    echo "<div class='alert alert-info'>";
    echo "<h4>POST Data Received:</h4>";
    echo "<pre>" . print_r($_POST, true) . "</pre>";
    echo "</div>";
    
    if (isset($_POST['action']) && isset($_POST['leave_id'])) {
        $leave_id = intval($_POST['leave_id']);
        $action = $_POST['action'];
        $status = $action === 'approve' ? 'approved' : 'rejected';
        
        echo "<div class='alert alert-warning'>";
        echo "<p><strong>Processing:</strong> Leave ID = $leave_id, Action = $action, New Status = $status</p>";
        echo "</div>";
        
        try {
            // Get current leave details
            $stmt = $pdo->prepare("SELECT * FROM leave_applications WHERE id = ?");
            $stmt->execute([$leave_id]);
            $leave_before = $stmt->fetch();
            
            if ($leave_before) {
                echo "<div class='alert alert-info'>";
                echo "<h5>Leave Before Update:</h5>";
                echo "<p>Status: {$leave_before['status']}</p>";
                echo "<p>Approved By: " . ($leave_before['approved_by'] ?? 'NULL') . "</p>";
                echo "<p>Approved Date: " . ($leave_before['approved_date'] ?? 'NULL') . "</p>";
                echo "</div>";
                
                // Perform update
                $stmt = $pdo->prepare("
                    UPDATE leave_applications 
                    SET status = ?, approved_by = ?, approved_date = NOW() 
                    WHERE id = ?
                ");
                $result = $stmt->execute([$status, $_SESSION['user_id'], $leave_id]);
                $rows_affected = $stmt->rowCount();
                
                echo "<div class='alert alert-" . ($result && $rows_affected > 0 ? 'success' : 'danger') . "'>";
                echo "<p><strong>Update Result:</strong> " . ($result ? 'SUCCESS' : 'FAILED') . "</p>";
                echo "<p><strong>Rows Affected:</strong> $rows_affected</p>";
                echo "</div>";
                
                // Get updated leave details
                $stmt = $pdo->prepare("SELECT * FROM leave_applications WHERE id = ?");
                $stmt->execute([$leave_id]);
                $leave_after = $stmt->fetch();
                
                if ($leave_after) {
                    echo "<div class='alert alert-success'>";
                    echo "<h5>Leave After Update:</h5>";
                    echo "<p>Status: {$leave_after['status']}</p>";
                    echo "<p>Approved By: " . ($leave_after['approved_by'] ?? 'NULL') . "</p>";
                    echo "<p>Approved Date: " . ($leave_after['approved_date'] ?? 'NULL') . "</p>";
                    echo "</div>";
                }
            } else {
                echo "<div class='alert alert-danger'>Leave application not found!</div>";
            }
            
        } catch (PDOException $e) {
            echo "<div class='alert alert-danger'>Database error: " . $e->getMessage() . "</div>";
        }
    } else {
        echo "<div class='alert alert-warning'>Missing action or leave_id in POST data</div>";
    }
}

// Show pending leave applications
try {
    $stmt = $pdo->query("
        SELECT la.*, s.first_name, s.last_name, s.employee_id, lt.type_name 
        FROM leave_applications la 
        JOIN staff s ON la.staff_id = s.id 
        JOIN leave_types lt ON la.leave_type_id = lt.id 
        WHERE la.status = 'pending'
        ORDER BY la.created_at DESC
    ");
    $pending_leaves = $stmt->fetchAll();
    
    echo "<h3>Pending Leave Applications</h3>";
    
    if (empty($pending_leaves)) {
        echo "<p>No pending leave applications found.</p>";
        
        // Create a test application
        echo "<form method='POST' action='create_test_leave.php' class='d-inline'>";
        echo "<button type='submit' class='btn btn-primary'>Create Test Leave Application</button>";
        echo "</form>";
    } else {
        echo "<table class='table table-striped'>";
        echo "<tr><th>ID</th><th>Employee</th><th>Leave Type</th><th>Dates</th><th>Status</th><th>Actions</th></tr>";
        
        foreach ($pending_leaves as $leave) {
            echo "<tr>";
            echo "<td>{$leave['id']}</td>";
            echo "<td>{$leave['employee_id']} - {$leave['first_name']} {$leave['last_name']}</td>";
            echo "<td>{$leave['type_name']}</td>";
            echo "<td>{$leave['start_date']} to {$leave['end_date']}</td>";
            echo "<td><span class='badge bg-warning'>{$leave['status']}</span></td>";
            echo "<td>";
            
            // Approve form
            echo "<form method='POST' class='d-inline me-1'>";
            echo "<input type='hidden' name='leave_id' value='{$leave['id']}'>";
            echo "<button type='submit' name='action' value='approve' class='btn btn-sm btn-success'>Approve</button>";
            echo "</form>";
            
            // Reject form
            echo "<form method='POST' class='d-inline'>";
            echo "<input type='hidden' name='leave_id' value='{$leave['id']}'>";
            echo "<button type='submit' name='action' value='reject' class='btn btn-sm btn-danger'>Reject</button>";
            echo "</form>";
            
            echo "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Show recent approved/rejected applications
    echo "<h3>Recent Processed Applications</h3>";
    $stmt = $pdo->query("
        SELECT la.*, s.first_name, s.last_name, s.employee_id, lt.type_name,
               u.username as approved_by_name
        FROM leave_applications la 
        JOIN staff s ON la.staff_id = s.id 
        JOIN leave_types lt ON la.leave_type_id = lt.id 
        LEFT JOIN users u ON la.approved_by = u.id
        WHERE la.status != 'pending'
        ORDER BY la.approved_date DESC 
        LIMIT 5
    ");
    $processed_leaves = $stmt->fetchAll();
    
    if (!empty($processed_leaves)) {
        echo "<table class='table table-striped'>";
        echo "<tr><th>ID</th><th>Employee</th><th>Status</th><th>Approved By</th><th>Date</th></tr>";
        
        foreach ($processed_leaves as $leave) {
            $badge_class = $leave['status'] === 'approved' ? 'bg-success' : 'bg-danger';
            echo "<tr>";
            echo "<td>{$leave['id']}</td>";
            echo "<td>{$leave['employee_id']} - {$leave['first_name']} {$leave['last_name']}</td>";
            echo "<td><span class='badge $badge_class'>{$leave['status']}</span></td>";
            echo "<td>{$leave['approved_by_name']}</td>";
            echo "<td>{$leave['approved_date']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No processed applications found.</p>";
    }
    
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>Database error: " . $e->getMessage() . "</div>";
}

echo "<hr>";
echo "<p><a href='leave.php' class='btn btn-secondary'>Back to Leave Management</a></p>";
echo "</div></body></html>";
?>