<?php
// Test script for leave approval functionality
require_once 'includes/config.php';

echo "<h2>Leave Approval Test</h2>";

try {
    // Get pending leave applications
    echo "<h3>Pending Leave Applications:</h3>";
    $stmt = $pdo->query("
        SELECT la.*, s.first_name, s.last_name, s.employee_id, lt.type_name 
        FROM leave_applications la 
        JOIN staff s ON la.staff_id = s.id 
        JOIN leave_types lt ON la.leave_type_id = lt.id 
        WHERE la.status = 'pending'
        ORDER BY la.created_at DESC
    ");
    $pending = $stmt->fetchAll();
    
    if (empty($pending)) {
        echo "<p>No pending leave applications found.</p>";
        
        // Create a test application if none exist
        echo "<h3>Creating Test Leave Application...</h3>";
        
        // Get first active staff member
        $stmt = $pdo->query("SELECT id FROM staff WHERE status='active' LIMIT 1");
        $staff = $stmt->fetch();
        
        // Get first leave type
        $stmt = $pdo->query("SELECT id FROM leave_types LIMIT 1");
        $leave_type = $stmt->fetch();
        
        if ($staff && $leave_type) {
            $stmt = $pdo->prepare("
                INSERT INTO leave_applications (staff_id, leave_type_id, start_date, end_date, days_requested, reason) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $staff['id'], 
                $leave_type['id'], 
                '2025-11-01', 
                '2025-11-03', 
                3, 
                'Test leave application for approval testing'
            ]);
            
            echo "<p style='color: green;'>Test leave application created successfully!</p>";
            
            // Re-fetch pending applications
            $stmt = $pdo->query("
                SELECT la.*, s.first_name, s.last_name, s.employee_id, lt.type_name 
                FROM leave_applications la 
                JOIN staff s ON la.staff_id = s.id 
                JOIN leave_types lt ON la.leave_type_id = lt.id 
                WHERE la.status = 'pending'
                ORDER BY la.created_at DESC
            ");
            $pending = $stmt->fetchAll();
        }
    }
    
    if (!empty($pending)) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Employee</th><th>Leave Type</th><th>Dates</th><th>Status</th><th>Test Actions</th></tr>";
        foreach ($pending as $app) {
            echo "<tr>";
            echo "<td>{$app['id']}</td>";
            echo "<td>{$app['employee_id']} - {$app['first_name']} {$app['last_name']}</td>";
            echo "<td>{$app['type_name']}</td>";
            echo "<td>{$app['start_date']} to {$app['end_date']}</td>";
            echo "<td>{$app['status']}</td>";
            echo "<td>";
            echo "<form method='POST' action='test_approve.php' style='display: inline;'>";
            echo "<input type='hidden' name='leave_id' value='{$app['id']}'>";
            echo "<button type='submit' name='action' value='approve' style='background: green; color: white; border: none; padding: 5px;'>Approve</button>";
            echo "</form> ";
            echo "<form method='POST' action='test_approve.php' style='display: inline;'>";
            echo "<input type='hidden' name='leave_id' value='{$app['id']}'>";
            echo "<button type='submit' name='action' value='reject' style='background: red; color: white; border: none; padding: 5px;'>Reject</button>";
            echo "</form>";
            echo "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Show all applications with their current status
    echo "<h3>All Leave Applications (Last 10):</h3>";
    $stmt = $pdo->query("
        SELECT la.*, s.first_name, s.last_name, s.employee_id, lt.type_name,
               u.username as approved_by_name
        FROM leave_applications la 
        JOIN staff s ON la.staff_id = s.id 
        JOIN leave_types lt ON la.leave_type_id = lt.id 
        LEFT JOIN users u ON la.approved_by = u.id
        ORDER BY la.created_at DESC 
        LIMIT 10
    ");
    $all_apps = $stmt->fetchAll();
    
    if (!empty($all_apps)) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Employee</th><th>Leave Type</th><th>Dates</th><th>Status</th><th>Approved By</th><th>Created</th></tr>";
        foreach ($all_apps as $app) {
            echo "<tr>";
            echo "<td>{$app['id']}</td>";
            echo "<td>{$app['employee_id']} - {$app['first_name']} {$app['last_name']}</td>";
            echo "<td>{$app['type_name']}</td>";
            echo "<td>{$app['start_date']} to {$app['end_date']}</td>";
            echo "<td style='color: " . ($app['status'] === 'approved' ? 'green' : ($app['status'] === 'rejected' ? 'red' : 'orange')) . ";'><strong>{$app['status']}</strong></td>";
            echo "<td>{$app['approved_by_name']}</td>";
            echo "<td>{$app['created_at']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Database error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='leave.php'>Go to Leave Management</a> | <a href='dashboard.php'>Go to Dashboard</a></p>";
?>