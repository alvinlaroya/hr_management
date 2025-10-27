<?php
// Enable error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'hr_management');
define('DB_USER', 'root');
define('DB_PASS', '');

// Create PDO connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Helper functions
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function formatCurrency($amount) {
    return '₱' . number_format($amount, 2);
}

function calculateTax($grossSalary) {
    // Philippine tax calculation (simplified)
    if ($grossSalary <= 20833) {
        return 0;
    } elseif ($grossSalary <= 33333) {
        return ($grossSalary - 20833) * 0.20;
    } elseif ($grossSalary <= 66667) {
        return 2500 + (($grossSalary - 33333) * 0.25);
    } elseif ($grossSalary <= 166667) {
        return 10833 + (($grossSalary - 66667) * 0.30);
    } elseif ($grossSalary <= 666667) {
        return 40833 + (($grossSalary - 166667) * 0.32);
    } else {
        return 200833 + (($grossSalary - 666667) * 0.35);
    }
}

function calculateSSS($grossSalary) {
    // SSS contribution (simplified - employee share)
    if ($grossSalary <= 3250) return 135;
    if ($grossSalary <= 3750) return 157.50;
    if ($grossSalary <= 4250) return 180;
    if ($grossSalary <= 4750) return 202.50;
    if ($grossSalary <= 5250) return 225;
    if ($grossSalary <= 5750) return 247.50;
    if ($grossSalary <= 6250) return 270;
    if ($grossSalary <= 6750) return 292.50;
    if ($grossSalary <= 7250) return 315;
    if ($grossSalary <= 7750) return 337.50;
    if ($grossSalary <= 8250) return 360;
    if ($grossSalary <= 8750) return 382.50;
    if ($grossSalary <= 9250) return 405;
    if ($grossSalary <= 9750) return 427.50;
    if ($grossSalary <= 10250) return 450;
    if ($grossSalary <= 10750) return 472.50;
    if ($grossSalary <= 11250) return 495;
    if ($grossSalary <= 11750) return 517.50;
    if ($grossSalary <= 12250) return 540;
    if ($grossSalary <= 12750) return 562.50;
    if ($grossSalary <= 13250) return 585;
    if ($grossSalary <= 13750) return 607.50;
    if ($grossSalary <= 14250) return 630;
    if ($grossSalary <= 14750) return 652.50;
    if ($grossSalary <= 15250) return 675;
    if ($grossSalary <= 15750) return 697.50;
    if ($grossSalary <= 16250) return 720;
    if ($grossSalary <= 16750) return 742.50;
    if ($grossSalary <= 17250) return 765;
    if ($grossSalary <= 17750) return 787.50;
    if ($grossSalary <= 18250) return 810;
    if ($grossSalary <= 18750) return 832.50;
    if ($grossSalary <= 19250) return 855;
    if ($grossSalary <= 19750) return 877.50;
    return 900; // Maximum
}

function calculatePhilHealth($grossSalary) {
    // PhilHealth contribution (employee share)
    $premium = $grossSalary * 0.0275; // 2.75% of gross salary
    if ($premium < 200) return 200; // Minimum
    if ($premium > 1750) return 1750; // Maximum
    return $premium;
}

function calculatePagibig($grossSalary) {
    // Pag-IBIG contribution (employee share)
    if ($grossSalary <= 1500) {
        return $grossSalary * 0.01; // 1%
    } else {
        return $grossSalary * 0.02; // 2%
    }
}
?>