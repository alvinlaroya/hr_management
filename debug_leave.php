<?php
// Debug script for leave management
require_once 'includes/config.php';

echo "<h2>Leave Management Debug Information</h2>";

try {
    // Check if leave types exist
    echo "<h3>Leave Types:</h3>";
    $stmt = $pdo->query("SELECT * FROM leave_types");
    $leave_types = $stmt->fetchAll();
    
    if (empty($leave_types)) {
        echo "<p style='color: red;'>No leave types found! Adding default leave types...</p>";
        
        // Insert default leave types if they don't exist
        $default_types = [
            ['Vacation Leave', 15, 'Annual vacation leave'],
            ['Sick Leave', 15, 'Medical leave for illness'],
            ['Emergency Leave', 5, 'Emergency situations'],
            ['Maternity Leave', 90, 'Maternity leave for female employees'],
            ['Paternity Leave', 7, 'Paternity leave for male employees']
        ];
        
        $stmt = $pdo->prepare("INSERT INTO leave_types (type_name, days_allowed, description) VALUES (?, ?, ?)");
        foreach ($default_types as $type) {
            $stmt->execute($type);
        }
        echo "<p style='color: green;'>Default leave types added successfully!</p>";
    } else {
        echo "<ul>";
        foreach ($leave_types as $type) {
            echo "<li>{$type['type_name']} - {$type['days_allowed']} days - {$type['description']}</li>";
        }
        echo "</ul>";
    }
    
    // Check active staff
    echo "<h3>Active Staff:</h3>";
    $stmt = $pdo->query("SELECT * FROM staff WHERE status='active'");
    $staff = $stmt->fetchAll();
    
    if (empty($staff)) {
        echo "<p style='color: red;'>No active staff found!</p>";
    } else {
        echo "<ul>";
        foreach ($staff as $member) {
            echo "<li>ID: {$member['id']} - {$member['employee_id']} - {$member['first_name']} {$member['last_name']}</li>";
        }
        echo "</ul>";
    }
    
    // Check leave balances
    echo "<h3>Leave Balances for Current Year (" . date('Y') . "):</h3>";
    $stmt = $pdo->query("
        SELECT lb.*, s.first_name, s.last_name, s.employee_id, lt.type_name 
        FROM leave_balances lb 
        JOIN staff s ON lb.staff_id = s.id 
        JOIN leave_types lt ON lb.leave_type_id = lt.id 
        WHERE lb.year = YEAR(NOW())
        ORDER BY s.first_name, lt.type_name
    ");
    $balances = $stmt->fetchAll();
    
    if (empty($balances)) {
        echo "<p style='color: orange;'>No leave balances found. Initializing...</p>";
        
        // Initialize leave balances
        $stmt = $pdo->query("
            INSERT IGNORE INTO leave_balances (staff_id, leave_type_id, year, total_days, used_days, remaining_days)
            SELECT s.id, lt.id, YEAR(NOW()), lt.days_allowed, 0, lt.days_allowed
            FROM staff s 
            CROSS JOIN leave_types lt 
            WHERE s.status = 'active'
        ");
        
        echo "<p style='color: green;'>Leave balances initialized!</p>";
        
        // Re-fetch balances
        $stmt = $pdo->query("
            SELECT lb.*, s.first_name, s.last_name, s.employee_id, lt.type_name 
            FROM leave_balances lb 
            JOIN staff s ON lb.staff_id = s.id 
            JOIN leave_types lt ON lb.leave_type_id = lt.id 
            WHERE lb.year = YEAR(NOW())
            ORDER BY s.first_name, lt.type_name
        ");
        $balances = $stmt->fetchAll();
    }
    
    if (!empty($balances)) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Employee</th><th>Leave Type</th><th>Total</th><th>Used</th><th>Remaining</th></tr>";
        foreach ($balances as $balance) {
            echo "<tr>";
            echo "<td>{$balance['employee_id']} - {$balance['first_name']} {$balance['last_name']}</td>";
            echo "<td>{$balance['type_name']}</td>";
            echo "<td>{$balance['total_days']}</td>";
            echo "<td>{$balance['used_days']}</td>";
            echo "<td>{$balance['remaining_days']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Check recent leave applications
    echo "<h3>Recent Leave Applications:</h3>";
    $stmt = $pdo->query("
        SELECT la.*, s.first_name, s.last_name, s.employee_id, lt.type_name 
        FROM leave_applications la 
        JOIN staff s ON la.staff_id = s.id 
        JOIN leave_types lt ON la.leave_type_id = lt.id 
        ORDER BY la.created_at DESC 
        LIMIT 10
    ");
    $applications = $stmt->fetchAll();
    
    if (empty($applications)) {
        echo "<p>No leave applications found.</p>";
    } else {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Employee</th><th>Leave Type</th><th>Start</th><th>End</th><th>Days</th><th>Status</th><th>Applied</th></tr>";
        foreach ($applications as $app) {
            echo "<tr>";
            echo "<td>{$app['employee_id']} - {$app['first_name']} {$app['last_name']}</td>";
            echo "<td>{$app['type_name']}</td>";
            echo "<td>{$app['start_date']}</td>";
            echo "<td>{$app['end_date']}</td>";
            echo "<td>{$app['days_requested']}</td>";
            echo "<td>{$app['status']}</td>";
            echo "<td>{$app['created_at']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<h3>Database Connection Status:</h3>";
    echo "<p style='color: green;'>✓ Database connection successful</p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Database error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='leave.php'>Go to Leave Management</a> | <a href='dashboard.php'>Go to Dashboard</a></p>";
?>
