// FILE: /app/models/Payment.php
<?php

require_once __DIR__ . '/../core/Model.php';

class Payment extends Model {
    protected $table = 'payments';

    public function createPayment($data) {
        if (!isset($data['paid_at'])) {
            $data['paid_at'] = date('Y-m-d H:i:s');
        }

        return $this->create($data);
    }

    public function getTenantPayments($tenantId) {
        return $this->where(
            'tenant_id = :tenant_id ORDER BY paid_at DESC',
            ['tenant_id' => $tenantId]
        );
    }

    public function getInvoicePayments($invoiceId) {
        return $this->where('invoice_id = :invoice_id', ['invoice_id' => $invoiceId]);
    }

    public function getTotalPaid($tenantId, $startDate = null, $endDate = null) {
        $where = 'tenant_id = :tenant_id';
        $params = ['tenant_id' => $tenantId];

        if ($startDate) {
            $where .= ' AND paid_at >= :start_date';
            $params['start_date'] = $startDate;
        }

        if ($endDate) {
            $where .= ' AND paid_at <= :end_date';
            $params['end_date'] = $endDate;
        }

        $sql = "SELECT SUM(amount) FROM {$this->table} WHERE $where";

        return $this->db->fetchColumn($sql, $params) ?? 0;
    }
}
