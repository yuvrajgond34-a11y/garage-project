<?php
/**
 * User Class
 * Handles user authentication and management
 */

class User {
    private $db;
    private $table = 'users';

    public function __construct() {
        $this->db = Database::getInstance();
        $this->initializeDefaultUser();
    }

    private function initializeDefaultUser() {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['user'])) {
            $default = $this->getDefaultUser();
            $_SESSION['user_id'] = $default['id'];
            $_SESSION['user_name'] = $default['username'];
            $_SESSION['user_full_name'] = $default['full_name'];
            $_SESSION['user_role'] = $default['role'];
            $_SESSION['user'] = $default;
        }
    }

    public function login($username, $password) {
        $sql = "SELECT * FROM {$this->table} WHERE username = :username AND status = 'active'";
        $user = $this->db->selectOne($sql, ['username' => $username]);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['username'];
            $_SESSION['user_full_name'] = $user['full_name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user'] = $user;

            $this->logActivity($user['id'], 'login', 'User logged in');
            return true;
        }
        return false;
    }

    public function logout() {
        if (isset($_SESSION['user_id'])) {
            $this->logActivity($_SESSION['user_id'], 'logout', 'User logged out');
        }
        session_destroy();
    }

    private function getDefaultUser() {
        return [
            'id' => 0,
            'username' => 'admin',
            'full_name' => 'Administrator',
            'email' => 'admin@garage.com',
            'phone' => '',
            'role' => 'admin',
            'status' => 'active'
        ];
    }

    public function isLoggedIn() {
        return true;
    }

    public function getCurrentUser() {
        if (!isset($_SESSION['user']) || !isset($_SESSION['user_id'])) {
            $default = $this->getDefaultUser();
            $_SESSION['user_id'] = $default['id'];
            $_SESSION['user'] = $default;
            $_SESSION['user_role'] = $default['role'];
        }
        return $_SESSION['user'];
    }

    public function hasRole($role) {
        $currentRole = $_SESSION['user_role'] ?? $this->getDefaultUser()['role'];
        return $currentRole === $role || $currentRole === 'admin';
    }

    public function hasPermission($permission) {
        $roles = [
            'admin' => ['all'],
            'manager' => ['view_dashboard', 'manage_jobs', 'view_reports', 'manage_inventory'],
            'mechanic' => ['view_jobs', 'update_job_status', 'view_parts'],
            'receptionist' => ['create_job', 'view_jobs', 'create_invoice', 'manage_customers']
        ];

        $userRole = $_SESSION['user_role'] ?? '';
        return in_array($permission, $roles[$userRole] ?? []) || in_array('all', $roles[$userRole] ?? []);
    }

    public function getAll($status = null) {
        if ($status) {
            $sql = "SELECT * FROM {$this->table} WHERE status = :status ORDER BY full_name";
            return $this->db->select($sql, ['status' => $status]);
        }
        $sql = "SELECT * FROM {$this->table} ORDER BY full_name";
        return $this->db->select($sql);
    }

    public function getById($id) {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id";
        return $this->db->selectOne($sql, ['id' => $id]);
    }

    public function create($data) {
        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        return $this->db->insert($this->table, $data);
    }

    public function update($id, $data) {
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        return $this->db->update($this->table, $data, 'id = :id', ['id' => $id]);
    }

    public function delete($id) {
        return $this->db->delete($this->table, 'id = :id', ['id' => $id]);
    }

    private function logActivity($userId, $action, $description) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $sql = "INSERT INTO activity_log (user_id, action, description, ip_address) VALUES (:user_id, :action, :description, :ip)";
        $this->db->query($sql, [
            'user_id' => $userId,
            'action' => $action,
            'description' => $description,
            'ip' => $ip
        ]);
    }
}