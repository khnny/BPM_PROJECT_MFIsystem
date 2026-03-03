<?php
class User {
    private $conn;
    private $table = 'users';

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getAll() {
        $query = "SELECT id, username, full_name, email, role, status, created_at FROM {$this->table} ORDER BY role, username";
        $stmt = $this->conn->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE id = ? LIMIT 1");
        $stmt->execute([(int) $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create($data) {
        $hash = password_hash($data['password'], PASSWORD_BCRYPT);
        $query = "INSERT INTO {$this->table} (username, password, full_name, email, role, status) VALUES (:username, :password, :full_name, :email, :role, 'active')";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            ':username' => $data['username'],
            ':password' => $hash,
            ':full_name' => $data['full_name'],
            ':email' => $data['email'],
            ':role' => $data['role']
        ]);
    }

    public function updatePassword($id, $newPassword) {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt = $this->conn->prepare("UPDATE {$this->table} SET password = ? WHERE id = ?");
        return $stmt->execute([$hash, (int) $id]);
    }

    /** Update profile (full_name, email, phone) for a user. Only the user themselves can update. */
    public function updateProfile($id, $data) {
        $stmt = $this->conn->prepare("UPDATE {$this->table} SET full_name = ?, email = ?, phone = ? WHERE id = ?");
        return $stmt->execute([
            $data['full_name'],
            $data['email'] ?? '',
            $data['phone'] ?? '',
            (int) $id
        ]);
    }

    public function login($username, $password) {
        // Audit log for login attempts
        $logDir = __DIR__ . '/../../logs';
        if (!is_dir($logDir)) @mkdir($logDir, 0777, true);
        $logFile = $logDir . '/login_debug.log';
        $entryHeader = date('Y-m-d H:i:s') . " | Login attempt for user: $username from " . ($_SERVER['REMOTE_ADDR'] ?? 'CLI') . "\n";
        @file_put_contents($logFile, $entryHeader, FILE_APPEND);
        $query = "SELECT * FROM {$this->table} WHERE username = :username AND status = 'active' LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();

        $verified = ($user && password_verify($password, $user['password'])) ? 'OK' : 'FAIL';
        @file_put_contents($logFile, date('Y-m-d H:i:s') . " | login verify result: $verified\n", FILE_APPEND);
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            return ['success' => true, 'message' => 'Login successful'];
        }
        return ['success' => false, 'message' => 'Invalid username or password'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    require_once __DIR__ . '/../config/config.php';
    header('Content-Type: application/json');
    require_once __DIR__ . '/../config/database.php';
    $database = new Database();
    $db = $database->getConnection();
    $user = new User($db);

    if ($_POST['action'] === 'login') {
        $result = $user->login($_POST['username'], $_POST['password']);
        echo json_encode($result);
        exit;
    }

    if ($_POST['action'] === 'create') {
        if (!canManageUsers()) {
            echo json_encode(['success' => false, 'message' => 'Access denied.']);
            exit;
        }
        $username = trim($_POST['username'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = in_array($_POST['role'] ?? '', ['admin', 'manager', 'loan_officer', 'clerk']) ? $_POST['role'] : 'loan_officer';
        if (strlen($username) < 2) {
            echo json_encode(['success' => false, 'message' => 'Username required.']);
            exit;
        }
        if (strlen($password) < 6) {
            echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters.']);
            exit;
        }
        if (empty($email)) {
            echo json_encode(['success' => false, 'message' => 'Email required.']);
            exit;
        }
        try {
            $ok = $user->create(['username' => $username, 'full_name' => $full_name, 'email' => $email, 'password' => $password, 'role' => $role]);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'User created.' : 'Failed (username or email may already exist).']);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
        exit;
    }

    if ($_POST['action'] === 'update_profile') {
        $uid = (int) getUserId();
        if ($uid < 1 || (int)($_POST['id'] ?? 0) !== $uid) {
            echo json_encode(['success' => false, 'message' => 'You can only update your own profile.']);
            exit;
        }
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        if (strlen($full_name) < 2) {
            echo json_encode(['success' => false, 'message' => 'Full name required.']);
            exit;
        }
        try {
            $ok = $user->updateProfile($uid, ['full_name' => $full_name, 'email' => $email, 'phone' => $phone]);
            if ($ok) {
                $_SESSION['full_name'] = $full_name;
            }
            echo json_encode(['success' => $ok, 'message' => $ok ? 'Profile updated.' : 'Failed to update.']);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
        exit;
    }

    if ($_POST['action'] === 'change_password') {
        $uid = (int) getUserId();
        if ($uid < 1 || (int)($_POST['id'] ?? 0) !== $uid) {
            echo json_encode(['success' => false, 'message' => 'Access denied.']);
            exit;
        }
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $me = $user->getById($uid);
        if (!$me || !password_verify($current, $me['password'])) {
            echo json_encode(['success' => false, 'message' => 'Current password is incorrect.']);
            exit;
        }
        if (strlen($new) < 6) {
            echo json_encode(['success' => false, 'message' => 'New password must be at least 6 characters.']);
            exit;
        }
        if ($new !== $confirm) {
            echo json_encode(['success' => false, 'message' => 'New passwords do not match.']);
            exit;
        }
        try {
            $ok = $user->updatePassword($uid, $new);
            echo json_encode(['success' => $ok, 'message' => $ok ? 'Password changed.' : 'Failed to update password.']);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
        exit;
    }
}
