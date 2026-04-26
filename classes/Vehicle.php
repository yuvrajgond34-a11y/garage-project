<?php
/**
 * Vehicle Class
 * Handles vehicle operations
 */

class Vehicle {
    private $db;
    private $table = 'vehicles';

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function getAll() {
        $sql = "SELECT v.*, c.name as customer_name, c.phone as customer_phone 
                FROM {$this->table} v 
                LEFT JOIN customers c ON v.customer_id = c.id 
                ORDER BY v.id DESC";
        return $this->db->select($sql);
    }

    public function getById($id) {
        $sql = "SELECT v.*, c.name as customer_name, c.phone as customer_phone, c.email as customer_email
                FROM {$this->table} v 
                LEFT JOIN customers c ON v.customer_id = c.id 
                WHERE v.id = :id";
        return $this->db->selectOne($sql, ['id' => $id]);
    }

    public function getByCustomerId($customerId) {
        $sql = "SELECT * FROM {$this->table} WHERE customer_id = :customer_id ORDER BY id DESC";
        return $this->db->select($sql, ['customer_id' => $customerId]);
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
        $sql = "SELECT v.*, c.name as customer_name 
                FROM {$this->table} v 
                LEFT JOIN customers c ON v.customer_id = c.id 
                WHERE v.vehicle_number LIKE :keyword OR v.brand LIKE :keyword OR v.model LIKE :keyword OR c.name LIKE :keyword
                ORDER BY v.id DESC";
        return $this->db->select($sql, ['keyword' => "%{$keyword}%"]);
    }

    public function checkVehicleNumber($vehicleNumber, $excludeId = null) {
        if ($excludeId) {
            $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE vehicle_number = :vehicle_number AND id != :id";
            $result = $this->db->selectOne($sql, ['vehicle_number' => $vehicleNumber, 'id' => $excludeId]);
        } else {
            $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE vehicle_number = :vehicle_number";
            $result = $this->db->selectOne($sql, ['vehicle_number' => $vehicleNumber]);
        }
        return $result['count'] > 0;
    }
}