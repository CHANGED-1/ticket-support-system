// Auto-dismiss alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
    
    // Confirm delete actions
    const deleteButtons = document.querySelectorAll('[data-confirm-delete]');
    deleteButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
                e.preventDefault();
            }
        });
    });
    
    // Character counter for textareas
    const textareas = document.querySelectorAll('textarea[maxlength]');
    textareas.forEach(function(textarea) {
        const maxLength = textarea.getAttribute('maxlength');
        const counter = document.createElement('small');
        counter.className = 'form-text text-muted';
        counter.textContent = `0 / ${maxLength} characters`;
        textarea.parentNode.appendChild(counter);
        
        textarea.addEventListener('input', function() {
            const currentLength = this.value.length;
            counter.textContent = `${currentLength} / ${maxLength} characters`;
            
            if (currentLength > maxLength * 0.9) {
                counter.classList.add('text-warning');
            } else {
                counter.classList.remove('text-warning');
            }
        });
    });
    
    // Form validation feedback
    const forms = document.querySelectorAll('.needs-validation');
    forms.forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
    
    // Tooltip initialization
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});

// Ticket table row click
function goToTicket(ticketId) {
    window.location.href = 'view.php?id=' + ticketId;
}

// File upload preview
function previewFile(input) {
    const file = input.files[0];
    const preview = document.getElementById('file-preview');
    
    if (file) {
        const fileName = file.name;
        const fileSize = (file.size / 1024).toFixed(2); // Convert to KB
        preview.innerHTML = `
            <div class="alert alert-info">
                <i class="bi bi-file-earmark"></i> ${fileName} (${fileSize} KB)
            </div>
        `;
    }
}

// Search functionality
let searchTimeout;
function searchTickets(input) {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(function() {
        const searchTerm = input.value;
        if (searchTerm.length >= 3 || searchTerm.length === 0) {
            window.location.href = 'list.php?search=' + encodeURIComponent(searchTerm);
        }
    }, 500);
}