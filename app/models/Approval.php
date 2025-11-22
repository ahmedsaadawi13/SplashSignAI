// FILE: /app/models/Approval.php
<?php

require_once __DIR__ . '/../core/Model.php';

class Approval extends Model {
    protected $table = 'approvals';

    public function createApproval($data) {
        if (!isset($data['status'])) {
            $data['status'] = 'pending';
        }

        return $this->create($data);
    }

    public function getEnvelopeApprovals($envelopeId) {
        return $this->where('envelope_id = :envelope_id', ['envelope_id' => $envelopeId]);
    }

    public function getPendingApprovals($userId) {
        return $this->where(
            'approver_user_id = :user_id AND status = \'pending\'',
            ['user_id' => $userId]
        );
    }

    public function approve($id, $userId, $comment = '') {
        return $this->update($id, [
            'status' => 'approved',
            'decision_comment' => $comment,
            'decided_at' => date('Y-m-d H:i:s')
        ]);
    }

    public function reject($id, $userId, $comment = '') {
        return $this->update($id, [
            'status' => 'rejected',
            'decision_comment' => $comment,
            'decided_at' => date('Y-m-d H:i:s')
        ]);
    }

    public function areAllApproved($envelopeId) {
        $sql = "SELECT COUNT(*) FROM {$this->table}
                WHERE envelope_id = :envelope_id
                AND status = 'pending'";

        $pending = $this->db->fetchColumn($sql, ['envelope_id' => $envelopeId]);

        return $pending == 0;
    }
}
