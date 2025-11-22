// FILE: /app/models/EnvelopeDocument.php
<?php

require_once __DIR__ . '/../core/Model.php';

class EnvelopeDocument extends Model {
    protected $table = 'envelope_documents';

    public function createDocument($data) {
        if (!isset($data['version_number'])) {
            $data['version_number'] = 1;
        }

        return $this->create($data);
    }

    public function getEnvelopeDocuments($envelopeId) {
        return $this->where('envelope_id = :envelope_id ORDER BY version_number DESC', [
            'envelope_id' => $envelopeId
        ]);
    }

    public function getLatestDocument($envelopeId) {
        return $this->first(
            'envelope_id = :envelope_id ORDER BY version_number DESC',
            ['envelope_id' => $envelopeId]
        );
    }
}
