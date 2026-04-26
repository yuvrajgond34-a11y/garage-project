<?php
/**
 * Customer Class
 * Handles customer operations
 */

class Customer {
    private $db;
    private $table = 'customers';

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function getAll() {
        $sql = "SELECT * FROM {$this->table} ORDER BY name";
        return $this->db->select($sql);
    }

    public function getById($id) {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id";
        return $this->db->selectOne($sql, ['id' => $id]);
    }

    public function create($data) {
        return $this->db->insert($this->table, $data);
    }

    public function update($id, $data) {
        return $this->db->update($this->table, $data, 'id = :id', ['id' => $id]);
    }

    public function delete($id) {
        return $this->db->delete($this->table, 'id = :id', ['id' => $id]);
    }

    public function search($keyword) {
        $sql = "SELECT * FROM {$this->table} WHERE name LIKE :keyword OR phone LIKE :keyword OR email LIKE :keyword ORDER BY name";
        return $this->db->select($sql, ['keyword' => "%{$keyword}%"]);
    }

    public function getVehicleCount($customerId) {
        $sql = "SELECT COUNT(*) as count FROM vehicles WHERE customer_id = :customer_id";
        $result = $this->db->selectOne($sql, ['customer_id' => $customerId]);
        return $result['count'] ?? 0;
    }
}