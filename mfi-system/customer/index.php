<?php
require_once __DIR__ . '/config.php';

if (isClientLoggedIn()) {
    if (mustActivateAccount()) {
        redirectCustomer('activate.php');
    }
    redirectCustomer('dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $client_code = trim($_POST['client_code'] ?? '');
    $client_code = strtoupper($client_code); // e.g. cli-001 → CLI-001
    $password = $_POST['password'] ?? '';
    if (empty($client_code) || empty($password)) {
        $error = 'Please enter your client code and password.';
    } else {
        $database = new Database();
        $db = $database->getConnection();
        require_once __DIR__ . '/../web_app/models/Client.php';
        $clientModel = new Client($db);
        $client = $clientModel->getByCode($client_code);

        if (!$client) {
            $looksLikeStaff = (bool) preg_match('/^[a-z]+$/i', $client_code);
            $staffLoginUrl = rtrim(APP_URL, '/') . '/public/';
            if ($looksLikeStaff) {
                $error = 'That code wasn\'t found. This is the <strong>client portal</strong>—use the client code you were given (e.g. CLI-001). Staff? <a href="' . htmlspecialchars($staffLoginUrl) . '">Sign in here</a>.';
            } else {
                $error = 'Client code not found. Please check your code (e.g. CLI-001) or contact the office.';
            }
        } elseif (($client['status'] ?? '') !== 'active') {
            $error = 'Your account is not active. Contact the office.';
        } elseif (empty($client['password'])) {
            $setPwdUrl = rtrim(APP_URL, '/') . '/setup/set_default_client_password.php';
            $error = 'No password set for your account. <a href="' . htmlspecialchars($setPwdUrl) . '" target="_blank">Click here to set default password (client123) for all clients</a>, then try again. Or ask the office to do this.';
        } elseif (!password_verify($password, $client['password'])) {
            $error = 'Wrong password. Use the activation key you received, or your own password if you already activated.';
        } else {
            $_SESSION['client_id'] = $client['id'];
            $_SESSION['client_code'] = $client['client_code'];
            $_SESSION['client_first_name'] = $client['first_name'];
            $_SESSION['client_last_name'] = $client['last_name'];
            $_SESSION['must_activate'] = !empty($client['must_change_password']);
            if (!empty($client['must_change_password'])) {
                redirectCustomer('activate.php');
            } else {
                redirectCustomer('dashboard.php');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client sign in - LenDen</title>
    <link rel="icon" type="image/png" href="../public/assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../public/assets/css/style.css">
</head>
<body>
    <div class="login-wrap">
        <div class="login-wrap-graphic" aria-hidden="true"></div>
        <div class="login-card">
            <div class="login-card-inner">
                <div class="login-brand-wrap">
                    <img src="../public/assets/images/logo.png" alt="LenDen" class="login-brand-logo">
                </div>
                <h1 class="login-title">Client Portal</h1>
                <p class="login-subtitle">LenDen – Loans &amp; Payments. Enter your client code and password to sign in.</p>
                <?php if ($error): ?>
                    <div class="alert alert-danger rounded-3 border-0 mb-3"><?php echo $error; ?></div>
                <?php endif; ?>
                <form method="post" action="" class="login-form">
                    <div class="mb-3">
                        <label class="form-label" for="client_code">Client code</label>
                        <input type="text" class="form-control login-input" id="client_code" name="client_code" required autofocus placeholder="e.g. CLI-001" value="<?php echo htmlspecialchars($_POST['client_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label mb-0" for="password">Password</label>
                            <a href="<?php echo rtrim(APP_URL, '/'); ?>/public/" class="login-link small">Staff login</a>
                        </div>
                        <div class="input-group login-input-wrap">
                            <input type="password" class="form-control login-input" id="password" name="password" required placeholder="Enter your password">
                            <button type="button" class="btn btn-outline-secondary" onclick="togglePassword(this)" aria-label="Show password"><i class="fas fa-eye"></i></button>
                        </div>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-login"><i class="fas fa-arrow-right me-2"></i>Sign in</button>
                    </div>
                </form>
                <p class="login-footer-hint text-muted small mb-0">
                    New here? <a href="register.php" class="login-link">Register for client access</a>. Existing clients: use the activation key given by the office.<br>
                    Staff? <a href="<?php echo rtrim(APP_URL, '/'); ?>/public/" class="login-link">Office portal</a>
                </p>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../public/assets/js/password-toggle.js"></script>
</body>
</html>
