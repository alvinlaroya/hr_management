<?php
session_start();
require_once 'includes/config.php';

try {
    // Get first active staff member
    $stmt = $pdo->query("SELECT id FROM staff WHERE status='active' LIMIT 1");
    $staff = $stmt->fetch();
    
    // Get first leave type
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
            'Test leave application created on ' . date('Y-m-d H:i:s')
        ]);
        
        $message = "Test leave application created successfully!";
    } else {
        $message = "Error: No staff or leave types found.";
    }
    
} catch (PDOException $e) {
    $message = "Database error: " . $e->getMessage();
}

// Redirect back to debug page
header("Location: debug_leave_simple.php?msg=" . urlencode($message));
exit;
?>