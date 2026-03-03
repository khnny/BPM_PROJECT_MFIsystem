<?php
/**
 * Inserts dummy groups and dummy clients (with default password client123).
 * Run once: http://localhost/mfi-system/setup/insert_dummy_groups_and_clients.php
 * Requires: customer_schema.sql (password column on clients) and mfi_schema_v2_migration.sql (groups table).
 */
require_once __DIR__ . '/../web_app/config/database.php';

$database = new Database();
$db = $database->getConnection();

$defaultPassword = password_hash('client123', PASSWORD_BCRYPT);
$userId = 1; // admin

// 1. Insert dummy groups (ignore if already exist)
$groups = [
    ['GRP-001', 'Barangay 1 Circle', 'Solidarity group for Barangay 1'],
    ['GRP-002', 'Market Vendors Group', 'Joint liability group for market vendors'],
    ['GRP-003', 'Farmers Cooperative', 'Agricultural lending circle'],
];

foreach ($groups as $g) {
    try {
        $stmt = $db->prepare("INSERT INTO groups (group_code, group_name, description, status) VALUES (?, ?, ?, 'active')");
        $stmt->execute([$g[0], $g[1], $g[2]]);
    } catch (Throwable $e) {
        // duplicate or table missing - skip
    }
}

// Get group IDs for linking clients
$stmt = $db->query("SELECT id, group_code FROM groups WHERE status = 'active' ORDER BY id");
$groupRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
$groupByCode = [];
foreach ($groupRows as $r) { $groupByCode[$r['group_code']] = $r['id']; }

// 2. Insert dummy clients (with group_id and password)
$clients = [
    ['Juan', 'Dela Cruz', '09171234567', 'juan@example.com', 'Vendor', 'GRP-002'],
    ['Maria', 'Santos', '09181234567', 'maria@example.com', 'Farmer', 'GRP-003'],
    ['Pedro', 'Reyes', '09191234567', 'pedro@example.com', 'Driver', 'GRP-001'],
    ['Ana', 'Garcia', '09201234567', 'ana@example.com', 'Teacher', 'GRP-001'],
    ['Luis', 'Mendoza', '09211234567', 'luis@example.com', 'Tailor', null],
];

$created = 0;
foreach ($clients as $c) {
    list($first, $last, $phone, $email, $occupation, $groupCode) = $c;
    $groupId = $groupCode && isset($groupByCode[$groupCode]) ? $groupByCode[$groupCode] : null;
    try {
        $stmt = $db->prepare("SELECT id FROM clients WHERE phone = ? LIMIT 1");
        $stmt->execute([$phone]);
        if ($stmt->fetch()) continue; // already exists
    } catch (Throwable $e) { continue; }

    try {
        $stmt = $db->query("SELECT MAX(CAST(SUBSTRING(client_code, 5) AS UNSIGNED)) as n FROM clients WHERE client_code LIKE 'CLI-%'");
        $n = ($stmt->fetch()['n'] ?? 0) + 1;
        $code = 'CLI-' . str_pad($n, 3, '0', STR_PAD_LEFT);
        $stmt = $db->prepare("INSERT INTO clients (client_code, first_name, last_name, email, phone, address, occupation, status, created_by, group_id, password) VALUES (?, ?, ?, ?, ?, '', ?, 'active', ?, ?, ?)");
        $stmt->execute([$code, $first, $last, $email, $phone, $occupation, $userId, $groupId, $defaultPassword]);
        $created++;
    } catch (Throwable $e) {
        // maybe password column missing - try without
        try {
            $stmt = $db->query("SELECT MAX(CAST(SUBSTRING(client_code, 5) AS UNSIGNED)) as n FROM clients WHERE client_code LIKE 'CLI-%'");
            $n = ($stmt->fetch()['n'] ?? 0) + 1;
            $code = 'CLI-' . str_pad($n, 3, '0', STR_PAD_LEFT);
            $stmt = $db->prepare("INSERT INTO clients (client_code, first_name, last_name, email, phone, occupation, status, created_by, group_id) VALUES (?, ?, ?, ?, ?, ?, 'active', ?, ?)");
            $stmt->execute([$code, $first, $last, $email, $phone, $occupation, $userId, $groupId]);
            $created++;
        } catch (Throwable $e2) {
            // skip
        }
    }
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Dummy data inserted</title>
</head>
<body>
    <h1>Dummy data inserted</h1>
    <p><strong>Groups:</strong> <?php echo count($groups); ?> groups (GRP-001, GRP-002, GRP-003).</p>
    <p><strong>Clients:</strong> <?php echo $created; ?> new client(s) added with default password <strong>client123</strong>.</p>
    <p>Clients are linked to groups where specified. You can log in to the <a href="../customer/">customer portal</a> with any client code (e.g. CLI-001) and password <strong>client123</strong>.</p>
    <p><a href="../public/">Go to admin</a> | <a href="../public/pages/groups/index.php">Groups</a> | <a href="../public/pages/clients/index.php">Clients</a></p>
</body>
</html>
