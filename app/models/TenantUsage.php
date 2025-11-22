// FILE: /app/models/TenantUsage.php
<?php

require_once __DIR__ . '/../core/Model.php';

class TenantUsage extends Model {
    protected $table = 'tenant_usage';
    protected $primaryKey = 'tenant_id';

    public function getUsage($tenantId) {
        $usage = $this->first('tenant_id = :tenant_id', ['tenant_id' => $tenantId]);

        if (!$usage) {
            $this->create([
                'tenant_id' => $tenantId,
                'envelopes_sent_this_month' => 0,
                'api_calls_this_month' => 0,
                'ai_pages_processed_this_month' => 0,
                'storage_bytes_used' => 0
            ]);

            $usage = $this->first('tenant_id = :tenant_id', ['tenant_id' => $tenantId]);
        }

        return $usage;
    }

    public function increment($tenantId, $field, $amount = 1) {
        $fieldMap = [
            'envelopes' => 'envelopes_sent_this_month',
            'api_calls' => 'api_calls_this_month',
            'ai_pages' => 'ai_pages_processed_this_month',
            'storage' => 'storage_bytes_used'
        ];

        $dbField = $fieldMap[$field] ?? $field;

        $usage = $this->getUsage($tenantId);

        $sql = "UPDATE {$this->table}
                SET $dbField = $dbField + :amount,
                    updated_at = :updated_at
                WHERE tenant_id = :tenant_id";

        return $this->db->query($sql, [
            'amount' => $amount,
            'updated_at' => date('Y-m-d H:i:s'),
            'tenant_id' => $tenantId
        ])->rowCount();
    }

    public function resetMonthlyUsage($tenantId) {
        return $this->db->update(
            $this->table,
            [
                'envelopes_sent_this_month' => 0,
                'api_calls_this_month' => 0,
                'ai_pages_processed_this_month' => 0,
                'updated_at' => date('Y-m-d H:i:s')
            ],
            'tenant_id = :tenant_id',
            ['tenant_id' => $tenantId]
        );
    }

    public function resetAllMonthlyUsage() {
        $sql = "UPDATE {$this->table}
                SET envelopes_sent_this_month = 0,
                    api_calls_this_month = 0,
                    ai_pages_processed_this_month = 0,
                    updated_at = :updated_at";

        return $this->db->query($sql, ['updated_at' => date('Y-m-d H:i:s')])->rowCount();
    }
}
