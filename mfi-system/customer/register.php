<?php
require_once __DIR__ . '/config.php';

if (isClientLoggedIn()) {
    redirectCustomer('dashboard.php');
}

$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    if (empty($first_name) || empty($last_name) || empty($phone)) {
        $error = 'Please fill in first name, last name, and phone.';
    } elseif (empty($_FILES['id_attachment']['tmp_name']) || $_FILES['id_attachment']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Valid ID attachment is required. Please upload a valid ID document (JPG, PNG or PDF, max 5MB).';
    } else {
        $id_attachment_path = null;
        $ext = strtolower(pathinfo($_FILES['id_attachment']['name'], PATHINFO_EXTENSION) ?: 'jpg');
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'pdf'])) $ext = 'jpg';
        $maxSize = 5 * 1024 * 1024; // 5MB
        if ($_FILES['id_attachment']['size'] > $maxSize) {
            $error = 'ID attachment must be 5MB or less.';
        } else {
            $uploadDir = dirname(__DIR__) . '/uploads/client_ids';
            if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);
            $name = 'pending_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $path = $uploadDir . '/' . $name;
            if (move_uploaded_file($_FILES['id_attachment']['tmp_name'], $path)) {
                $id_attachment_path = 'uploads/client_ids/' . $name;
            } else {
                $error = 'Failed to save ID file. Please try again.';
            }
        }
        if (!isset($error) && $id_attachment_path) {
            require_once __DIR__ . '/../web_app/config/database.php';
            require_once __DIR__ . '/../web_app/models/Client.php';
            require_once __DIR__ . '/../web_app/models/Group.php';
            $database = new Database();
            $db = $database->getConnection();
            $clientModel = new Client($db);
            $data = [
                'first_name' => $first_name,
                'last_name' => $last_name,
                'email' => trim($_POST['email'] ?? ''),
                'phone' => $phone,
                'address' => trim($_POST['address'] ?? ''),
                'occupation' => trim($_POST['occupation'] ?? ''),
                'employer' => trim($_POST['employer'] ?? ''),
                'monthly_income' => isset($_POST['monthly_income']) && $_POST['monthly_income'] !== '' ? (float)$_POST['monthly_income'] : null,
                'group_id' => !empty($_POST['group_id']) ? (int)$_POST['group_id'] : null,
                'emergency_contact_name' => trim($_POST['emergency_contact_name'] ?? '') ?: null,
                'emergency_contact_phone' => trim($_POST['emergency_contact_phone'] ?? '') ?: null,
                'dependents_count' => isset($_POST['dependents_count']) && $_POST['dependents_count'] !== '' ? (int)$_POST['dependents_count'] : 0,
                'id_attachment_path' => $id_attachment_path,
            ];
            try {
                $ok = $clientModel->createPendingFromPortal($data);
                if ($ok) {
                    $success = true;
                } else {
                    $error = 'Registration could not be saved. Please try again or contact the office.';
                }
            } catch (Throwable $e) {
                $error = 'An error occurred. Please try again or contact the office.';
            }
        }
    }
}

if ($success) {
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration submitted - LenDen</title>
    <link rel="icon" type="image/png" href="../public/assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../public/assets/css/style.css">
</head>
<body>
    <div class="login-wrap">
        <div class="login-card">
            <div class="login-card-header">
                <img src="../public/assets/images/logo.png" alt="LenDen" class="login-logo" style="max-width: 200px;">
                <h1>Registration submitted</h1>
            </div>
            <div class="login-card-body">
                <div class="alert alert-success">
                    <i class="fas fa-check-circle me-2"></i>
                    Your registration has been received. Our staff will review it and activate your account. You will then receive your client code and activation key to sign in. Please check back or contact the office if you have questions.
                </div>
                <p class="text-center mb-0">
                    <a href="index.php" class="btn btn-primary">Back to login</a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>
    <?php
    exit;
}

$database = new Database();
$db = $database->getConnection();
require_once __DIR__ . '/../web_app/models/Group.php';
$groupModel = new Group($db);
$groupsForDropdown = $groupModel->getActiveForDropdown();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - LenDen Client Portal</title>
    <link rel="icon" type="image/png" href="../public/assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../public/assets/css/style.css">
</head>
<body>
    <div class="login-wrap">
        <div class="login-card" style="max-width: 520px;">
            <div class="login-card-header">
                <img src="../public/assets/images/logo.png" alt="LenDen" class="login-logo" style="max-width: 200px;">
                <h1>Client registration</h1>
                <p>Request access to the client portal</p>
            </div>
            <div class="login-card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <form method="post" action="" enctype="multipart/form-data">
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <label class="form-label">First name *</label>
                            <input type="text" name="first_name" class="form-control" required value="<?php echo htmlspecialchars($_POST['first_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Last name *</label>
                            <input type="text" name="last_name" class="form-control" required value="<?php echo htmlspecialchars($_POST['last_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <label class="form-label">Phone *</label>
                            <input type="text" name="phone" class="form-control" required value="<?php echo htmlspecialchars($_POST['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="2"><?php echo htmlspecialchars($_POST['address'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <label class="form-label">Occupation</label>
                            <input type="text" name="occupation" class="form-control" value="<?php echo htmlspecialchars($_POST['occupation'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Employer</label>
                            <input type="text" name="employer" class="form-control" value="<?php echo htmlspecialchars($_POST['employer'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Monthly income</label>
                        <input type="number" name="monthly_income" class="form-control" step="0.01" value="<?php echo htmlspecialchars($_POST['monthly_income'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Group (if applicable)</label>
                        <select name="group_id" class="form-select">
                            <option value="">— None —</option>
                            <?php foreach ($groupsForDropdown as $g): ?>
                                <option value="<?php echo (int)$g['id']; ?>" <?php echo (isset($_POST['group_id']) && (int)$_POST['group_id'] === (int)$g['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($g['group_code'] . ' - ' . $g['group_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-6">
                            <label class="form-label">Emergency contact name</label>
                            <input type="text" name="emergency_contact_name" class="form-control" value="<?php echo htmlspecialchars($_POST['emergency_contact_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Emergency contact phone</label>
                            <input type="text" name="emergency_contact_phone" class="form-control" value="<?php echo htmlspecialchars($_POST['emergency_contact_phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Dependents count</label>
                        <input type="number" name="dependents_count" class="form-control" min="0" value="<?php echo htmlspecialchars($_POST['dependents_count'] ?? '0', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Attach ID *</label>
                        <input type="file" name="id_attachment" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                        <small class="text-muted">Valid ID or photo. JPG, PNG or PDF. Max 5MB. Required.</small>
                    </div>
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-user-plus me-2"></i>Submit registration</button>
                        <a href="index.php" class="btn btn-outline-secondary">Back to login</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
