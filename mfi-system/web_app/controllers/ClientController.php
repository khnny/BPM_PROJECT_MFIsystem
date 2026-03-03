<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/Client.php';

class ClientController {
    private $db;
    private $client;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->client = new Client($this->db);
    }

    public function index() {
        $search = $_GET['search'] ?? '';
        $status = $_GET['status'] ?? '';
        $page = (int)($_GET['page'] ?? 1);
        $perPage = DEFAULT_PAGE_SIZE;

        $clients = $this->client->getAll($search, $status, $page, $perPage);
        $total = $this->client->getCount($search, $status);
        $totalPages = ceil($total / $perPage);

        return [
            'clients' => $clients,
            'pagination' => [
                'page' => $page,
                'perPage' => $perPage,
                'total' => $total,
                'totalPages' => $totalPages
            ]
        ];
    }

    public function create() {
        $this->client->first_name = sanitize($_POST['first_name'] ?? '');
        $this->client->last_name = sanitize($_POST['last_name'] ?? '');
        $this->client->email = sanitize($_POST['email'] ?? '');
        $this->client->phone = sanitize($_POST['phone'] ?? '');
        $this->client->address = sanitize($_POST['address'] ?? '');
        $this->client->date_of_birth = sanitize($_POST['date_of_birth'] ?? null);
        $this->client->gender = sanitize($_POST['gender'] ?? null);
        $this->client->occupation = sanitize($_POST['occupation'] ?? '');
        $this->client->employer = sanitize($_POST['employer'] ?? '');
        $this->client->monthly_income = sanitize($_POST['monthly_income'] ?? 0);
        $this->client->id_type = sanitize($_POST['id_type'] ?? null);
        $this->client->id_number = sanitize($_POST['id_number'] ?? '');
        $this->client->status = 'active';
        $this->client->created_by = getUserId();

        if (empty($this->client->first_name) || empty($this->client->last_name) || empty($this->client->phone)) {
            return ['success' => false, 'message' => 'Please fill in required fields'];
        }

        if ($this->client->create()) {
            logActivity('CREATE_CLIENT', "Created client: {$this->client->client_code}");
            return ['success' => true, 'message' => 'Client created successfully', 'id' => $this->client->client_code];
        }

        return ['success' => false, 'message' => 'Failed to create client'];
    }

    public function update() {
        $this->client->id = (int)($_POST['id'] ?? 0);
        $this->client->first_name = sanitize($_POST['first_name'] ?? '');
        $this->client->last_name = sanitize($_POST['last_name'] ?? '');
        $this->client->email = sanitize($_POST['email'] ?? '');
        $this->client->phone = sanitize($_POST['phone'] ?? '');
        $this->client->address = sanitize($_POST['address'] ?? '');
        $this->client->date_of_birth = sanitize($_POST['date_of_birth'] ?? null);
        $this->client->gender = sanitize($_POST['gender'] ?? null);
        $this->client->occupation = sanitize($_POST['occupation'] ?? '');
        $this->client->employer = sanitize($_POST['employer'] ?? '');
        $this->client->monthly_income = sanitize($_POST['monthly_income'] ?? 0);
        $this->client->id_type = sanitize($_POST['id_type'] ?? null);
        $this->client->id_number = sanitize($_POST['id_number'] ?? '');
        $this->client->status = sanitize($_POST['status'] ?? 'active');

        if (empty($this->client->id) || empty($this->client->first_name) || empty($this->client->last_name)) {
            return ['success' => false, 'message' => 'Invalid client data'];
        }

        if ($this->client->update()) {
            logActivity('UPDATE_CLIENT', "Updated client ID: {$this->client->id}");
            return ['success' => true, 'message' => 'Client updated successfully'];
        }

        return ['success' => false, 'message' => 'Failed to update client'];
    }

    public function delete($id) {
        if ($this->client->delete($id)) {
            logActivity('DELETE_CLIENT', "Deleted client ID: {$id}");
            return ['success' => true, 'message' => 'Client deleted successfully'];
        }
        return ['success' => false, 'message' => 'Failed to delete client'];
    }

    public function getById($id) {
        return $this->client->getById($id);
    }

    public function getActiveClients() {
        return $this->client->getActiveClients();
    }

    public function getStatistics() {
        return $this->client->getStatistics();
    }
}

if (isset($_POST['action'])) {
    $controller = new ClientController();
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'create') {
        echo json_encode($controller->create());
        exit;
    }
    
    if ($_POST['action'] === 'update') {
        echo json_encode($controller->update());
        exit;
    }
    
    if ($_POST['action'] === 'delete' && isset($_POST['id'])) {
        echo json_encode($controller->delete($_POST['id']));
        exit;
    }
}
