/**
 * SweetAlert2-based popups (replaces native alert/confirm).
 * Requires: <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
 */
(function() {
    if (typeof Swal === 'undefined') {
        console.warn('popups.js: SweetAlert2 (Swal) not loaded. Add script before popups.js.');
        window.swalAlert = function(msg) { alert(msg); return Promise.resolve(); };
        window.swalConfirm = function(msg) { return Promise.resolve(confirm(msg)); };
        return;
    }

    window.swalAlert = function(msg, title, icon) {
        return Swal.fire({
            title: title || 'Notice',
            text: msg,
            icon: icon || 'info',
            confirmButtonText: 'OK'
        });
    };

    window.swalSuccess = function(msg, title) {
        return swalAlert(msg, title || 'Success', 'success');
    };

    window.swalError = function(msg, title) {
        return swalAlert(msg, title || 'Error', 'error');
    };

    /** Returns Promise<boolean>: true if confirmed, false if cancelled. */
    window.swalConfirm = function(msg, title) {
        return Swal.fire({
            title: title || 'Confirm',
            text: msg,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#0d6efd',
            cancelButtonColor: '#6c757d'
        }).then(function(r) { return !!r.isConfirmed; });
    };
})();
