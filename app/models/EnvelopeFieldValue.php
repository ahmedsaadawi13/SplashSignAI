// FILE: /app/models/EnvelopeFieldValue.php
<?php

require_once __DIR__ . '/../core/Model.php';

class EnvelopeFieldValue extends Model {
    protected $table = 'envelope_field_values';

    public function saveFieldValue($data) {
        $existing = $this->first(
            'envelope_id = :envelope_id AND field_id = :field_id AND signer_id = :signer_id',
            [
                'envelope_id' => $data['envelope_id'],
                'field_id' => $data['field_id'],
                'signer_id' => $data['signer_id'] ?? null
            ]
        );

        if ($existing) {
            return $this->update($existing['id'], [
                'value_text' => $data['value_text'],
                'captured_at' => date('Y-m-d H:i:s')
            ]);
        }

        if (!isset($data['captured_at'])) {
            $data['captured_at'] = date('Y-m-d H:i:s');
        }

        return $this->create($data);
    }

    public function getEnvelopeFieldValues($envelopeId) {
        return $this->where('envelope_id = :envelope_id', ['envelope_id' => $envelopeId]);
    }

    public function getSignerFieldValues($envelopeId, $signerId) {
        return $this->where(
            'envelope_id = :envelope_id AND signer_id = :signer_id',
            ['envelope_id' => $envelopeId, 'signer_id' => $signerId]
        );
    }
}
