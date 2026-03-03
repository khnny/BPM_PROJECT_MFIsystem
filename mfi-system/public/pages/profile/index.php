<?php
require_once __DIR__ . '/../../../web_app/config/config.php';
require_once __DIR__ . '/../../../web_app/models/User.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

$pageTitle = 'My Profile';
$currentPage = 'profile';

$database = new Database();
$db = $database->getConnection();
$userModel = new User($db);
$me = $userModel->getById(getUserId());
if (!$me) {
    redirect('../../dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="view-transition" content="same-origin">
    <title><?php echo $pageTitle; ?> - LenDen</title>
    <link rel="icon" type="image/png" href="../../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-app navbar-light">
        <div class="container-fluid">
            <a class="navbar-brand" href="../../dashboard.php"><img src="../../assets/images/logo.png" alt="LenDen" class="app-logo" height="38" class="d-inline-block align-text-top"></a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="#" onclick="event.preventDefault(); swalConfirm('Are you sure you want to log out?').then(function(ok){ if(ok) location.href='../../logout.php'; }); return false;"><i class="fas fa-sign-out-alt me-1"></i>Logout</a>
            </div>
        </div>
    </nav>
    <div class="container-fluid">
        <div class="row">
            <nav class="col-md-3 col-lg-2 d-md-block bg-light sidebar">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item"><a class="nav-link" href="../../dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
                        <li class="nav-item"><a class="nav-link" href="../clients/index.php"><i class="fas fa-users me-2"></i>Clients</a></li>
                        <li class="nav-item"><a class="nav-link" href="../groups/index.php"><i class="fas fa-users-cog me-2"></i>Groups</a></li>
                        <li class="nav-item"><a class="nav-link" href="../loans/index.php"><i class="fas fa-money-check-alt me-2"></i>Loans</a></li>
                        <li class="nav-item"><a class="nav-link" href="../payments/index.php"><i class="fas fa-hand-holding-usd me-2"></i>Payments</a></li>
                        <?php if (canAccessReports()): ?><li class="nav-item"><a class="nav-link" href="../reports/index.php"><i class="fas fa-chart-bar me-2"></i>Reports</a></li><?php endif; ?>
                        <?php if (canManageUsers()): ?><li class="nav-item"><a class="nav-link" href="../users/index.php"><i class="fas fa-user-cog me-2"></i>Users</a></li><?php endif; ?>
                        <li class="nav-item"><a class="nav-link active" href="index.php"><i class="fas fa-user me-2"></i>My Profile</a></li>
                    </ul>
                </div>
            </nav>
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="page-header">
                    <h1><?php echo $pageTitle; ?></h1>
                </div>

                <div id="alertMessage"></div>

                <div class="row">
                    <div class="col-lg-6">
                        <div class="card mb-4">
                            <div class="card-header"><i class="fas fa-user me-2"></i>Profile</div>
                            <div class="card-body">
                                <form id="profileForm">
                                    <input type="hidden" name="id" value="<?php echo (int)$me['id']; ?>">
                                    <input type="hidden" name="action" value="update_profile">
                                    <div class="mb-3">
                                        <label class="form-label">Username</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($me['username']); ?>" disabled>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Role</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $me['role'] ?? ''))); ?>" disabled>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Full Name *</label>
                                        <input type="text" name="full_name" class="form-control" required value="<?php echo htmlspecialchars($me['full_name'] ?? ''); ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($me['email'] ?? ''); ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Phone</label>
                                        <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($me['phone'] ?? ''); ?>">
                                    </div>
                                    <button type="submit" class="btn btn-primary">Save profile</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card mb-4">
                            <div class="card-header"><i class="fas fa-lock me-2"></i>Change password</div>
                            <div class="card-body">
                                <form id="passwordForm">
                                    <input type="hidden" name="id" value="<?php echo (int)$me['id']; ?>">
                                    <input type="hidden" name="action" value="change_password">
                                    <div class="mb-3">
                                        <label class="form-label">Current password *</label>
                                        <div class="input-group">
                                            <input type="password" name="current_password" id="current_password" class="form-control" required placeholder="Current password">
                                            <button type="button" class="btn btn-outline-secondary" onclick="togglePassword(this)" aria-label="Show password"><i class="fas fa-eye"></i></button>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">New password *</label>
                                        <div class="input-group">
                                            <input type="password" name="new_password" id="new_password" class="form-control" required minlength="6" placeholder="Min 6 characters">
                                            <button type="button" class="btn btn-outline-secondary" onclick="togglePassword(this)" aria-label="Show password"><i class="fas fa-eye"></i></button>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Confirm new password *</label>
                                        <div class="input-group">
                                            <input type="password" name="confirm_password" id="confirm_password" class="form-control" required minlength="6" placeholder="Repeat new password">
                                            <button type="button" class="btn btn-outline-secondary" onclick="togglePassword(this)" aria-label="Show password"><i class="fas fa-eye"></i></button>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-warning">Change password</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../../assets/js/popups.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="../../assets/js/password-toggle.js"></script>
    <script>
        $('#profileForm').on('submit', function(e) {
            e.preventDefault();
            var self = this;
            swalConfirm('Are you sure you want to save these profile changes?').then(function(ok) {
                if (!ok) return;
                var $btn = $(self).find('button[type=submit]').prop('disabled', true);
                $.ajax({
                    url: '../../../web_app/models/User.php',
                    type: 'POST',
                    dataType: 'json',
                    data: { action: 'update_profile', id: $('input[name=id]', self).val(), full_name: $('input[name=full_name]', self).val(), email: $('input[name=email]', self).val(), phone: $('input[name=phone]', self).val() },
                    success: function(res) {
                        if (res && res.success) swalSuccess(res.message || 'Profile updated.');
                        else swalError(res && res.message ? res.message : 'Failed.');
                    },
                    error: function() { swalError('Request failed.'); },
                    complete: function() { $btn.prop('disabled', false); }
                });
            });
        });
        $('#passwordForm').on('submit', function(e) {
            e.preventDefault();
            if ($('#new_password').val() !== $('#confirm_password').val()) {
                swalError('New passwords do not match.');
                return;
            }
            swalConfirm('Are you sure you want to change your password?').then(function(ok) {
                if (!ok) return;
                var $form = $('#passwordForm');
                var $btn = $form.find('button[type=submit]').prop('disabled', true);
                $.ajax({
                    url: '../../../web_app/models/User.php',
                    type: 'POST',
                    dataType: 'json',
                    data: { action: 'change_password', id: $form.find('input[name=id]').val(), current_password: $('#current_password').val(), new_password: $('#new_password').val(), confirm_password: $('#confirm_password').val() },
                    success: function(res) {
                        if (res && res.success) {
                            swalSuccess(res.message || 'Password changed.').then(function() { $('#passwordForm')[0].reset(); });
                        } else {
                            swalError(res && res.message ? res.message : 'Failed.');
                        }
                    },
                    error: function() { swalError('Request failed.'); },
                    complete: function() { $btn.prop('disabled', false); }
                });
            });
        });
    </script>
</body>
</html>
