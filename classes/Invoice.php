<?php
/**
 * Invoice Class
 * Handles invoice operations
 */

class Invoice {
    private $db;
    private $table = 'invoices';

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function getAll($status = null) {
        if ($status) {
            $sql = "SELECT i.*, jc.job_card_number, v.vehicle_number, c.name as customer_name
                    FROM {$this->table} i
                    LEFT JOIN job_cards jc ON i.job_card_id = jc.id
                    LEFT JOIN vehicles v ON jc.vehicle_id = v.id
                    LEFT JOIN customers c ON jc.customer_id = c.id
                    WHERE i.payment_status = :status
                    ORDER BY i.invoice_date DESC";
            return $this->db->select($sql, ['status' => $status]);
        }
        $sql = "SELECT i.*, jc.job_card_number, v.vehicle_number, c.name as customer_name
                FROM {$this->table} i
                LEFT JOIN job_cards jc ON i.job_card_id = jc.id
                LEFT JOIN vehicles v ON jc.vehicle_id = v.id
                LEFT JOIN customers c ON jc.customer_id = c.id
                ORDER BY i.invoice_date DESC";
        return $this->db->select($sql);
    }

    public function getById($id) {
        $sql = "SELECT i.*, jc.job_card_number, jc.service_type, jc.complaint, v.vehicle_number, v.brand, v.model,
                c.name as customer_name, c.phone as customer_phone, c.address as customer_address,
                u.full_name as created_by_name
                FROM {$this->table} i
                LEFT JOIN job_cards jc ON i.job_card_id = jc.id
                LEFT JOIN vehicles v ON jc.vehicle_id = v.id
                LEFT JOIN customers c ON jc.customer_id = c.id
                LEFT JOIN users u ON i.created_by = u.id
                WHERE i.id = :id";
        return $this->db->selectOne($sql, ['id' => $id]);
    }

    public function getByJobCardId($jobCardId) {
        $sql = "SELECT * FROM {$this->table} WHERE job_card_id = :job_card_id";
        return $this->db->selectOne($sql, ['job_card_id' => $jobCardId]);
    }

    public function create($data) {
        $data['invoice_number'] = $this->generateInvoiceNumber();
        $data['created_by'] = $_SESSION['user_id'] ?? null;
        return $this->db->insert($this->table, $data);
    }

    public function update($id, $data) {
        return $this->db->update($this->table, $data, 'id = :id', ['id' => $id]);
    }

    public function delete($id) {
        return $this->db->delete($this->table, 'id = :id', ['id' => $id]);
    }

    public function recordPayment($invoiceId, $amount, $method, $reference = null) {
        $data = [
            'invoice_id' => $invoiceId,
            'amount' => $amount,
            'payment_method' => $method,
            'payment_reference' => $reference,
            'payment_date' => date('Y-m-d')
        ];
        $this->db->insert('payments', $data);

        // Update invoice payment status
        $invoice = $this->getById($invoiceId);
        $paid = $this->getPaidAmount($invoiceId);
        $total = $invoice['total_amount'];

        if ($paid >= $total) {
            $this->update($invoiceId, ['payment_status' => 'paid', 'payment_date' => date('Y-m-d'), 'payment_method' => $method]);
        } elseif ($paid > 0) {
            $this->update($invoiceId, ['payment_status' => 'partial', 'payment_date' => date('Y-m-d'), 'payment_method' => $method]);
        }
    }

    public function getPaidAmount($invoiceId) {
        $sql = "SELECT SUM(amount) as total FROM payments WHERE invoice_id = :invoice_id";
        $result = $this->db->selectOne($sql, ['invoice_id' => $invoiceId]);
        return $result['total'] ?? 0;
    }

    public function getPayments($invoiceId) {
        $sql = "SELECT * FROM payments WHERE invoice_id = :invoice_id ORDER BY payment_date DESC";
        return $this->db->select($sql, ['invoice_id' => $invoiceId]);
    }

    public function getInvoiceItems($jobCardId) {
        $items = [];

        // Get services
        $sql = "SELECT jcs.quantity, jcs.rate, jcs.total, s.service_name
                FROM job_card_services jcs
                LEFT JOIN services s ON jcs.service_id = s.id
                WHERE jcs.job_card_id = :job_card_id";
        $services = $this->db->select($sql, ['job_card_id' => $jobCardId]);
        foreach ($services as $service) {
            $items[] = [
                'description' => $service['service_name'],
                'quantity' => $service['quantity'],
                'rate' => $service['rate'],
                'total' => $service['total'],
                'type' => 'service'
            ];
        }

        // Get parts
        $sql = "SELECT pu.quantity, pu.rate, pu.total, p.part_name
                FROM parts_used pu
                LEFT JOIN parts p ON pu.part_id = p.id
                WHERE pu.job_card_id = :job_card_id AND pu.status = 'used'";
        $parts = $this->db->select($sql, ['job_card_id' => $jobCardId]);
        foreach ($parts as $part) {
            $items[] = [
                'description' => $part['part_name'],
                'quantity' => $part['quantity'],
                'rate' => $part['rate'],
                'total' => $part['total'],
                'type' => 'part'
            ];
        }

        return $items;
    }

    public function getSalesReport($startDate, $endDate) {
        $sql = "SELECT i.*, jc.job_card_number, v.vehicle_number, c.name as customer_name
                FROM {$this->table} i
                LEFT JOIN job_cards jc ON i.job_card_id = jc.id
                LEFT JOIN vehicles v ON jc.vehicle_id = v.id
                LEFT JOIN customers c ON jc.customer_id = c.id
                WHERE i.invoice_date BETWEEN :start_date AND :end_date
                ORDER BY i.invoice_date DESC";
        return $this->db->select($sql, ['start_date' => $startDate, 'end_date' => $endDate]);
    }

    public function getRevenueStats($startDate, $endDate) {
        $sql = "SELECT 
                    SUM(total_amount) as total_sales,
                    SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END) as collected,
                    SUM(CASE WHEN payment_status = 'pending' THEN total_amount ELSE 0 END) as pending,
                    SUM(CASE WHEN payment_status = 'partial' THEN total_amount ELSE 0 END) as partial
                FROM {$this->table}
                WHERE invoice_date BETWEEN :start_date AND :end_date";
        return $this->db->selectOne($sql, ['start_date' => $startDate, 'end_date' => $endDate]);
    }

    private function generateInvoiceNumber() {
        $prefix = 'INV';
        $date = date('ymd');
        $sql = "SELECT COUNT(*) + 1 as num FROM {$this->table} WHERE invoice_number LIKE :prefix";
        $result = $this->db->selectOne($sql, ['prefix' => "{$prefix}{$date}%"]);
        $num = str_pad($result['num'], 4, '0', STR_PAD_LEFT);
        return "{$prefix}{$date}{$num}";
    }
}