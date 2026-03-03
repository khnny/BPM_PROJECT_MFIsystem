<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/User.php';

class AuthController {
    private $db;
    private $user;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->user = new User($this->db);
    }

    public function login() {
        $username = sanitize($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            return ['success' => false, 'message' => 'Please enter username and password'];
        }

        if ($this->user->login($username, $password)) {
            $_SESSION['user_id'] = $this->user->id;
            $_SESSION['username'] = $this->user->username;
            $_SESSION['full_name'] = $this->user->full_name;
            $_SESSION['role'] = $this->user->role;
            $_SESSION['email'] = $this->user->email;

            logActivity('LOGIN', 'User logged in successfully');
            
            return ['success' => true, 'message' => 'Login successful'];
        }

        return ['success' => false, 'message' => 'Invalid username or password'];
    }

    public function logout() {
        logActivity('LOGOUT', 'User logged out');
        
        session_destroy();
        return ['success' => true, 'message' => 'Logged out successfully'];
    }

    public function changePassword($userId, $currentPassword, $newPassword) {
        $user = new User($this->db);
        $userData = $user->getById($userId);
        
        if (!$userData) {
            return ['success' => false, 'message' => 'User not found'];
        }

        if (!password_verify($currentPassword, $userData['password'])) {
            return ['success' => false, 'message' => 'Current password is incorrect'];
        }

        $user->id = $userId;
        $user->password = $newPassword;
        
        $query = "UPDATE users SET password = :password WHERE id = :id";
        $stmt = $this->db->prepare($query);
        
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        
        if ($stmt->execute([':password' => $hashedPassword, ':id' => $userId])) {
            logActivity('PASSWORD_CHANGE', 'Password changed successfully');
            return ['success' => true, 'message' => 'Password changed successfully'];
        }

        return ['success' => false, 'message' => 'Failed to change password'];
    }

    public function isLoggedIn() {
        return isLoggedIn();
    }

    public function getCurrentUser() {
        if (!isLoggedIn()) return null;
        
        return [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'full_name' => $_SESSION['full_name'],
            'role' => $_SESSION['role'],
            'email' => $_SESSION['email']
        ];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $controller = new AuthController();
    
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'login') {
        $result = $controller->login();
        echo json_encode($result);
        exit;
    }
    
    if ($_POST['action'] === 'logout') {
        $result = $controller->logout();
        echo json_encode($result);
        exit;
    }
}
