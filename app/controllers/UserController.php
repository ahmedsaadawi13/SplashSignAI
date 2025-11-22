// FILE: /app/controllers/UserController.php
<?php

require_once __DIR__ . '/../core/Controller.php';

class UserController extends Controller {
    public function index() {
        Auth::requirePermission('manage_users');

        require_once __DIR__ . '/../models/User.php';

        $tenantId = Auth::tenantId();
        $page = $this->request->getQuery('page', 1);

        $userModel = new User();
        $users = $userModel->getTenantUsers($tenantId, $page, 20);

        return $this->view('users/index', [
            'users' => $users['data'],
            'pagination' => $users
        ]);
    }

    public function store() {
        Auth::requirePermission('manage_users');

        $name = $this->request->getBody('name');
        $email = $this->request->getBody('email');
        $role = $this->request->getBody('role');
        $password = $this->request->getBody('password');

        try {
            require_once __DIR__ . '/../models/User.php';

            $userModel = new User();
            $userId = $userModel->createUser([
                'tenant_id' => Auth::tenantId(),
                'name' => $name,
                'email' => $email,
                'role' => $role,
                'password' => $password
            ]);

            $this->logActivity('user', $userId, 'created', "Created user: $name");

            if ($this->request->isAjax()) {
                return $this->success(['user_id' => $userId]);
            }

            return $this->redirect('/users');

        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }
}
