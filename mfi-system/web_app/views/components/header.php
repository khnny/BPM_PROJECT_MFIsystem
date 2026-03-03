<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="view-transition" content="same-origin">
    <base href="<?php echo rtrim(APP_URL, '/'); ?>/public/">
    <title><?php echo $pageTitle ?? 'LenDen'; ?> - LenDen</title>
    <link rel="icon" type="image/png" href="assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css?v=2">
</head>
<body class="app-wrap">
    <header class="app-topbar">
        <input type="search" class="topbar-search" placeholder="Search clients, loans..." aria-label="Search">
        <div class="topbar-actions ms-auto">
            <a href="pages/loans/index.php" class="btn btn-success btn-sm"><i class="fas fa-plus me-1"></i>Add Loan</a>
            <a href="pages/payments/index.php" class="btn btn-outline-success btn-sm">Record Payment</a>
        </div>
        <div class="topbar-user dropdown">
            <a href="#" class="text-decoration-none d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
                <div class="user-avatar"><?php echo strtoupper(substr(trim($_SESSION['full_name'] ?? 'U'), 0, 1)); ?></div>
                <div class="user-info">
                    <div class="user-name"><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?></div>
                    <div class="user-role"><?php echo ucfirst(str_replace('_', ' ', $_SESSION['role'] ?? 'Guest')); ?></div>
                </div>
                <i class="fas fa-chevron-down text-muted small"></i>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-3 p-2">
                <li><a class="dropdown-item rounded-2" href="pages/profile/index.php"><i class="fas fa-user me-2"></i>My Profile</a></li>
                <li><hr class="dropdown-divider my-2"></li>
                <li><a class="dropdown-item rounded-2 text-danger" href="#" onclick="event.preventDefault(); swalConfirm('Are you sure you want to log out?').then(function(ok){ if(ok) location.href='logout.php'; }); return false;"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
            </ul>
        </div>
    </header>

    <div class="app-body">
        <nav class="app-sidebar">
            <div class="sidebar-brand">
                <img src="assets/images/logo.png" alt="LenDen" class="brand-logo">
                <span class="brand-name">LenDen</span>
            </div>
            <div class="sidebar-section">
                <div class="sidebar-section-label">Menu</div>
                <ul class="nav flex-column">
                    <li class="nav-item"><a class="nav-link <?php echo ($currentPage ?? '') === 'dashboard' ? 'active' : ''; ?>" href="dashboard.php"><i class="fas fa-tachometer-alt"></i>Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link <?php echo ($currentPage ?? '') === 'clients' ? 'active' : ''; ?>" href="pages/clients/index.php"><i class="fas fa-users"></i>Clients</a></li>
                    <li class="nav-item"><a class="nav-link <?php echo ($currentPage ?? '') === 'groups' ? 'active' : ''; ?>" href="pages/groups/index.php"><i class="fas fa-users-cog"></i>Groups</a></li>
                    <li class="nav-item"><a class="nav-link <?php echo ($currentPage ?? '') === 'loans' ? 'active' : ''; ?>" href="pages/loans/index.php"><i class="fas fa-money-check-alt"></i>Loans</a></li>
                    <li class="nav-item"><a class="nav-link <?php echo ($currentPage ?? '') === 'payments' ? 'active' : ''; ?>" href="pages/payments/index.php"><i class="fas fa-hand-holding-usd"></i>Payments</a></li>
                    <?php if (canAccessReports()): ?><li class="nav-item"><a class="nav-link <?php echo ($currentPage ?? '') === 'reports' ? 'active' : ''; ?>" href="pages/reports/index.php"><i class="fas fa-chart-bar"></i>Reports</a></li><?php endif; ?>
                </ul>
            </div>
            <div class="sidebar-section mt-auto pt-2">
                <div class="sidebar-section-label">General</div>
                <ul class="nav flex-column">
                    <?php if (canManageUsers()): ?><li class="nav-item"><a class="nav-link <?php echo ($currentPage ?? '') === 'users' ? 'active' : ''; ?>" href="pages/users/index.php"><i class="fas fa-user-cog"></i>Users</a></li><?php endif; ?>
                    <li class="nav-item"><a class="nav-link <?php echo ($currentPage ?? '') === 'profile' ? 'active' : ''; ?>" href="pages/profile/index.php"><i class="fas fa-user"></i>My Profile</a></li>
                </ul>
            </div>
        </nav>
        <main class="app-main">
