<?php
/**
 * Parts Class
 * Handles inventory/parts operations
 */

class Parts {
    private $db;
    private $table = 'parts';

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function getAll($activeOnly = true) {
        if ($activeOnly) {
            $sql = "SELECT * FROM {$this->table} WHERE is_active = 'yes' ORDER BY part_name";
        } else {
            $sql = "SELECT * FROM {$this->table} ORDER BY part_name";
        }
        return $this->db->select($sql);
    }

    public function getById($id) {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id";
        return $this->db->selectOne($sql, ['id' => $id]);
    }

    public function getByPartNumber($partNumber) {
        $sql = "SELECT * FROM {$this->table} WHERE part_number = :part_number";
        return $this->db->selectOne($sql, ['part_number' => $partNumber]);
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
        $sql = "SELECT * FROM {$this->table} WHERE part_name LIKE :keyword OR part_number LIKE :keyword OR brand LIKE :keyword ORDER BY part_name";
        return $this->db->select($sql, ['keyword' => "%{$keyword}%"]);
    }

    public function getLowStock() {
        $sql = "SELECT * FROM {$this->table} WHERE quantity_in_stock <= min_stock_level AND is_active = 'yes' ORDER BY quantity_in_stock";
        return $this->db->select($sql);
    }

    public function updateStock($id, $quantity) {
        $sql = "UPDATE {$this->table} SET quantity_in_stock = quantity_in_stock + :quantity WHERE id = :id";
        return $this->db->query($sql, ['quantity' => $quantity, 'id' => $id]);
    }

    public function getByCategory($category) {
        $sql = "SELECT * FROM {$this->table} WHERE category = :category AND is_active = 'yes' ORDER BY part_name";
        return $this->db->select($sql, ['category' => $category]);
    }

    public function getInventoryReport() {
        $sql = "SELECT * FROM {$this->table} WHERE is_active = 'yes' ORDER BY category, part_name";
        return $this->db->select($sql);
    }

    public function getTotalInventoryValue() {
        $sql = "SELECT SUM(quantity_in_stock * selling_price) as total_value FROM {$this->table} WHERE is_active = 'yes'";
        $result = $this->db->selectOne($sql);
        return $result['total_value'] ?? 0;
    }
}