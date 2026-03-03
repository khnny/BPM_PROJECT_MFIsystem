<?php
/**
 * Inserts a dummy client (CLI-001) with password "client123" so you can test the customer portal.
 * Run customer_schema.sql first if you haven't (adds password column to clients).
 * Open in browser: http://localhost/mfi-system/setup/insert_dummy_client.php
 */

define('DUMMY_PASSWORD', 'client123');

require_once __DIR__ . '/../web_app/config/database.php';

$database = new Database();
$db = $database->getConnection();

// Check password column exists
$stmt = $db->query("SHOW COLUMNS FROM clients LIKE 'password'");
if ($stmt->rowCount() === 0) {
    header('Content-Type: text/html; charset=utf-8');
    die('<!DOCTYPE html><html><body><p><strong>Run customer_schema.sql</strong> in phpMyAdmin first to add the password column, then open this page again.</p><p><a href="../customer/">Customer portal</a></p></body></html>');
}

// Check if CLI-001 already exists
$stmt = $db->prepare("SELECT id FROM clients WHERE client_code = 'CLI-001' LIMIT 1");
$stmt->execute();
$existing = $stmt->fetch();

if ($existing) {
    $hash = password_hash(DUMMY_PASSWORD, PASSWORD_BCRYPT);
    $stmt = $db->prepare("UPDATE clients SET password = :pwd, status = 'active' WHERE client_code = 'CLI-001'");
    $stmt->execute([':pwd' => $hash]);
    $msg = 'Client <strong>CLI-001</strong> already existed. Password has been set to <strong>' . DUMMY_PASSWORD . '</strong>. You can log in now.';
} else {
    $stmt = $db->prepare("INSERT INTO clients (client_code, first_name, last_name, phone, email, status) VALUES ('CLI-001', 'Dummy', 'Client', '09000000000', 'client@example.com', 'active')");
    $stmt->execute();
    $id = $db->lastInsertId();
    $hash = password_hash(DUMMY_PASSWORD, PASSWORD_BCRYPT);
    $stmt = $db->prepare("UPDATE clients SET password = :pwd WHERE id = :id");
    $stmt->execute([':pwd' => $hash, ':id' => $id]);
    $msg = 'Dummy client <strong>CLI-001</strong> created with password <strong>' . DUMMY_PASSWORD . '</strong>. You can log in at the customer portal.';
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Dummy client created</title>
</head>
<body>
    <p><?php echo $msg; ?></p>
    <p><strong>Log in at:</strong> <a href="../customer/">Customer portal</a></p>
    <p>Use client code <strong>CLI-001</strong> and password <strong><?php echo htmlspecialchars(DUMMY_PASSWORD); ?></strong>.</p>
</body>
</html>
