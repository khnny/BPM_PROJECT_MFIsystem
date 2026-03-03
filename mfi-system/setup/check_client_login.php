<?php
/**
 * Diagnostic: see why client login might not work.
 * Open in browser: http://localhost/mfi-system/setup/check_client_login.php
 */
require_once __DIR__ . '/../web_app/config/database.php';

$database = new Database();
$db = $database->getConnection();

$hasPasswordColumn = false;
try {
    $stmt = $db->query("SHOW COLUMNS FROM clients LIKE 'password'");
    $hasPasswordColumn = $stmt->rowCount() > 0;
} catch (Exception $e) {
    // ignore
}

$clients = [];
try {
    $cols = $hasPasswordColumn ? 'id, client_code, first_name, last_name, status, password' : 'id, client_code, first_name, last_name, status';
    $stmt = $db->query("SELECT {$cols} FROM clients ORDER BY id");
    $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$hasPasswordColumn && !empty($clients)) {
        foreach ($clients as &$c) { $c['password'] = null; }
    }
} catch (Exception $e) {
    $clients = [];
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Client login check</title>
    <style>
        body { font-family: sans-serif; max-width: 700px; margin: 20px auto; padding: 0 15px; }
        table { border-collapse: collapse; width: 100%; margin: 15px 0; }
        th, td { border: 1px solid #ccc; padding: 8px 12px; text-align: left; }
        th { background: #f0f0f0; }
        .ok { color: green; }
        .warn { color: #b8860b; }
        .err { color: #c00; }
        .btn { display: inline-block; margin: 10px 0; padding: 10px 16px; background: #4a6cf7; color: #fff; text-decoration: none; border-radius: 6px; border: none; cursor: pointer; font-size: 14px; }
        .btn:hover { background: #3d5dd9; }
        h2 { margin-top: 24px; }
        ul { margin: 8px 0; }
    </style>
</head>
<body>
    <h1>Client login diagnostic</h1>

    <h2>1. Password column</h2>
    <?php if ($hasPasswordColumn): ?>
        <p class="ok">&#10003; The <code>password</code> column exists on the <code>clients</code> table.</p>
    <?php else: ?>
        <p class="err">&#10007; The <code>password</code> column is missing. Run <strong>customer_schema.sql</strong> in phpMyAdmin first.</p>
    <?php endif; ?>

    <h2>2. Clients in database</h2>
    <?php if (empty($clients)): ?>
        <p class="warn">No clients found. Create at least one client in the <a href="../public/">office portal</a> (Clients → Add Client), then come back and set their default password.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Client code</th>
                    <th>Name</th>
                    <th>Status</th>
                    <th>Can log in?</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clients as $c): ?>
                <tr>
                    <td><?php echo (int)$c['id']; ?></td>
                    <td><strong><?php echo htmlspecialchars($c['client_code']); ?></strong></td>
                    <td><?php echo htmlspecialchars($c['first_name'] . ' ' . $c['last_name']); ?></td>
                    <td><?php echo htmlspecialchars($c['status']); ?></td>
                    <td>
                        <?php
                        $hasPwd = !empty($c['password']);
                        $active = ($c['status'] ?? '') === 'active';
                        $canLogin = $hasPwd && $active;
                        ?>
                        <?php if ($canLogin): ?>
                            <span class="ok">&#10003; Yes (code: <?php echo htmlspecialchars($c['client_code']); ?>, password: client123)</span>
                        <?php elseif (!$active): ?>
                            <span class="warn">Status is not active</span>
                        <?php else: ?>
                            <span class="err">No password set</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php
        $needPassword = array_filter($clients, function ($c) {
            return ($c['status'] ?? '') === 'active' && empty($c['password']);
        });
        if (!empty($needPassword) && $hasPasswordColumn): ?>
            <p class="warn">Some active clients have no password. Click below to set default password <strong>client123</strong> for all of them.</p>
            <a href="set_default_client_password.php" class="btn">Set default password (client123) for all clients</a>
        <?php endif; ?>
    <?php endif; ?>

    <h2>3. How to log in</h2>
    <ul>
        <li>URL: <a href="../customer/">Customer portal</a></li>
        <li>Client code: use exactly as in the table above (e.g. <strong>CLI-001</strong>)</li>
        <li>Password: <strong>client123</strong> (after you run “Set default password” above)</li>
    </ul>

    <p><a href="../customer/" class="btn">Open customer portal</a></p>
</body>
</html>
