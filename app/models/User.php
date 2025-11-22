// FILE: /app/models/User.php
<?php

require_once __DIR__ . '/../core/Model.php';

class User extends Model {
    protected $table = 'users';

    public function findByEmail($email) {
        return $this->first('email = :email', ['email' => $email]);
    }

    public function createUser($data) {
        if (isset($data['password'])) {
            $data['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
            unset($data['password']);
        }

        if (!isset($data['status'])) {
            $data['status'] = 'active';
        }

        return $this->create($data);
    }

    public function updatePassword($userId, $newPassword) {
        return $this->update($userId, [
            'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT)
        ]);
    }

    public function getTenantUsers($tenantId, $page = 1, $perPage = 20) {
        return $this->paginate($page, $perPage, 'tenant_id = :tenant_id', ['tenant_id' => $tenantId]);
    }

    public function getUsersByRole($tenantId, $role) {
        return $this->where('tenant_id = :tenant_id AND role = :role', [
            'tenant_id' => $tenantId,
            'role' => $role
        ]);
    }

    public function deactivateUser($userId) {
        return $this->update($userId, ['status' => 'inactive']);
    }

    public function activateUser($userId) {
        return $this->update($userId, ['status' => 'active']);
    }
}
