<?php
require_once __DIR__ . '/config.php';

if (!isClientLoggedIn()) {
    redirectCustomer('index.php');
}
if (!mustActivateAccount()) {
    redirectCustomer('dashboard.php');
}

$database = new Database();
$db = $database->getConnection();
require_once __DIR__ . '/../web_app/models/Client.php';
$clientModel = new Client($db);
$client = $clientModel->getById(getClientId());

$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    if (strlen($new_password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        $clientModel->completeActivation($client['id'], $new_password);
        if (!empty($_POST['email']) || !empty($_POST['phone']) || isset($_POST['address'])) {
            $update = [
                'id' => $client['id'],
                'first_name' => $client['first_name'],
                'last_name' => $client['last_name'],
                'email' => trim($_POST['email'] ?? '') ?: $client['email'],
                'phone' => trim($_POST['phone'] ?? '') ?: $client['phone'],
                'address' => trim($_POST['address'] ?? '') ?: $client['address'],
                'occupation' => $client['occupation'] ?? '',
                'employer' => $client['employer'] ?? '',
                'monthly_income' => $client['monthly_income'] ?? null,
                'status' => $client['status'] ?? 'active',
                'group_id' => $client['group_id'] ?? null,
                'emergency_contact_name' => $client['emergency_contact_name'] ?? null,
                'emergency_contact_phone' => $client['emergency_contact_phone'] ?? null,
                'dependents_count' => $client['dependents_count'] ?? 0,
                'photo_path' => $client['photo_path'] ?? null
            ];
            $clientModel->update($update);
        }
        $_SESSION['must_activate'] = false;
        redirectCustomer('dashboard.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activate your account - Client Portal</title>
    <link rel="icon" type="image/png" href="../public/assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../public/assets/css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-app navbar-light">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php"><img src="../public/assets/images/logo.png" alt="LenDen" class="app-logo d-inline-block align-text-top me-3" height="38"><span class="ms-1">Client Portal</span></a>
            <div class="navbar-nav ms-auto">
                <span class="nav-link"><?php echo htmlspecialchars(getClientCode()); ?></span>
                <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i>Logout</a>
            </div>
        </div>
    </nav>

    <div class="container py-5" style="max-width: 500px;">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-key me-2"></i>Set up your account</h5>
            </div>
            <div class="card-body">
                <p class="text-muted">Choose a password and optionally update your profile. You will use your client code and this password to log in from now on. You can update your profile anytime from <strong>Profile</strong> in the portal menu.</p>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <form method="post" action="">
                    <div class="mb-3">
                        <label class="form-label">New password *</label>
                        <div class="input-group">
                            <input type="password" name="new_password" class="form-control" required minlength="6" placeholder="At least 6 characters">
                            <button type="button" class="btn btn-outline-secondary" onclick="togglePassword(this)" aria-label="Show password" title="Show password"><i class="fas fa-eye"></i></button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm password *</label>
                        <div class="input-group">
                            <input type="password" name="confirm_password" class="form-control" required minlength="6" placeholder="Same as above">
                            <button type="button" class="btn btn-outline-secondary" onclick="togglePassword(this)" aria-label="Show password" title="Show password"><i class="fas fa-eye"></i></button>
                        </div>
                    </div>
                    <hr class="my-3">
                    <h6 class="mb-2">Profile (optional)</h6>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($client['email'] ?? ''); ?>" placeholder="your@email.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($client['phone'] ?? ''); ?>" placeholder="Phone number">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="2" placeholder="Full address"><?php echo htmlspecialchars($client['address'] ?? ''); ?></textarea>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-check me-2"></i>Activate account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script src="../public/assets/js/password-toggle.js"></script>
</body>
</html>
