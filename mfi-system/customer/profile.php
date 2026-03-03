<?php
require_once __DIR__ . '/config.php';
if (!isClientLoggedIn()) {
    redirectCustomer('index.php');
}
if (mustActivateAccount()) {
    redirectCustomer('activate.php');
}

$database = new Database();
$db = $database->getConnection();
require_once __DIR__ . '/../web_app/models/Client.php';
$clientModel = new Client($db);
$client = $clientModel->getById(getClientId());
if (!$client) {
    redirectCustomer('dashboard.php');
}

$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'profile';
    if ($action === 'profile') {
        $update = [
            'id' => $client['id'],
            'first_name' => trim($_POST['first_name'] ?? '') ?: $client['first_name'],
            'last_name' => trim($_POST['last_name'] ?? '') ?: $client['last_name'],
            'email' => trim($_POST['email'] ?? ''),
            'phone' => trim($_POST['phone'] ?? '') ?: $client['phone'],
            'address' => trim($_POST['address'] ?? ''),
            'occupation' => trim($_POST['occupation'] ?? ''),
            'employer' => trim($_POST['employer'] ?? ''),
            'monthly_income' => isset($_POST['monthly_income']) && $_POST['monthly_income'] !== '' ? (float)$_POST['monthly_income'] : null,
            'status' => $client['status'] ?? 'active',
            'group_id' => $client['group_id'] ?? null,
            'emergency_contact_name' => trim($_POST['emergency_contact_name'] ?? '') ?: null,
            'emergency_contact_phone' => trim($_POST['emergency_contact_phone'] ?? '') ?: null,
            'dependents_count' => isset($_POST['dependents_count']) && $_POST['dependents_count'] !== '' ? (int)$_POST['dependents_count'] : 0,
            'photo_path' => $client['photo_path'] ?? null
        ];
        if ($clientModel->update($update)) {
            $_SESSION['client_first_name'] = $update['first_name'];
            $_SESSION['client_last_name'] = $update['last_name'];
            $client = $clientModel->getById(getClientId());
            $success = 'Profile updated successfully.';
        } else {
            $error = 'Failed to update profile.';
        }
    } elseif ($action === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (empty($client['password']) || !password_verify($current, $client['password'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($new !== $confirm) {
            $error = 'New passwords do not match.';
        } elseif ($clientModel->completeActivation($client['id'], $new)) {
            $success = 'Password changed successfully.';
        } else {
            $error = 'Failed to change password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Client Portal</title>
    <link rel="icon" type="image/png" href="../public/assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../public/assets/css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-app navbar-light">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php"><img src="../public/assets/images/logo.png" alt="LenDen" class="app-logo d-inline-block align-text-top me-3" height="38"><span class="ms-1">Client Portal</span></a>
            <div class="navbar-nav">
                <a class="nav-link" href="dashboard.php">Dashboard</a>
                <a class="nav-link" href="loans.php">My Loans</a>
                <a class="nav-link" href="payments.php">Payments</a>
                <a class="nav-link active" href="profile.php">Profile</a>
            </div>
            <div class="navbar-nav ms-auto">
                <span class="nav-link"><?php echo htmlspecialchars(getClientCode()); ?></span>
                <a class="nav-link" href="#" onclick="event.preventDefault(); swalConfirm('Are you sure you want to log out?').then(function(ok){ if(ok) location.href='logout.php'; }); return false;"><i class="fas fa-sign-out-alt me-1"></i>Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <div class="page-header mb-4">
            <h1>My Profile</h1>
        </div>

        <div id="alertMessage"></div>

        <div class="row">
            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-user me-2"></i>Personal information</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                        <?php endif; ?>
                        <?php if ($error && ($_POST['action'] ?? '') === 'profile'): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>
                        <form method="post" action="" id="profileForm">
                            <input type="hidden" name="action" value="profile">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">First name</label>
                                    <input type="text" name="first_name" class="form-control" value="<?php echo htmlspecialchars($client['first_name'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Last name</label>
                                    <input type="text" name="last_name" class="form-control" value="<?php echo htmlspecialchars($client['last_name'] ?? ''); ?>" required>
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Phone</label>
                                    <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($client['phone'] ?? ''); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($client['email'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Address</label>
                                <textarea name="address" class="form-control" rows="2"><?php echo htmlspecialchars($client['address'] ?? ''); ?></textarea>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Occupation</label>
                                    <input type="text" name="occupation" class="form-control" value="<?php echo htmlspecialchars($client['occupation'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Employer</label>
                                    <input type="text" name="employer" class="form-control" value="<?php echo htmlspecialchars($client['employer'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Monthly income (PHP)</label>
                                <input type="number" name="monthly_income" class="form-control" step="0.01" value="<?php echo $client['monthly_income'] !== null ? htmlspecialchars($client['monthly_income']) : ''; ?>">
                            </div>
                            <hr class="my-3">
                            <h6 class="mb-2">Emergency contact</h6>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Name</label>
                                    <input type="text" name="emergency_contact_name" class="form-control" value="<?php echo htmlspecialchars($client['emergency_contact_name'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Phone</label>
                                    <input type="text" name="emergency_contact_phone" class="form-control" value="<?php echo htmlspecialchars($client['emergency_contact_phone'] ?? ''); ?>">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Number of dependents</label>
                                <input type="number" name="dependents_count" class="form-control" min="0" value="<?php echo (int)($client['dependents_count'] ?? 0); ?>">
                            </div>
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save profile</button>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-lock me-2"></i>Change password</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($error && ($_POST['action'] ?? '') === 'password'): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>
                        <form method="post" action="" id="passwordForm">
                            <input type="hidden" name="action" value="password">
                            <div class="mb-3">
                                <label class="form-label">Current password</label>
                                <div class="input-group">
                                    <input type="password" name="current_password" class="form-control" required>
                                    <button type="button" class="btn btn-outline-secondary" onclick="togglePassword(this)" aria-label="Show password" title="Show password"><i class="fas fa-eye"></i></button>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">New password</label>
                                <div class="input-group">
                                    <input type="password" name="new_password" class="form-control" required minlength="6">
                                    <button type="button" class="btn btn-outline-secondary" onclick="togglePassword(this)" aria-label="Show password" title="Show password"><i class="fas fa-eye"></i></button>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Confirm new password</label>
                                <div class="input-group">
                                    <input type="password" name="confirm_password" class="form-control" required minlength="6">
                                    <button type="button" class="btn btn-outline-secondary" onclick="togglePassword(this)" aria-label="Show password" title="Show password"><i class="fas fa-eye"></i></button>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-outline-primary">Change password</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card bg-light">
                    <div class="card-body text-center">
                        <p class="text-muted small mb-1">Client code</p>
                        <p class="fw-bold fs-5"><?php echo htmlspecialchars($client['client_code'] ?? ''); ?></p>
                        <p class="text-muted small mb-0">Use this code with your password to log in to the portal.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../public/assets/js/popups.js"></script>
    <script src="../public/assets/js/password-toggle.js"></script>
    <script>
        document.getElementById('profileForm').addEventListener('submit', function(e) {
            e.preventDefault();
            var form = this;
            swalConfirm('Are you sure you want to save these profile changes?').then(function(ok) { if (ok) form.submit(); });
        });
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            e.preventDefault();
            var form = this;
            swalConfirm('Are you sure you want to change your password?').then(function(ok) { if (ok) form.submit(); });
        });
    </script>
</body>
</html>
