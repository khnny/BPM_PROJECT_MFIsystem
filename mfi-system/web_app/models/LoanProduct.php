<?php
class LoanProduct {
    private $conn;
    private $table = 'loan_products';

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getAll($activeOnly = true) {
        $sql = "SELECT * FROM {$this->table}";
        if ($activeOnly) {
            $stmt = $this->conn->prepare($sql . " WHERE status = 'active' ORDER BY product_name");
            $stmt->execute();
        } else {
            $stmt = $this->conn->query($sql . " ORDER BY product_name");
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getActiveForDropdown() {
        $stmt = $this->conn->query("SELECT id, product_code, product_name, interest_rate, default_term_months, min_amount, max_amount FROM {$this->table} WHERE status = 'active' ORDER BY product_name");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create($data) {
        $stmt = $this->conn->prepare("INSERT INTO {$this->table} (product_code, product_name, product_type, interest_rate, min_amount, max_amount, default_term_months, schedule_type, processing_fee, status) VALUES (:code, :name, :type, :rate, :min_a, :max_a, :term, :sched, :fee, :status)");
        return $stmt->execute([
            ':code' => $data['product_code'],
            ':name' => $data['product_name'],
            ':type' => $data['product_type'] ?? 'individual',
            ':rate' => $data['interest_rate'],
            ':min_a' => $data['min_amount'] ?? 1000,
            ':max_a' => $data['max_amount'] ?? 1000000,
            ':term' => $data['default_term_months'] ?? 12,
            ':sched' => $data['schedule_type'] ?? 'monthly',
            ':fee' => $data['processing_fee'] ?? 0,
            ':status' => $data['status'] ?? 'active'
        ]);
    }

    public function update($data) {
        $stmt = $this->conn->prepare("UPDATE {$this->table} SET product_name = :name, product_type = :type, interest_rate = :rate, min_amount = :min_a, max_amount = :max_a, default_term_months = :term, schedule_type = :sched, processing_fee = :fee, status = :status WHERE id = :id");
        return $stmt->execute([
            ':id' => $data['id'],
            ':name' => $data['product_name'],
            ':type' => $data['product_type'] ?? 'individual',
            ':rate' => $data['interest_rate'],
            ':min_a' => $data['min_amount'],
            ':max_a' => $data['max_amount'],
            ':term' => $data['default_term_months'],
            ':sched' => $data['schedule_type'] ?? 'monthly',
            ':fee' => $data['processing_fee'] ?? 0,
            ':status' => $data['status'] ?? 'active'
        ]);
    }
}
