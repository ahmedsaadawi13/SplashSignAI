// FILE: /app/core/Auth.php
<?php

class Auth {
    private static $userKey = 'auth_user';
    private static $tenantKey = 'auth_tenant';

    public static function attempt($email, $password) {
        require_once __DIR__ . '/../models/User.php';

        $userModel = new User();
        $user = $userModel->findByEmail($email);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return false;
        }

        if ($user['status'] !== 'active') {
            return false;
        }

        self::login($user);
        return true;
    }

    public static function login($user) {
        session_regenerate_id(true);

        $_SESSION[self::$userKey] = [
            'id' => $user['id'],
            'tenant_id' => $user['tenant_id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'avatar_path' => $user['avatar_path'] ?? null
        ];

        if ($user['tenant_id']) {
            require_once __DIR__ . '/../models/Tenant.php';
            $tenantModel = new Tenant();
            $tenant = $tenantModel->findById($user['tenant_id']);

            if ($tenant) {
                $_SESSION[self::$tenantKey] = [
                    'id' => $tenant['id'],
                    'name' => $tenant['name'],
                    'code' => $tenant['code'],
                    'logo_path' => $tenant['logo_path'] ?? null,
                    'default_timezone' => $tenant['default_timezone'] ?? 'UTC'
                ];
            }
        }

        $db = Database::getInstance();
        $db->update('users',
            ['last_login_at' => date('Y-m-d H:i:s')],
            'id = :id',
            ['id' => $user['id']]
        );
    }

    public static function logout() {
        unset($_SESSION[self::$userKey]);
        unset($_SESSION[self::$tenantKey]);
        session_regenerate_id(true);
    }

    public static function check() {
        return isset($_SESSION[self::$userKey]);
    }

    public static function user() {
        return $_SESSION[self::$userKey] ?? null;
    }

    public static function id() {
        return self::user()['id'] ?? null;
    }

    public static function tenantId() {
        return self::user()['tenant_id'] ?? null;
    }

    public static function tenant() {
        return $_SESSION[self::$tenantKey] ?? null;
    }

    public static function role() {
        return self::user()['role'] ?? null;
    }

    public static function isPlatformAdmin() {
        return self::role() === 'platform_admin';
    }

    public static function isTenantAdmin() {
        return self::role() === 'tenant_admin';
    }

    public static function isDocumentManager() {
        return in_array(self::role(), ['tenant_admin', 'document_manager']);
    }

    public static function can($permission) {
        $role = self::role();

        $permissions = [
            'platform_admin' => ['*'],
            'tenant_admin' => ['manage_users', 'manage_templates', 'manage_workflows', 'manage_webhooks', 'manage_settings', 'create_envelopes', 'view_all_envelopes', 'manage_subscription'],
            'document_manager' => ['manage_templates', 'manage_workflows', 'create_envelopes', 'view_all_envelopes'],
            'standard_user' => ['create_envelopes', 'view_own_envelopes'],
            'signer_only' => ['sign_documents'],
            'viewer' => ['view_assigned_documents']
        ];

        if (!isset($permissions[$role])) {
            return false;
        }

        if (in_array('*', $permissions[$role])) {
            return true;
        }

        return in_array($permission, $permissions[$role]);
    }

    public static function requireAuth() {
        if (!self::check()) {
            header('Location: /auth/login');
            exit;
        }
    }

    public static function requireRole($roles) {
        self::requireAuth();

        if (!is_array($roles)) {
            $roles = [$roles];
        }

        if (!in_array(self::role(), $roles)) {
            http_response_code(403);
            die('Access denied: Insufficient permissions');
        }
    }

    public static function requirePermission($permission) {
        self::requireAuth();

        if (!self::can($permission)) {
            http_response_code(403);
            die('Access denied: Insufficient permissions');
        }
    }

    public static function loginViaApiKey($apiKey) {
        require_once __DIR__ . '/../models/ApiKey.php';

        $apiKeyModel = new ApiKey();
        $keyData = $apiKeyModel->findByKey($apiKey);

        if (!$keyData || !$keyData['is_active']) {
            return false;
        }

        $_SESSION['api_auth'] = [
            'tenant_id' => $keyData['tenant_id'],
            'api_key_id' => $keyData['id']
        ];

        return true;
    }

    public static function isApiAuthenticated() {
        return isset($_SESSION['api_auth']);
    }

    public static function getApiTenantId() {
        return $_SESSION['api_auth']['tenant_id'] ?? null;
    }
}
