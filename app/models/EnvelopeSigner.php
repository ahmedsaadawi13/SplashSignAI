// FILE: /app/models/EnvelopeSigner.php
<?php

require_once __DIR__ . '/../core/Model.php';

class EnvelopeSigner extends Model {
    protected $table = 'envelope_signers';

    public function createSigner($data) {
        if (!isset($data['status'])) {
            $data['status'] = 'pending';
        }

        if (!isset($data['signing_url_token'])) {
            $data['signing_url_token'] = bin2hex(random_bytes(32));
        }

        return $this->create($data);
    }

    public function getEnvelopeSigners($envelopeId) {
        return $this->where(
            'envelope_id = :envelope_id ORDER BY signing_order',
            ['envelope_id' => $envelopeId]
        );
    }

    public function findByToken($token) {
        return $this->first('signing_url_token = :token', ['token' => $token]);
    }

    public function updateSignerStatus($id, $status) {
        $data = ['status' => $status];

        if ($status === 'signed') {
            $data['signed_at'] = date('Y-m-d H:i:s');
        }

        return $this->update($id, $data);
    }

    public function markAsViewed($id) {
        $signer = $this->find($id);
        if ($signer && $signer['status'] === 'pending') {
            return $this->update($id, ['status' => 'viewed']);
        }
        return false;
    }

    public function declineSigner($id, $reason) {
        return $this->update($id, [
            'status' => 'declined',
            'declined_reason' => $reason
        ]);
    }

    public function getNextPendingSigner($envelopeId) {
        return $this->first(
            'envelope_id = :envelope_id AND status IN (\'pending\', \'viewed\') ORDER BY signing_order',
            ['envelope_id' => $envelopeId]
        );
    }

    public function areAllSignersSigned($envelopeId) {
        $sql = "SELECT COUNT(*) FROM {$this->table}
                WHERE envelope_id = :envelope_id
                AND status NOT IN ('signed', 'declined')";

        $pending = $this->db->fetchColumn($sql, ['envelope_id' => $envelopeId]);

        return $pending == 0;
    }
}
