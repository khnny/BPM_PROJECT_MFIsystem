<?php
require_once __DIR__ . '/../web_app/config/config.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in - LenDen</title>
    <link rel="icon" type="image/png" href="assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="login-wrap">
        <div class="login-wrap-graphic" aria-hidden="true"></div>
        <div class="login-card">
            <div class="login-card-inner">
                <div class="login-brand-wrap">
                    <img src="assets/images/logo.png" alt="LenDen" class="login-brand-logo">
                </div>
                <h1 class="login-title">Welcome back</h1>
                <p class="login-subtitle">Please enter your details to sign in.</p>
                <div id="alertMessage"></div>
                <form id="loginForm" class="login-form">
                    <div class="mb-3">
                        <label class="form-label" for="username">Username</label>
                        <input type="text" class="form-control login-input" id="username" name="username" required autofocus placeholder="Enter your username">
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label mb-0" for="password">Password</label>
                            <a href="<?php echo APP_URL; ?>/customer/" class="login-link small">Client portal</a>
                        </div>
                        <div class="input-group login-input-wrap">
                            <input type="password" class="form-control login-input" id="password" name="password" required placeholder="Enter your password">
                            <button type="button" class="btn btn-outline-secondary" onclick="togglePassword(this)" aria-label="Show password"><i class="fas fa-eye"></i></button>
                        </div>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="remember" name="remember">
                        <label class="form-check-label text-muted small" for="remember">Remember me</label>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-login">Sign in</button>
                    </div>
                </form>
                <p class="login-footer-hint text-muted small mb-0">
                    Staff login. <a href="<?php echo APP_URL; ?>/customer/" class="login-link">Go to Client portal</a> for loans &amp; payments.
                </p>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="assets/js/password-toggle.js"></script>
    <script>
        $(document).ready(function() {
            $('#loginForm').on('submit', function(e) {
                e.preventDefault();
                $.ajax({
                    url: '../web_app/models/User.php',
                    type: 'POST',
                    dataType: 'json',
                    data: { action: 'login', username: $('#username').val(), password: $('#password').val() },
                    success: function(response) {
                        if (response && response.success) {
                            $('#alertMessage').html('<div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>Login successful</div>');
                            setTimeout(function() { window.location.href = 'dashboard.php'; }, 1000);
                        } else {
                            $('#alertMessage').html('<div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i>' + (response && response.message ? response.message : 'Invalid username or password') + '</div>');
                        }
                    },
                    error: function(xhr) {
                        var msg = 'Login failed. ';
                        if (xhr.responseText && xhr.responseText.length < 200) msg += xhr.responseText;
                        else if (xhr.status) msg += 'Server error (' + xhr.status + ').';
                        $('#alertMessage').html('<div class="alert alert-danger">' + msg + '</div>');
                    }
                });
            });
        });
    </script>
</body>
</html>
