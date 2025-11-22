// FILE: /app/models/ApiKey.php
<?php

require_once __DIR__ . '/../core/Model.php';

class ApiKey extends Model {
    protected $table = 'tenant_api_keys';

    public function createApiKey($data) {
        if (!isset($data['api_key'])) {
            $data['api_key'] = $this->generateApiKey();
        }

        if (!isset($data['is_active'])) {
            $data['is_active'] = 1;
        }

        return $this->create($data);
    }

    private function generateApiKey() {
        $prefix = 'sk_live_';
        $key = $prefix . bin2hex(random_bytes(32));

        while ($this->findByKey($key)) {
            $key = $prefix . bin2hex(random_bytes(32));
        }

        return $key;
    }

    public function findByKey($apiKey) {
        return $this->first('api_key = :api_key', ['api_key' => $apiKey]);
    }

    public function getTenantApiKeys($tenantId) {
        return $this->where('tenant_id = :tenant_id', ['tenant_id' => $tenantId]);
    }

    public function deactivate($id) {
        return $this->update($id, ['is_active' => 0]);
    }

    public function activate($id) {
        return $this->update($id, ['is_active' => 1]);
    }

    public function regenerate($id) {
        return $this->update($id, [
            'api_key' => $this->generateApiKey()
        ]);
    }
}
