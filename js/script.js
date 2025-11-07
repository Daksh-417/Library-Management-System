// Library Management System JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Auto-update status for overdue books
    updateOverdueStatus();
    
    // Form validation
    initializeFormValidation();
    
    // Search functionality
    initializeSearch();
});

function updateOverdueStatus() {
    // This would typically be handled by a cron job on the server
    // This is just a client-side demonstration
    const today = new Date();
    const dueDateElements = document.querySelectorAll('[data-due-date]');
    
    dueDateElements.forEach(element => {
        const dueDate = new Date(element.getAttribute('data-due-date'));
        if (dueDate < today && !element.classList.contains('overdue')) {
            element.classList.add('overdue');
            element.innerHTML = '<span class="badge bg-danger">Overdue</span>';
        }
    });
}

function initializeFormValidation() {
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = form.querySelectorAll('[required]');
            let valid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    valid = false;
                    field.classList.add('is-invalid');
                } else {
                    field.classList.remove('is-invalid');
                }
            });
            
            if (!valid) {
                e.preventDefault();
                showAlert('Please fill in all required fields.', 'danger');
            }
        });
    });
}

function initializeSearch() {
    const searchInputs = document.querySelectorAll('input[type="search"], input[name="search"]');
    
    searchInputs.forEach(input => {
        input.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const table = this.closest('.card').querySelector('table');
            
            if (table) {
                const rows = table.querySelectorAll('tbody tr');
                
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    if (text.includes(searchTerm)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            }
        });
    });
}

function showAlert(message, type) {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.querySelector('.container').insertBefore(alertDiv, document.querySelector('.container').firstChild);
    
    setTimeout(() => {
        alertDiv.remove();
    }, 5000);
}

// Utility function for date calculations
function calculateDueDate(borrowDate, days = 14) {
    const date = new Date(borrowDate);
    date.setDate(date.getDate() + days);
    return date.toISOString().split('T')[0];
}

// Auto-calculate due date when borrow date changes
document.addEventListener('change', function(e) {
    if (e.target.name === 'borrow_date' && e.target.closest('form').querySelector('[name="due_date"]')) {
        const dueDateField = e.target.closest('form').querySelector('[name="due_date"]');
        dueDateField.value = calculateDueDate(e.target.value);
    }
});