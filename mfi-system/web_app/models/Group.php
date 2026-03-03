<?php
class Group {
    private $conn;
    private $table = 'groups';

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getAll($status = 'active') {
        $sql = "SELECT g.*, COUNT(c.id) as member_count FROM {$this->table} g LEFT JOIN clients c ON c.group_id = g.id AND c.status = 'active' GROUP BY g.id ORDER BY g.group_name";
        if ($status) {
            $stmt = $this->conn->prepare("SELECT g.*, (SELECT COUNT(*) FROM clients WHERE group_id = g.id AND status = 'active') as member_count FROM {$this->table} g WHERE g.status = :status ORDER BY g.group_name");
            $stmt->execute([':status' => $status]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getActiveForDropdown() {
        $stmt = $this->conn->query("SELECT id, group_code, group_name FROM {$this->table} WHERE status = 'active' ORDER BY group_name");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create($data) {
        $code = $data['group_code'] ?? $this->generateCode();
        $stmt = $this->conn->prepare("INSERT INTO {$this->table} (group_code, group_name, description, status) VALUES (:code, :name, :desc, :status)");
        return $stmt->execute([
            ':code' => $code,
            ':name' => $data['group_name'],
            ':desc' => $data['description'] ?? null,
            ':status' => $data['status'] ?? 'active'
        ]);
    }

    public function update($data) {
        $stmt = $this->conn->prepare("UPDATE {$this->table} SET group_name = :name, description = :desc, status = :status WHERE id = :id");
        return $stmt->execute([
            ':id' => $data['id'],
            ':name' => $data['group_name'],
            ':desc' => $data['description'] ?? null,
            ':status' => $data['status'] ?? 'active'
        ]);
    }

    private function generateCode() {
        $stmt = $this->conn->query("SELECT MAX(CAST(SUBSTRING(group_code, 5) AS UNSIGNED)) as n FROM {$this->table} WHERE group_code LIKE 'GRP-%'");
        $n = ($stmt->fetch()['n'] ?? 0) + 1;
        return 'GRP-' . str_pad($n, 3, '0', STR_PAD_LEFT);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    require_once __DIR__ . '/../config/config.php';
    require_once __DIR__ . '/../config/database.php';
    if (!isLoggedIn()) { echo json_encode(['success' => false, 'message' => 'Unauthorized']); exit; }
    $database = new Database();
    $db = $database->getConnection();
    $group = new Group($db);
    if ($_POST['action'] === 'create') {
        $name = trim($_POST['group_name'] ?? '');
        if (empty($name)) { echo json_encode(['success' => false, 'message' => 'Group name is required']); exit; }
        $result = $group->create(['group_name' => $name, 'description' => trim($_POST['description'] ?? '')]);
        echo json_encode(['success' => $result, 'message' => $result ? 'Group created' : 'Failed to create group']);
        exit;
    }
}
