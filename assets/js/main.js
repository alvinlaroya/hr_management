// Main JavaScript for HR Management System

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert.fade.show');
        alerts.forEach(function(alert) {
            var bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);

    // Form validation
    var forms = document.querySelectorAll('.needs-validation');
    Array.prototype.slice.call(forms).forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });

    // Confirm delete actions
    var deleteButtons = document.querySelectorAll('a[href*="delete"], button[value*="delete"]');
    deleteButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            if (!button.hasAttribute('data-confirmed')) {
                e.preventDefault();
                if (confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
                    button.setAttribute('data-confirmed', 'true');
                    button.click();
                }
            }
        });
    });

    // Loading state for forms
    var submitButtons = document.querySelectorAll('form button[type="submit"]');
    submitButtons.forEach(function(button) {
        button.closest('form').addEventListener('submit', function() {
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            button.disabled = true;
        });
    });

    // Auto-calculate dates
    initializeDateCalculators();
});

// Currency formatting function
function formatCurrency(amount) {
    return '₱' + parseFloat(amount).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

// Date calculation functions
function initializeDateCalculators() {
    // Set minimum dates to today for future date inputs
    var futureDateInputs = document.querySelectorAll('input[type="date"][data-min="today"]');
    var today = new Date().toISOString().split('T')[0];
    
    futureDateInputs.forEach(function(input) {
        input.setAttribute('min', today);
    });

    // Calculate working days between dates
    var startDateInputs = document.querySelectorAll('input[name="start_date"], input[name="pay_period_start"]');
    var endDateInputs = document.querySelectorAll('input[name="end_date"], input[name="pay_period_end"]');

    function calculateWorkingDays(start, end) {
        var startDate = new Date(start);
        var endDate = new Date(end);
        var workingDays = 0;
        
        while (startDate <= endDate) {
            var dayOfWeek = startDate.getDay();
            if (dayOfWeek !== 0 && dayOfWeek !== 6) { // Not Sunday or Saturday
                workingDays++;
            }
            startDate.setDate(startDate.getDate() + 1);
        }
        
        return workingDays;
    }
}

// Payroll calculation functions
function calculatePhilippineTax(grossSalary) {
    // Simplified Philippine tax calculation
    if (grossSalary <= 20833) return 0;
    else if (grossSalary <= 33333) return (grossSalary - 20833) * 0.20;
    else if (grossSalary <= 66667) return 2500 + ((grossSalary - 33333) * 0.25);
    else if (grossSalary <= 166667) return 10833 + ((grossSalary - 66667) * 0.30);
    else if (grossSalary <= 666667) return 40833 + ((grossSalary - 166667) * 0.32);
    else return 200833 + ((grossSalary - 666667) * 0.35);
}

function calculateSSS(grossSalary) {
    // SSS contribution brackets (employee share)
    var sssTable = [
        {min: 0, max: 3250, contribution: 135},
        {min: 3250, max: 3750, contribution: 157.50},
        {min: 3750, max: 4250, contribution: 180},
        {min: 4250, max: 4750, contribution: 202.50},
        {min: 4750, max: 5250, contribution: 225},
        // ... add more brackets as needed
    ];
    
    for (var i = 0; i < sssTable.length; i++) {
        if (grossSalary >= sssTable[i].min && grossSalary <= sssTable[i].max) {
            return sssTable[i].contribution;
        }
    }
    
    return 900; // Maximum contribution
}

function calculatePhilHealth(grossSalary) {
    var premium = grossSalary * 0.0275; // 2.75% of gross salary
    if (premium < 200) return 200; // Minimum
    if (premium > 1750) return 1750; // Maximum
    return premium;
}

function calculatePagibig(grossSalary) {
    if (grossSalary <= 1500) {
        return grossSalary * 0.01; // 1%
    } else {
        return grossSalary * 0.02; // 2%
    }
}

// Table utilities
function sortTable(table, column, direction) {
    var tbody = table.querySelector('tbody');
    var rows = Array.from(tbody.querySelectorAll('tr'));
    
    rows.sort(function(a, b) {
        var aValue = a.cells[column].textContent.trim();
        var bValue = b.cells[column].textContent.trim();
        
        // Try to parse as numbers
        var aNum = parseFloat(aValue.replace(/[^\d.-]/g, ''));
        var bNum = parseFloat(bValue.replace(/[^\d.-]/g, ''));
        
        if (!isNaN(aNum) && !isNaN(bNum)) {
            return direction === 'asc' ? aNum - bNum : bNum - aNum;
        }
        
        // Compare as strings
        return direction === 'asc' ? aValue.localeCompare(bValue) : bValue.localeCompare(aValue);
    });
    
    // Clear tbody and append sorted rows
    tbody.innerHTML = '';
    rows.forEach(function(row) {
        tbody.appendChild(row);
    });
}

// Search functionality
function initializeTableSearch(tableId, searchInputId) {
    var table = document.getElementById(tableId);
    var searchInput = document.getElementById(searchInputId);
    
    if (!table || !searchInput) return;
    
    searchInput.addEventListener('keyup', function() {
        var filter = searchInput.value.toUpperCase();
        var tbody = table.querySelector('tbody');
        var rows = tbody.querySelectorAll('tr');
        
        rows.forEach(function(row) {
            var text = row.textContent.toUpperCase();
            if (text.indexOf(filter) > -1) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });
}

// Export functions
function exportToCSV(tableId, filename) {
    var table = document.getElementById(tableId);
    var rows = table.querySelectorAll('tr');
    var csv = [];
    
    rows.forEach(function(row) {
        var cols = row.querySelectorAll('td, th');
        var rowData = [];
        
        cols.forEach(function(col) {
            rowData.push('"' + col.textContent.trim().replace(/"/g, '""') + '"');
        });
        
        csv.push(rowData.join(','));
    });
    
    var csvContent = csv.join('\n');
    var blob = new Blob([csvContent], {type: 'text/csv'});
    var url = window.URL.createObjectURL(blob);
    
    var a = document.createElement('a');
    a.setAttribute('hidden', '');
    a.setAttribute('href', url);
    a.setAttribute('download', filename || 'export.csv');
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
}

// Print functions
function printDiv(divId) {
    var content = document.getElementById(divId).innerHTML;
    var originalContent = document.body.innerHTML;
    
    document.body.innerHTML = content;
    window.print();
    document.body.innerHTML = originalContent;
}

// Notification functions
function showNotification(message, type = 'info') {
    var alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    alertDiv.style.top = '20px';
    alertDiv.style.right = '20px';
    alertDiv.style.zIndex = '9999';
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(alertDiv);
    
    setTimeout(function() {
        var bsAlert = new bootstrap.Alert(alertDiv);
        bsAlert.close();
    }, 5000);
}

// Form helpers
function clearForm(formId) {
    var form = document.getElementById(formId);
    if (form) {
        form.reset();
        form.classList.remove('was-validated');
    }
}

function validatePhoneNumber(phone) {
    var phoneRegex = /^(\+63|0)[0-9]{10}$/;
    return phoneRegex.test(phone.replace(/\s+/g, ''));
}

function validateEmail(email) {
    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}