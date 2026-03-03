<?php
class Client {
    private $conn;
    private $table = 'clients';

    public function __construct($db) {
        $this->conn = $db;
    }

    public function generateClientCode() {
        $query = "SELECT MAX(CAST(SUBSTRING(client_code, 5) AS UNSIGNED)) as max_code FROM {$this->table}";
        $stmt = $this->conn->query($query);
        $result = $stmt->fetch();
        $nextNum = ($result['max_code'] ?? 0) + 1;
        return 'CLI-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
    }

    public function create($data) {
        $client_code = $this->generateClientCode();
        $query = "INSERT INTO {$this->table} 
                  (client_code, first_name, last_name, email, phone, address, occupation, employer, monthly_income, status, created_by, group_id, emergency_contact_name, emergency_contact_phone, dependents_count, photo_path, id_attachment_path, must_change_password) 
                  VALUES (:code, :first_name, :last_name, :email, :phone, :address, :occupation, :employer, :income, 'active', :created_by, :group_id, :emergency_name, :emergency_phone, :dependents, :photo_path, :id_attachment_path, 1)";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            ':code' => $client_code, ':first_name' => $data['first_name'], ':last_name' => $data['last_name'],
            ':email' => $data['email'] ?? '', ':phone' => $data['phone'], ':address' => $data['address'] ?? '',
            ':occupation' => $data['occupation'] ?? '', ':employer' => $data['employer'] ?? '', ':income' => $data['monthly_income'] ?? null,
            ':created_by' => $data['created_by'], ':group_id' => !empty($data['group_id']) ? $data['group_id'] : null,
            ':emergency_name' => $data['emergency_contact_name'] ?? null, ':emergency_phone' => $data['emergency_contact_phone'] ?? null,
            ':dependents' => isset($data['dependents_count']) ? (int)$data['dependents_count'] : 0, ':photo_path' => $data['photo_path'] ?? null,
            ':id_attachment_path' => $data['id_attachment_path'] ?? null
        ]);
    }

    /** Create a pending client from portal self-registration (no password; requires admin approval). */
    public function createPendingFromPortal($data) {
        $client_code = $this->generateClientCode();
        $query = "INSERT INTO {$this->table}
                  (client_code, first_name, last_name, email, phone, address, occupation, employer, monthly_income, status, created_by, group_id, emergency_contact_name, emergency_contact_phone, dependents_count, photo_path, id_attachment_path, must_change_password)
                  VALUES (:code, :first_name, :last_name, :email, :phone, :address, :occupation, :employer, :income, 'pending', NULL, :group_id, :emergency_name, :emergency_phone, :dependents, NULL, :id_attachment_path, 0)";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            ':code' => $client_code, ':first_name' => trim($data['first_name'] ?? ''), ':last_name' => trim($data['last_name'] ?? ''),
            ':email' => trim($data['email'] ?? ''), ':phone' => trim($data['phone'] ?? ''), ':address' => trim($data['address'] ?? ''),
            ':occupation' => trim($data['occupation'] ?? ''), ':employer' => trim($data['employer'] ?? ''), ':income' => isset($data['monthly_income']) && $data['monthly_income'] !== '' ? (float)$data['monthly_income'] : null,
            ':group_id' => !empty($data['group_id']) ? (int)$data['group_id'] : null,
            ':emergency_name' => trim($data['emergency_contact_name'] ?? '') ?: null, ':emergency_phone' => trim($data['emergency_contact_phone'] ?? '') ?: null,
            ':dependents' => isset($data['dependents_count']) ? (int)$data['dependents_count'] : 0,
            ':id_attachment_path' => $data['id_attachment_path'] ?? null
        ]);
    }

    /** Get clients with status = pending (for admin approval list). */
    public function getPending($limit = 50) {
        $query = "SELECT c.*, g.group_name as group_name FROM {$this->table} c LEFT JOIN groups g ON c.group_id = g.id WHERE c.status = 'pending' ORDER BY c.created_at DESC LIMIT " . (int) $limit;
        $stmt = $this->conn->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAll($search = '', $page = 1, $perPage = 10, $createdBy = null) {
        $conditions = [];
        $params = [];
        if ($search) {
            $conditions[] = "(c.client_code LIKE :search OR c.first_name LIKE :search2 OR c.last_name LIKE :search3 OR c.phone LIKE :search4)";
            $s = "%{$search}%";
            $params[':search'] = $s;
            $params[':search2'] = $s;
            $params[':search3'] = $s;
            $params[':search4'] = $s;
        }
        if ($createdBy !== null && $createdBy > 0) {
            $conditions[] = "c.created_by = :created_by";
            $params[':created_by'] = (int) $createdBy;
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $offset = ($page - 1) * $perPage;
        $query = "SELECT c.*, g.group_code as group_code, g.group_name as group_name FROM {$this->table} c LEFT JOIN groups g ON c.group_id = g.id {$where} ORDER BY c.created_at DESC LIMIT :limit OFFSET :offset";
        $stmt = $this->conn->prepare($query);
        $stmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getCount($search = '', $createdBy = null) {
        $conditions = [];
        $params = [];
        if ($search) {
            $conditions[] = "(client_code LIKE :search OR first_name LIKE :search2 OR last_name LIKE :search3)";
            $s = "%{$search}%";
            $params[':search'] = $s;
            $params[':search2'] = $s;
            $params[':search3'] = $s;
        }
        if ($createdBy !== null && $createdBy > 0) {
            $conditions[] = "created_by = :created_by";
            $params[':created_by'] = (int) $createdBy;
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $query = "SELECT COUNT(*) as total FROM {$this->table} {$where}";
        $stmt = $this->conn->prepare($query);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->execute();
        return $stmt->fetch()['total'];
    }

    public function getById($id) {
        $query = "SELECT * FROM {$this->table} WHERE id = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function update($data) {
        $query = "UPDATE {$this->table} SET first_name=:first_name, last_name=:last_name, email=:email, phone=:phone, address=:address, occupation=:occupation, employer=:employer, monthly_income=:income, status=:status, group_id=:group_id, emergency_contact_name=:emergency_name, emergency_contact_phone=:emergency_phone, dependents_count=:dependents, photo_path=:photo_path, id_attachment_path=:id_attachment_path WHERE id=:id";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            ':id' => $data['id'], ':first_name' => $data['first_name'], ':last_name' => $data['last_name'],
            ':email' => $data['email'] ?? '', ':phone' => $data['phone'], ':address' => $data['address'] ?? '',
            ':occupation' => $data['occupation'] ?? '', ':employer' => $data['employer'] ?? '', ':income' => $data['monthly_income'] ?? null,
            ':status' => $data['status'], ':group_id' => !empty($data['group_id']) ? $data['group_id'] : null,
            ':emergency_name' => $data['emergency_contact_name'] ?? null, ':emergency_phone' => $data['emergency_contact_phone'] ?? null,
            ':dependents' => isset($data['dependents_count']) ? (int)$data['dependents_count'] : 0, ':photo_path' => $data['photo_path'] ?? null,
            ':id_attachment_path' => $data['id_attachment_path'] ?? null
        ]);
    }

    public function delete($id) {
        $query = "DELETE FROM {$this->table} WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([':id' => $id]);
    }

    public function getActiveClients($createdBy = null) {
        if ($createdBy !== null && $createdBy > 0) {
            $stmt = $this->conn->prepare("SELECT id, client_code, first_name, last_name, phone FROM {$this->table} WHERE status = 'active' AND created_by = :cb ORDER BY last_name, first_name");
            $stmt->execute([':cb' => (int) $createdBy]);
            return $stmt->fetchAll();
        }
        $query = "SELECT id, client_code, first_name, last_name, phone FROM {$this->table} WHERE status = 'active' ORDER BY last_name, first_name";
        $stmt = $this->conn->query($query);
        return $stmt->fetchAll();
    }

    /** Get client by code (for customer portal login) */
    public function getByCode($client_code) {
        $query = "SELECT * FROM {$this->table} WHERE client_code = :code AND status = 'active' LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([':code' => $client_code]);
        return $stmt->fetch();
    }

    /** Customer portal login: client_code + password. Returns client array or false. */
    public function login($client_code, $password) {
        $client = $this->getByCode($client_code);
        if (!$client || empty($client['password'])) {
            return false;
        }
        if (!password_verify($password, $client['password'])) {
            return false;
        }
        return $client;
    }

    /** Set password for a client (e.g. when staff sets initial password) */
    public function setPassword($id, $plainPassword) {
        $hash = password_hash($plainPassword, PASSWORD_BCRYPT);
        $query = "UPDATE {$this->table} SET password = :pwd WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([':pwd' => $hash, ':id' => $id]);
    }

    /** Set activation key for new client (one-time login); sets must_change_password = 1 */
    public function setActivationKey($id, $activationKey) {
        $hash = password_hash($activationKey, PASSWORD_BCRYPT);
        $query = "UPDATE {$this->table} SET password = :pwd, must_change_password = 1 WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([':pwd' => $hash, ':id' => $id]);
    }

    /** After client sets their password in portal, clear activation flag (if column exists) */
    public function completeActivation($id, $newPassword) {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt = $this->conn->prepare("UPDATE {$this->table} SET password = :pwd WHERE id = :id");
        $ok = $stmt->execute([':pwd' => $hash, ':id' => $id]);
        if ($ok) {
            try {
                $this->conn->prepare("UPDATE {$this->table} SET must_change_password = 0 WHERE id = :id")->execute([':id' => $id]);
            } catch (PDOException $e) {
                // Column may not exist; ignore
            }
        }
        return $ok;
    }
}

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'Client.php') {
    require_once __DIR__ . '/../config/config.php';
    require_once __DIR__ . '/../config/database.php';
    header('Content-Type: application/json');
    $database = new Database();
    $db = $database->getConnection();
    $client = new Client($db);

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get' && isset($_GET['id']) && isLoggedIn()) {
        $c = $client->getById((int)$_GET['id']);
        echo json_encode($c ? ['success' => true, 'client' => $c] : ['success' => false]);
        exit;
    }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    $uploadDir = dirname(__DIR__, 2) . '/uploads/clients';
    $idUploadDir = dirname(__DIR__, 2) . '/uploads/client_ids';
    $savePhoto = function($clientId) use ($uploadDir, $db, $client) {
        if (empty($_FILES['photo']['tmp_name']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) return null;
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION) ?: 'jpg';
        if (!preg_match('/^[a-z0-9]+$/i', $ext)) $ext = 'jpg';
        if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);
        $name = $clientId . '_' . time() . '.' . $ext;
        $path = $uploadDir . '/' . $name;
        if (!move_uploaded_file($_FILES['photo']['tmp_name'], $path)) return null;
        $relativePath = 'uploads/clients/' . $name;
        $stmt = $db->prepare("UPDATE clients SET photo_path = :p WHERE id = :id");
        $stmt->execute([':p' => $relativePath, ':id' => $clientId]);
        return $relativePath;
    };
    $saveIdAttachment = function($clientId) use ($idUploadDir, $db) {
        if (empty($_FILES['id_attachment']['tmp_name']) || $_FILES['id_attachment']['error'] !== UPLOAD_ERR_OK) return null;
        $ext = strtolower(pathinfo($_FILES['id_attachment']['name'], PATHINFO_EXTENSION) ?: 'jpg');
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'pdf'])) $ext = 'jpg';
        if (!is_dir($idUploadDir)) @mkdir($idUploadDir, 0755, true);
        $name = $clientId . '_id_' . time() . '.' . $ext;
        $path = $idUploadDir . '/' . $name;
        if (!move_uploaded_file($_FILES['id_attachment']['tmp_name'], $path)) return null;
        $relativePath = 'uploads/client_ids/' . $name;
        $stmt = $db->prepare("UPDATE clients SET id_attachment_path = :p WHERE id = :id");
        $stmt->execute([':p' => $relativePath, ':id' => $clientId]);
        return $relativePath;
    };

    if ($_POST['action'] === 'create') {
        $_POST['first_name'] = sanitize($_POST['first_name'] ?? '');
        $_POST['last_name'] = sanitize($_POST['last_name'] ?? '');
        $_POST['phone'] = sanitize($_POST['phone'] ?? '');
        $_POST['email'] = trim($_POST['email'] ?? '');
        $_POST['address'] = trim($_POST['address'] ?? '');
        $_POST['occupation'] = trim($_POST['occupation'] ?? '');
        $_POST['employer'] = trim($_POST['employer'] ?? '');
        $_POST['monthly_income'] = isset($_POST['monthly_income']) && $_POST['monthly_income'] !== '' ? (float)$_POST['monthly_income'] : null;
        $_POST['group_id'] = !empty($_POST['group_id']) ? (int)$_POST['group_id'] : null;
        $_POST['emergency_contact_name'] = trim($_POST['emergency_contact_name'] ?? '') ?: null;
        $_POST['emergency_contact_phone'] = trim($_POST['emergency_contact_phone'] ?? '') ?: null;
        $_POST['dependents_count'] = isset($_POST['dependents_count']) && $_POST['dependents_count'] !== '' ? (int)$_POST['dependents_count'] : 0;
        $_POST['photo_path'] = null;

        if (empty($_POST['first_name']) || empty($_POST['last_name']) || empty($_POST['phone'])) {
            echo json_encode(['success' => false, 'message' => 'Please fill in required fields']);
            exit;
        }
        if (empty($_POST['monthly_income']) || (float)$_POST['monthly_income'] <= 0) {
            echo json_encode(['success' => false, 'message' => 'Monthly income is required and must be greater than 0 (needed for loan eligibility).']);
            exit;
        }
        if (empty($_FILES['id_attachment']['tmp_name']) || $_FILES['id_attachment']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'message' => 'ID attachment is required. Please upload a valid ID document (JPG, PNG or PDF).']);
            exit;
        }

        $_POST['created_by'] = getUserId() ?? 1;
        try {
            $result = $client->create($_POST);
            $activationKey = null;
            $clientCode = null;
            if ($result) {
                $newId = (int)$db->lastInsertId();
                $clientCode = $client->getById($newId)['client_code'] ?? null;
                auditLog($db, 'OLTE_CLIENT_CREATE', 'client', $newId, $clientCode ?? '');
                $activationKey = bin2hex(random_bytes(5));
                try {
                    $client->setActivationKey($newId, $activationKey);
                } catch (Throwable $e) {
                    try {
                        $client->setPassword($newId, $activationKey);
                        $db->prepare("UPDATE clients SET must_change_password = 1 WHERE id = ?")->execute([$newId]);
                    } catch (Throwable $e2) { }
                }
                $savePhoto($newId);
                $saveIdAttachment($newId);
            }
            echo json_encode([
                'success' => $result,
                'message' => $result ? 'Client created. Give the client their activation details.' : 'Failed to create client',
                'activation_key' => $activationKey,
                'client_code' => $clientCode
            ]);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
        exit;
    }

    if ($_POST['action'] === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id < 1) { echo json_encode(['success' => false, 'message' => 'Invalid client']); exit; }
        $existing = $client->getById($id);
        if (!$existing) { echo json_encode(['success' => false, 'message' => 'Client not found']); exit; }
        if (getCreatedByFilter() !== null && (int)($existing['created_by'] ?? 0) !== (int)getUserId()) {
            echo json_encode(['success' => false, 'message' => 'You can only edit clients you registered.']); exit;
        }

        $_POST['first_name'] = sanitize($_POST['first_name'] ?? '');
        $_POST['last_name'] = sanitize($_POST['last_name'] ?? '');
        $_POST['phone'] = sanitize($_POST['phone'] ?? '');
        $_POST['email'] = trim($_POST['email'] ?? '');
        $_POST['address'] = trim($_POST['address'] ?? '');
        $_POST['occupation'] = trim($_POST['occupation'] ?? '');
        $_POST['employer'] = trim($_POST['employer'] ?? '');
        $_POST['monthly_income'] = isset($_POST['monthly_income']) && $_POST['monthly_income'] !== '' ? (float)$_POST['monthly_income'] : null;
        $_POST['group_id'] = !empty($_POST['group_id']) ? (int)$_POST['group_id'] : null;
        $_POST['status'] = in_array($_POST['status'] ?? '', ['active', 'inactive', 'blocked']) ? $_POST['status'] : 'active';
        $_POST['emergency_contact_name'] = trim($_POST['emergency_contact_name'] ?? '') ?: null;
        $_POST['emergency_contact_phone'] = trim($_POST['emergency_contact_phone'] ?? '') ?: null;
        $_POST['dependents_count'] = isset($_POST['dependents_count']) && $_POST['dependents_count'] !== '' ? (int)$_POST['dependents_count'] : 0;
        $_POST['photo_path'] = $existing['photo_path'] ?? null;
        $hasExistingId = !empty($existing['id_attachment_path']);
        if ($hasExistingId) {
            $_POST['id_attachment_path'] = $existing['id_attachment_path'];
        } else {
            if (empty($_FILES['id_attachment']['tmp_name']) || $_FILES['id_attachment']['error'] !== UPLOAD_ERR_OK) {
                echo json_encode(['success' => false, 'message' => 'ID attachment is required. This client has no ID on file. Please upload a valid ID document (JPG, PNG or PDF).']);
                exit;
            }
            $_POST['id_attachment_path'] = null;
        }
        $_POST['id'] = $id;

        try {
            $result = $client->update($_POST);
            if ($result) {
                auditLog($db, 'OLTE_CLIENT_UPDATE', 'client', $id, '');
                $portalPassword = trim($_POST['portal_password'] ?? '');
                if ($portalPassword !== '') { try { $client->setPassword($id, $portalPassword); } catch (Throwable $e) { } }
                $savePhoto($id);
                $saveIdAttachment($id);
            }
            echo json_encode(['success' => $result, 'message' => $result ? 'Client updated' : 'Failed to update']);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
        exit;
    }

    if ($_POST['action'] === 'delete' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        $existing = $client->getById($id);
        if ($existing && getCreatedByFilter() !== null && (int)($existing['created_by'] ?? 0) !== (int)getUserId()) {
            echo json_encode(['success' => false, 'message' => 'You can only delete clients you registered.']);
            exit;
        }
        $result = $client->delete($id);
        echo json_encode(['success' => $result, 'message' => $result ? 'Client deleted' : 'Failed to delete client']);
        exit;
    }

    if ($_POST['action'] === 'approve_client' && isset($_POST['id'])) {
        if (!isLoggedIn() || !canApproveLoans()) {
            echo json_encode(['success' => false, 'message' => 'Not allowed']);
            exit;
        }
        $id = (int)$_POST['id'];
        $existing = $client->getById($id);
        if (!$existing || ($existing['status'] ?? '') !== 'pending') {
            echo json_encode(['success' => false, 'message' => 'Client not found or not pending']);
            exit;
        }
        $activationKey = bin2hex(random_bytes(5));
        try {
            $client->setActivationKey($id, $activationKey);
            $stmt = $db->prepare("UPDATE clients SET status = 'active' WHERE id = :id");
            $stmt->execute([':id' => $id]);
            auditLog($db, 'OLTE_CLIENT_APPROVE', 'client', $id, $existing['client_code'] ?? '');
            echo json_encode([
                'success' => true,
                'message' => 'Client approved. Give them their code and activation key.',
                'client_code' => $existing['client_code'],
                'activation_key' => $activationKey
            ]);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
        exit;
    }

    if ($_POST['action'] === 'reject_client' && isset($_POST['id'])) {
        if (!isLoggedIn() || !canApproveLoans()) {
            echo json_encode(['success' => false, 'message' => 'Not allowed']);
            exit;
        }
        $id = (int)$_POST['id'];
        $existing = $client->getById($id);
        if (!$existing || ($existing['status'] ?? '') !== 'pending') {
            echo json_encode(['success' => false, 'message' => 'Client not found or not pending']);
            exit;
        }
        $stmt = $db->prepare("UPDATE clients SET status = 'inactive' WHERE id = :id");
        $stmt->execute([':id' => $id]);
        auditLog($db, 'OLTE_CLIENT_REJECT', 'client', $id, $existing['client_code'] ?? '');
        echo json_encode(['success' => true, 'message' => 'Registration rejected']);
        exit;
    }
}
}
