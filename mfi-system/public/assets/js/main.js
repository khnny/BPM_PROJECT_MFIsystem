$(document).ready(function() {
    $('[data-bs-toggle="tooltip"]').tooltip();
    
    $('.confirm-action').on('click', function(e) {
        e.preventDefault();
        var href = $(this).attr('href');
        if (typeof swalConfirm === 'function') {
            swalConfirm('Are you sure you want to perform this action?').then(function(ok) {
                if (ok && href) location.href = href;
            });
        } else if (!confirm('Are you sure you want to perform this action?')) {
            return;
        } else if (href) {
            location.href = href;
        }
    });

    $('.number-only').on('input', function() {
        this.value = this.value.replace(/[^0-9.]/g, '');
    });

    $('.phone-input').on('input', function() {
        this.value = this.value.replace(/[^0-9+\-\s]/g, '');
    });
});

function showLoading() {
    return '<div class="loading"></div>';
}

function showAlert(message, type = 'info') {
    const alertHtml = `
        <div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    return alertHtml;
}

function formatCurrency(amount) {
    return 'PHP ' + parseFloat(amount).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return false;
    
    const inputs = form.querySelectorAll('[required]');
    let isValid = true;
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.classList.add('is-invalid');
            isValid = false;
        } else {
            input.classList.remove('is-invalid');
        }
    });
    
    return isValid;
}

function clearForm(formId) {
    const form = document.getElementById(formId);
    if (form) {
        form.reset();
        form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    }
}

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

function handleAjaxError(xhr, status, error) {
    let message = 'An error occurred. Please try again.';
    
    if (xhr.responseJSON && xhr.responseJSON.message) {
        message = xhr.responseJSON.message;
    } else if (xhr.status === 401) {
        message = 'Session expired. Please login again.';
        setTimeout(() => window.location.href = 'index.php', 2000);
    } else if (xhr.status === 403) {
        message = 'You do not have permission to perform this action.';
    } else if (xhr.status === 404) {
        message = 'Resource not found.';
    }
    
    return message;
}

$(document).on('ajaxSend', function(event, xhr, settings) {
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
});

$(document).on('ajaxError', function(event, xhr, settings) {
    const message = handleAjaxError(xhr);
    if (typeof swalError === 'function') swalError(message);
    else alert(message);
});

function exportTableToCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    for (let i = 0; i < rows.length; i++) {
        const row = [], cols = rows[i].querySelectorAll('td, th');
        
        for (let j = 0; j < cols.length; j++) {
            let data = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, '').replace(/(\s\s)/gm, ' ');
            data = data.replace(/"/g, '""');
            row.push('"' + data + '"');
        }
        
        csv.push(row.join(','));
    }
    
    const csvFile = new Blob([csv.join('\n')], { type: 'text/csv' });
    const downloadLink = document.createElement('a');
    downloadLink.download = filename;
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = 'none';
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}

function printElement(elementId) {
    const element = document.getElementById(elementId);
    if (!element) return;
    
    const printWindow = window.open('', '', 'height=600,width=800');
    printWindow.document.write('<html><head><title>Print</title>');
    printWindow.document.write('<style>body{font-family:Arial,sans-serif;}table{width:100%;border-collapse:collapse;}th,td{border:1px solid #ddd;padding:8px;text-align:left;}th{background:#f2f2f2;}</style>');
    printWindow.document.write('</head><body>');
    printWindow.document.write(element.innerHTML);
    printWindow.document.write('</body></html>');
    printWindow.document.close();
    printWindow.print();
}

window.showLoading = showLoading;
window.showAlert = showAlert;
window.formatCurrency = formatCurrency;
window.validateForm = validateForm;
window.clearForm = clearForm;
window.debounce = debounce;
window.exportTableToCSV = exportTableToCSV;
window.printElement = printElement;
