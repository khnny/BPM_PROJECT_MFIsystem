<?php
/**
 * Sets a default password for all clients who don't have one yet.
 * Default password: client123
 * Run once from command line: php set_default_client_password.php
 * Or open in browser: http://localhost/mfi-system/setup/set_default_client_password.php
 */

define('DEFAULT_CLIENT_PASSWORD', 'client123');

require_once __DIR__ . '/../web_app/config/database.php';

$database = new Database();
$db = $database->getConnection();

// Check if password column exists
$stmt = $db->query("SHOW COLUMNS FROM clients LIKE 'password'");
if ($stmt->rowCount() === 0) {
    die("Error: Run customer_schema.sql first to add the 'password' column to the clients table.\n");
}

$hash = password_hash(DEFAULT_CLIENT_PASSWORD, PASSWORD_BCRYPT);
$stmt = $db->prepare("UPDATE clients SET password = :pwd WHERE (password IS NULL OR password = '') AND status = 'active'");
$stmt->execute([':pwd' => $hash]);
$count = $stmt->rowCount();

if (php_sapi_name() === 'cli') {
    echo "Done. Set default password for {$count} client(s).\n";
    echo "Default client password: " . DEFAULT_CLIENT_PASSWORD . "\n";
    echo "Clients can log in at: http://localhost/mfi-system/customer/ using their client code and this password.\n";
} else {
    header('Content-Type: text/html; charset=utf-8');
    echo "<!DOCTYPE html><html><head><title>Set default client password</title></head><body>";
    echo "<p>Done. Set default password for <strong>{$count}</strong> client(s).</p>";
    echo "<p>Default client password: <strong>" . htmlspecialchars(DEFAULT_CLIENT_PASSWORD) . "</strong></p>";
    echo "<p>Clients can log in at <a href=\"../customer/\">Customer portal</a> using their <strong>client code</strong> (e.g. CLI-001) and this password.</p>";
    echo "<p><a href=\"../customer/\">Go to customer portal</a></p>";
    echo "</body></html>";
}
