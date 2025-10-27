-- Initialize Leave Balances for HR Management System
-- Run this after importing the main database.sql file

-- This will create leave balance records for all active staff members
-- for the current year with proper initial values

INSERT IGNORE INTO leave_balances (staff_id, leave_type_id, year, total_days, used_days, remaining_days)
SELECT 
    s.id as staff_id,
    lt.id as leave_type_id,
    YEAR(NOW()) as year,
    lt.days_allowed as total_days,
    0 as used_days,
    lt.days_allowed as remaining_days
FROM staff s 
CROSS JOIN leave_types lt 
WHERE s.status = 'active';

-- Update any existing records to ensure they have correct total_days
UPDATE leave_balances lb
JOIN leave_types lt ON lb.leave_type_id = lt.id
SET lb.total_days = lt.days_allowed,
    lb.remaining_days = lt.days_allowed - lb.used_days
WHERE lb.year = YEAR(NOW());

-- Show the initialized balances
SELECT 
    s.employee_id,
    s.first_name,
    s.last_name,
    lt.type_name,
    lb.total_days,
    lb.used_days,
    lb.remaining_days
FROM leave_balances lb
JOIN staff s ON lb.staff_id = s.id
JOIN leave_types lt ON lb.leave_type_id = lt.id
WHERE lb.year = YEAR(NOW())
ORDER BY s.employee_id, lt.type_name;