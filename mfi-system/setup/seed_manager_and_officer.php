<?php
/**
 * Create Manager and Loan Officer accounts (run once from browser or CLI).
 * Default passwords: manager123, officer123
 */
require_once __DIR__ . '/../web_app/config/database.php';

$database = new Database();
$db = $database->getConnection();

// Ensure role enum includes loan_officer
try {
    $db->exec("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'manager', 'loan_officer', 'clerk') DEFAULT 'loan_officer'");
} catch (Throwable $e) {
    // Ignore if already modified
}

$users = [
    ['username' => 'manager', 'password' => 'manager123', 'full_name' => 'Loan Approver', 'email' => 'manager@lenden.com', 'role' => 'manager'],
    ['username' => 'officer', 'password' => 'officer123', 'full_name' => 'Loan Officer', 'email' => 'officer@lenden.com', 'role' => 'loan_officer'],
];

foreach ($users as $u) {
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$u['username']]);
    if ($stmt->fetch()) {
        echo "User {$u['username']} already exists.\n";
        continue;
    }
    $hash = password_hash($u['password'], PASSWORD_BCRYPT);
    $stmt = $db->prepare("INSERT INTO users (username, password, full_name, email, role, status) VALUES (?, ?, ?, ?, ?, 'active')");
    $stmt->execute([$u['username'], $hash, $u['full_name'], $u['email'], $u['role']]);
    echo "Created user: {$u['username']} (role: {$u['role']}), password: {$u['password']}\n";
}

echo "Done. Manager login: manager / manager123. Loan Officer login: officer / officer123\n";
