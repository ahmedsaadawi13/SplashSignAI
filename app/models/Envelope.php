// FILE: /app/models/Envelope.php
<?php

require_once __DIR__ . '/../core/Model.php';

class Envelope extends Model {
    protected $table = 'envelopes';

    public function createEnvelope($data) {
        if (!isset($data['envelope_number'])) {
            $data['envelope_number'] = $this->generateEnvelopeNumber($data['tenant_id']);
        }

        if (!isset($data['status'])) {
            $data['status'] = 'draft';
        }

        $data['created_by_user_id'] = Auth::id();

        return $this->create($data);
    }

    private function generateEnvelopeNumber($tenantId) {
        $year = date('Y');
        $prefix = "ENV-{$year}-";

        $sql = "SELECT envelope_number FROM {$this->table}
                WHERE tenant_id = :tenant_id
                AND envelope_number LIKE :pattern
                ORDER BY id DESC LIMIT 1";

        $lastEnvelope = $this->db->fetchOne($sql, [
            'tenant_id' => $tenantId,
            'pattern' => $prefix . '%'
        ]);

        if ($lastEnvelope) {
            $lastNumber = intval(substr($lastEnvelope['envelope_number'], strlen($prefix)));
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . str_pad($newNumber, 6, '0', STR_PAD_LEFT);
    }

    public function findByEnvelopeNumber($envelopeNumber, $tenantId) {
        return $this->first(
            'envelope_number = :envelope_number AND tenant_id = :tenant_id',
            ['envelope_number' => $envelopeNumber, 'tenant_id' => $tenantId]
        );
    }

    public function getTenantEnvelopes($tenantId, $status = null, $page = 1, $perPage = 20) {
        $where = 'tenant_id = :tenant_id';
        $params = ['tenant_id' => $tenantId];

        if ($status) {
            $where .= ' AND status = :status';
            $params['status'] = $status;
        }

        $where .= ' ORDER BY created_at DESC';

        return $this->paginate($page, $perPage, $where, $params);
    }

    public function getUserEnvelopes($userId, $status = null, $page = 1, $perPage = 20) {
        $where = 'created_by_user_id = :user_id';
        $params = ['user_id' => $userId];

        if ($status) {
            $where .= ' AND status = :status';
            $params['status'] = $status;
        }

        $where .= ' ORDER BY created_at DESC';

        return $this->paginate($page, $perPage, $where, $params);
    }

    public function updateStatus($id, $status) {
        $data = ['status' => $status];

        if ($status === 'completed') {
            $data['completed_at'] = date('Y-m-d H:i:s');
        }

        return $this->update($id, $data);
    }

    public function getEnvelopeStats($tenantId, $startDate = null, $endDate = null) {
        $where = 'tenant_id = :tenant_id';
        $params = ['tenant_id' => $tenantId];

        if ($startDate) {
            $where .= ' AND created_at >= :start_date';
            $params['start_date'] = $startDate;
        }

        if ($endDate) {
            $where .= ' AND created_at <= :end_date';
            $params['end_date'] = $endDate;
        }

        $total = $this->count($where, $params);

        $statuses = ['draft', 'sent', 'in_progress', 'completed', 'canceled', 'expired'];
        $stats = ['total' => $total];

        foreach ($statuses as $status) {
            $statusWhere = $where . ' AND status = :status';
            $statusParams = array_merge($params, ['status' => $status]);
            $stats[$status] = $this->count($statusWhere, $statusParams);
        }

        return $stats;
    }
}
