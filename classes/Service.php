<?php
/**
 * Service Class
 * Handles service operations
 */

class Service {
    private $db;
    private $table = 'services';

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function getAll($activeOnly = true) {
        if ($activeOnly) {
            $sql = "SELECT * FROM {$this->table} WHERE is_active = 'yes' ORDER BY service_name";
        } else {
            $sql = "SELECT * FROM {$this->table} ORDER BY service_name";
        }
        return $this->db->select($sql);
    }

    public function getById($id) {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id";
        return $this->db->selectOne($sql, ['id' => $id]);
    }

    public function getByCategory($category) {
        $sql = "SELECT * FROM {$this->table} WHERE category = :category AND is_active = 'yes' ORDER BY service_name";
        return $this->db->select($sql, ['category' => $category]);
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
        $sql = "SELECT * FROM {$this->table} WHERE service_name LIKE :keyword OR description LIKE :keyword ORDER BY service_name";
        return $this->db->select($sql, ['keyword' => "%{$keyword}%"]);
    }
}