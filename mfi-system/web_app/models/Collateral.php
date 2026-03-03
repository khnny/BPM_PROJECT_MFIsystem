<?php
class Collateral {
    private $conn;
    private $table = 'collateral';

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getByLoanId($loanId) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE loan_id = :loan_id ORDER BY id");
        $stmt->execute([':loan_id' => $loanId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create($loanId, $data) {
        $stmt = $this->conn->prepare("INSERT INTO {$this->table} (loan_id, description, collateral_type, estimated_value, notes) VALUES (:loan_id, :desc, :type, :value, :notes)");
        return $stmt->execute([
            ':loan_id' => $loanId,
            ':desc' => $data['description'],
            ':type' => $data['collateral_type'] ?? null,
            ':value' => $data['estimated_value'] ?? null,
            ':notes' => $data['notes'] ?? null
        ]);
    }

    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM {$this->table} WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}

// API: get list (GET), create (POST), delete (POST) — only when this file is requested directly
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'Collateral.php') {
    require_once __DIR__ . '/../config/config.php';
    require_once __DIR__ . '/../config/database.php';
    header('Content-Type: application/json');
    if (!isLoggedIn()) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    $database = new Database();
    $db = $database->getConnection();
    $collateral = new Collateral($db);

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get' && isset($_GET['loan_id'])) {
        $loanId = (int)$_GET['loan_id'];
        $list = $collateral->getByLoanId($loanId);
        echo json_encode(['success' => true, 'collateral' => $list]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        if ($_POST['action'] === 'create') {
            $loanId = (int)($_POST['loan_id'] ?? 0);
            $desc = trim($_POST['description'] ?? '');
            if ($loanId < 1 || $desc === '') {
                echo json_encode(['success' => false, 'message' => 'Loan ID and description required']);
                exit;
            }
            $data = [
                'description' => $desc,
                'collateral_type' => trim($_POST['collateral_type'] ?? '') ?: null,
                'estimated_value' => isset($_POST['estimated_value']) && $_POST['estimated_value'] !== '' ? (float)$_POST['estimated_value'] : null,
                'notes' => trim($_POST['notes'] ?? '') ?: null
            ];
            if ($collateral->create($loanId, $data)) {
                echo json_encode(['success' => true, 'message' => 'Collateral added']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to add collateral']);
            }
            exit;
        }
        if ($_POST['action'] === 'delete' && isset($_POST['id'])) {
            $id = (int)$_POST['id'];
            if ($collateral->delete($id)) {
                echo json_encode(['success' => true, 'message' => 'Collateral removed']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to remove']);
            }
            exit;
        }
    }
}
