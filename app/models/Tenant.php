// FILE: /app/models/Tenant.php
<?php

require_once __DIR__ . '/../core/Model.php';

class Tenant extends Model {
    protected $table = 'tenants';

    public function findById($id) {
        return $this->find($id);
    }

    public function findByCode($code) {
        return $this->first('code = :code', ['code' => $code]);
    }

    public function createTenant($data) {
        if (!isset($data['code'])) {
            $data['code'] = $this->generateTenantCode($data['name']);
        }

        if (!isset($data['status'])) {
            $data['status'] = 'active';
        }

        if (!isset($data['default_timezone'])) {
            $data['default_timezone'] = 'UTC';
        }

        if (!isset($data['default_language'])) {
            $data['default_language'] = 'en';
        }

        if (!isset($data['default_currency'])) {
            $data['default_currency'] = 'USD';
        }

        return $this->create($data);
    }

    private function generateTenantCode($name) {
        $code = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $name), 0, 6));
        $code .= rand(100, 999);

        while ($this->findByCode($code)) {
            $code = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $name), 0, 6));
            $code .= rand(100, 999);
        }

        return $code;
    }

    public function getActiveTenants() {
        return $this->where('status = :status', ['status' => 'active']);
    }

    public function deactivate($id) {
        return $this->update($id, ['status' => 'inactive']);
    }

    public function activate($id) {
        return $this->update($id, ['status' => 'active']);
    }
}
