<?php
/**
 * JobCard Class
 * Handles job card operations
 */

class JobCard {
    private $db;
    private $table = 'job_cards';

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function getAll($status = null) {
        if ($status) {
            $sql = "SELECT jc.*, v.vehicle_number, v.brand, v.model, c.name as customer_name, c.phone as customer_phone
                    FROM {$this->table} jc
                    LEFT JOIN vehicles v ON jc.vehicle_id = v.id
                    LEFT JOIN customers c ON jc.customer_id = c.id
                    WHERE jc.status = :status
                    ORDER BY jc.created_at DESC";
            return $this->db->select($sql, ['status' => $status]);
        }
        $sql = "SELECT jc.*, v.vehicle_number, v.brand, v.model, c.name as customer_name, c.phone as customer_phone
                FROM {$this->table} jc
                LEFT JOIN vehicles v ON jc.vehicle_id = v.id
                LEFT JOIN customers c ON jc.customer_id = c.id
                ORDER BY jc.created_at DESC";
        return $this->db->select($sql);
    }

    public function getById($id) {
        $sql = "SELECT jc.*, v.vehicle_number, v.brand, v.model, v.chassis_number, v.engine_number,
                c.name as customer_name, c.phone as customer_phone, c.email as customer_email,
                u.full_name as mechanic_name
                FROM {$this->table} jc
                LEFT JOIN vehicles v ON jc.vehicle_id = v.id
                LEFT JOIN customers c ON jc.customer_id = c.id
                LEFT JOIN users u ON jc.assigned_mechanic_id = u.id
                WHERE jc.id = :id";
        return $this->db->selectOne($sql, ['id' => $id]);
    }

    public function create($data) {
        // Generate job card number
        $data['job_card_number'] = $this->generateJobCardNumber();
        $data['created_by'] = $_SESSION['user_id'] ?? null;
        return $this->db->insert($this->table, $data);
    }

    public function update($id, $data) {
        return $this->db->update($this->table, $data, 'id = :id', ['id' => $id]);
    }

    public function updateStatus($id, $status) {
        $data = ['status' => $status];
        if ($status === 'completed') {
            $data['actual_completion'] = date('Y-m-d H:i:s');
        }
        return $this->db->update($this->table, $data, 'id = :id', ['id' => $id]);
    }

    public function delete($id) {
        return $this->db->delete($this->table, 'id = :id', ['id' => $id]);
    }

    public function getByVehicleId($vehicleId) {
        $sql = "SELECT jc.*, v.vehicle_number, v.brand, v.model
                FROM {$this->table} jc
                LEFT JOIN vehicles v ON jc.vehicle_id = v.id
                WHERE jc.vehicle_id = :vehicle_id
                ORDER BY jc.created_at DESC";
        return $this->db->select($sql, ['vehicle_id' => $vehicleId]);
    }

    public function getServices($jobCardId) {
        $sql = "SELECT jcs.*, s.service_name, s.description, s.base_price
                FROM job_card_services jcs
                LEFT JOIN services s ON jcs.service_id = s.id
                WHERE jcs.job_card_id = :job_card_id";
        return $this->db->select($sql, ['job_card_id' => $jobCardId]);
    }

    public function addService($jobCardId, $serviceId, $quantity = 1, $rate = null) {
        $service = $this->db->selectOne("SELECT base_price FROM services WHERE id = :id", ['id' => $serviceId]);
        $rate = $rate ?? $service['base_price'];
        $total = $rate * $quantity;

        $data = [
            'job_card_id' => $jobCardId,
            'service_id' => $serviceId,
            'quantity' => $quantity,
            'rate' => $rate,
            'total' => $total
        ];
        return $this->db->insert('job_card_services', $data);
    }

    public function removeService($id) {
        return $this->db->delete('job_card_services', 'id = :id', ['id' => $id]);
    }

    public function getParts($jobCardId) {
        $sql = "SELECT pu.*, p.part_number, p.part_name, p.brand
                FROM parts_used pu
                LEFT JOIN parts p ON pu.part_id = p.id
                WHERE pu.job_card_id = :job_card_id";
        return $this->db->select($sql, ['job_card_id' => $jobCardId]);
    }

    public function addPart($jobCardId, $partId, $quantity = 1) {
        $part = $this->db->selectOne("SELECT selling_price FROM parts WHERE id = :id", ['id' => $partId]);
        $rate = $part['selling_price'];
        $total = $rate * $quantity;

        $data = [
            'job_card_id' => $jobCardId,
            'part_id' => $partId,
            'quantity' => $quantity,
            'rate' => $rate,
            'total' => $total
        ];
        return $this->db->insert('parts_used', $data);
    }

    public function removePart($id) {
        return $this->db->delete('parts_used', 'id = :id', ['id' => $id]);
    }

    public function getJobCardTotal($jobCardId) {
        $servicesTotal = $this->db->selectOne("SELECT SUM(total) as total FROM job_card_services WHERE job_card_id = :job_card_id", ['job_card_id' => $jobCardId]);
        $partsTotal = $this->db->selectOne("SELECT SUM(total) as total FROM parts_used WHERE job_card_id = :job_card_id AND status = 'used'", ['job_card_id' => $jobCardId]);

        return [
            'services' => $servicesTotal['total'] ?? 0,
            'parts' => $partsTotal['total'] ?? 0,
            'total' => ($servicesTotal['total'] ?? 0) + ($partsTotal['total'] ?? 0)
        ];
    }

    public function getDashboardStats() {
        $stats = [];

        // Total job cards
        $result = $this->db->selectOne("SELECT COUNT(*) as count FROM {$this->table}");
        $stats['total_jobs'] = $result['count'];

        // Pending jobs
        $result = $this->db->selectOne("SELECT COUNT(*) as count FROM {$this->table} WHERE status = 'pending'");
        $stats['pending_jobs'] = $result['count'];

        // In progress jobs
        $result = $this->db->selectOne("SELECT COUNT(*) as count FROM {$this->table} WHERE status = 'in_progress'");
        $stats['in_progress_jobs'] = $result['count'];

        // Completed today
        $result = $this->db->selectOne("SELECT COUNT(*) as count FROM {$this->table} WHERE status = 'completed' AND DATE(actual_completion) = CURDATE()");
        $stats['completed_today'] = $result['count'];

        // Revenue today
        $result = $this->db->selectOne("SELECT SUM(total_amount) as total FROM invoices WHERE DATE(invoice_date) = CURDATE() AND payment_status = 'paid'");
        $stats['revenue_today'] = $result['total'] ?? 0;

        return $stats;
    }

    private function generateJobCardNumber() {
        $prefix = 'JC';
        $date = date('ymd');
        $sql = "SELECT COUNT(*) + 1 as num FROM {$this->table} WHERE job_card_number LIKE :prefix";
        $result = $this->db->selectOne($sql, ['prefix' => "{$prefix}{$date}%"]);
        $num = str_pad($result['num'], 4, '0', STR_PAD_LEFT);
        return "{$prefix}{$date}{$num}";
    }
}