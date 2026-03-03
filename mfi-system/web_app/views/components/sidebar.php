<div class="container-fluid">
    <div class="row">
        <?php if (!isset($authPage)): ?>
        <nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse show">
            <div class="position-sticky pt-3">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'dashboard' ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/public/dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'clients' ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/public/pages/clients/index.php">
                            <i class="fas fa-users me-2"></i>Clients
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'loans' ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/public/pages/loans/index.php">
                            <i class="fas fa-money-check-alt me-2"></i>Loans
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'payments' ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/public/pages/payments/index.php">
                            <i class="fas fa-hand-holding-usd me-2"></i>Payments
                        </a>
                    </li>
                    <?php if (canAccessReports()): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'reports' ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/public/pages/reports/index.php">
                            <i class="fas fa-chart-bar me-2"></i>Reports
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if (canManageUsers()): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'users' ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/public/pages/users/index.php">
                            <i class="fas fa-user-cog me-2"></i>Users
                        </a>
                    </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'profile' ? 'active' : ''; ?>" href="<?php echo APP_URL; ?>/public/pages/profile/index.php">
                            <i class="fas fa-user me-2"></i>My Profile
                        </a>
                    </li>
                </ul>
            </div>
        </nav>
        <?php endif; ?>
        
        <main class="<?php echo isset($authPage) ? 'col-12' : 'col-md-9 ms-sm-auto col-lg-10 px-md-4'; ?>">
