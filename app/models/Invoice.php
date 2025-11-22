// FILE: /app/models/Invoice.php
<?php

require_once __DIR__ . '/../core/Model.php';

class Invoice extends Model {
    protected $table = 'invoices';

    public function createInvoice($data) {
        if (!isset($data['status'])) {
            $data['status'] = 'unpaid';
        }

        if (!isset($data['currency'])) {
            $data['currency'] = 'USD';
        }

        return $this->create($data);
    }

    public function getTenantInvoices($tenantId, $status = null) {
        $where = 'tenant_id = :tenant_id';
        $params = ['tenant_id' => $tenantId];

        if ($status) {
            $where .= ' AND status = :status';
            $params['status'] = $status;
        }

        $where .= ' ORDER BY created_at DESC';

        return $this->where($where, $params);
    }

    public function markAsPaid($id) {
        return $this->update($id, ['status' => 'paid']);
    }

    public function markAsOverdue($id) {
        return $this->update($id, ['status' => 'overdue']);
    }

    public function getOverdueInvoices() {
        return $this->where(
            'status = \'unpaid\' AND due_date < :today',
            ['today' => date('Y-m-d')]
        );
    }

    public function getTotalDue($tenantId) {
        $sql = "SELECT SUM(amount) FROM {$this->table}
                WHERE tenant_id = :tenant_id
                AND status IN ('unpaid', 'overdue')";

        return $this->db->fetchColumn($sql, ['tenant_id' => $tenantId]) ?? 0;
    }
}
