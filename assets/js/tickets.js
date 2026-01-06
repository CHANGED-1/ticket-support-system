/**
 * Ticket-specific JavaScript functionality
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // Initialize tooltips
    initializeTooltips();
    
    // Auto-save draft functionality
    initializeAutoSave();
    
    // Confirmation dialogs
    initializeConfirmations();
    
    // Dynamic form validation
    initializeDynamicValidation();
});

/**
 * Initialize Bootstrap tooltips
 */
function initializeTooltips() {
    const tooltipTriggerList = [].slice.call(
        document.querySelectorAll('[data-bs-toggle="tooltip"]')
    );
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

/**
 * Auto-save draft for ticket creation
 */
function initializeAutoSave() {
    const form = document.querySelector('form[action*="create.php"]');
    if (!form) return;
    
    const fields = ['subject', 'description', 'category_id', 'priority'];
    const STORAGE_KEY = 'ticket_draft';
    
    // Load draft on page load
    loadDraft();
    
    // Save draft every 30 seconds
    setInterval(saveDraft, 30000);
    
    // Save draft on input change
    fields.forEach(fieldName => {
        const field = form.querySelector(`[name="${fieldName}"]`);
        if (field) {
            field.addEventListener('change', saveDraft);
            field.addEventListener('input', debounce(saveDraft, 1000));
        }
    });
    
    function saveDraft() {
        const draft = {};
        fields.forEach(fieldName => {
            const field = form.querySelector(`[name="${fieldName}"]`);
            if (field) {
                draft[fieldName] = field.value;
            }
        });
        
        if (draft.subject || draft.description) {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(draft));
            showAutoSaveIndicator();
        }
    }
    
    function loadDraft() {
        const draftData = localStorage.getItem(STORAGE_KEY);
        if (!draftData) return;
        
        try {
            const draft = JSON.parse(draftData);
            let hasContent = false;
            
            fields.forEach(fieldName => {
                if (draft[fieldName]) {
                    const field = form.querySelector(`[name="${fieldName}"]`);
                    if (field && !field.value) {
                        field.value = draft[fieldName];
                        hasContent = true;
                    }
                }
            });
            
            if (hasContent) {
                showDraftLoadedNotification();
            }
        } catch (e) {
            console.error('Error loading draft:', e);
        }
    }
    
    function showAutoSaveIndicator() {
        let indicator = document.getElementById('autosave-indicator');
        if (!indicator) {
            indicator = document.createElement('div');
            indicator.id = 'autosave-indicator';
            indicator.className = 'alert alert-success alert-dismissible fade show position-fixed';
            indicator.style.cssText = 'bottom: 20px; right: 20px; z-index: 9999; min-width: 200px;';
            document.body.appendChild(indicator);
        }
        
        indicator.innerHTML = `
            <i class="bi bi-check-circle"></i> Draft saved
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        indicator.classList.add('show');
        
        setTimeout(() => {
            indicator.classList.remove('show');
        }, 2000);
    }
    
    function showDraftLoadedNotification() {
        const notification = document.createElement('div');
        notification.className = 'alert alert-info alert-dismissible fade show';
        notification.innerHTML = `
            <i class="bi bi-info-circle"></i> 
            Draft loaded from previous session.
            <button type="button" class="btn btn-sm btn-outline-danger ms-3" onclick="clearDraft()">
                Clear Draft
            </button>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        const firstCard = document.querySelector('.card');
        if (firstCard) {
            firstCard.parentNode.insertBefore(notification, firstCard);
        }
    }
    
    // Clear draft function
    window.clearDraft = function() {
        localStorage.removeItem(STORAGE_KEY);
        fields.forEach(fieldName => {
            const field = form.querySelector(`[name="${fieldName}"]`);
            if (field) {
                field.value = '';
            }
        });
        location.reload();
    };
    
    // Clear draft on successful submit
    form.addEventListener('submit', function() {
        localStorage.removeItem(STORAGE_KEY);
    });
}

/**
 * Debounce function
 */
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

/**
 * Initialize confirmation dialogs
 */
function initializeConfirmations() {
    // Status change confirmation
    const statusSelects = document.querySelectorAll('select[name="status"]');
    statusSelects.forEach(select => {
        select.addEventListener('change', function(e) {
            const newStatus = this.value;
            const form = this.closest('form');
            
            if (newStatus === 'closed') {
                if (!confirm('Are you sure you want to close this ticket? This action should only be taken when the issue is completely resolved.')) {
                    e.preventDefault();
                    this.value = this.getAttribute('data-original-value') || '';
                    return false;
                }
            }
        });
        
        // Store original value
        select.setAttribute('data-original-value', select.value);
    });
}

/**
 * Initialize dynamic form validation
 */
function initializeDynamicValidation() {
    const forms = document.querySelectorAll('.needs-validation');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
                
                // Focus on first invalid field
                const firstInvalid = form.querySelector(':invalid');
                if (firstInvalid) {
                    firstInvalid.focus();
                    
                    // Scroll to field
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
            
            form.classList.add('was-validated');
        }, false);
    });
}

/**
 * Filter tickets in real-time
 */
function filterTickets(input) {
    const filter = input.value.toLowerCase();
    const table = document.querySelector('table tbody');
    const rows = table.getElementsByTagName('tr');
    
    for (let i = 0; i < rows.length; i++) {
        const row = rows[i];
        const text = row.textContent || row.innerText;
        
        if (text.toLowerCase().indexOf(filter) > -1) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    }
}

/**
 * Export table to CSV
 */
function exportTableToCSV(filename) {
    const table = document.querySelector('table');
    const rows = table.querySelectorAll('tr');
    const csv = [];
    
    for (let i = 0; i < rows.length; i++) {
        const row = [], cols = rows[i].querySelectorAll('td, th');
        
        for (let j = 0; j < cols.length - 1; j++) { // Skip last column (actions)
            let data = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, '').replace(/(\s\s)/gm, ' ');
            data = data.replace(/"/g, '""');
            row.push('"' + data + '"');
        }
        
        csv.push(row.join(','));
    }
    
    // Download CSV
    const csvFile = new Blob([csv.join('\n')], { type: 'text/csv' });
    const downloadLink = document.createElement('a');
    downloadLink.download = filename;
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = 'none';
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}

/**
 * Refresh ticket status badge
 */
function refreshTicketStatus(ticketId) {
    // This would typically make an AJAX call to get updated status
    // For now, just reload the page
    location.reload();
}

/**
 * Show loading indicator
 */
function showLoading(message = 'Loading...') {
    const overlay = document.createElement('div');
    overlay.id = 'loading-overlay';
    overlay.className = 'position-fixed top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center';
    overlay.style.cssText = 'background: rgba(0,0,0,0.5); z-index: 9999;';
    overlay.innerHTML = `
        <div class="text-center text-white">
            <div class="spinner-border" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <div class="mt-2">${message}</div>
        </div>
    `;
    document.body.appendChild(overlay);
}

/**
 * Hide loading indicator
 */
function hideLoading() {
    const overlay = document.getElementById('loading-overlay');
    if (overlay) {
        overlay.remove();
    }
}