// FILE: /app/controllers/AuthController.php
<?php

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/User.php';

class AuthController extends Controller {
    public function showLogin() {
        if (Auth::check()) {
            return $this->redirect('/dashboard');
        }

        $viewInstance = new View();
        $viewInstance->setLayout('layouts/auth');
        return $viewInstance->render('auth/login');
    }

    public function login() {
        $email = $this->request->getBody('email');
        $password = $this->request->getBody('password');

        $errors = [];

        if (!$email || !$password) {
            $errors[] = 'Email and password are required';
        }

        if (empty($errors)) {
            if (Auth::attempt($email, $password)) {
                require_once __DIR__ . '/../helpers/LoggerHelper.php';
                LoggerHelper::security('login_success', "User: $email");

                return $this->redirect('/dashboard');
            } else {
                $errors[] = 'Invalid email or password';
                require_once __DIR__ . '/../helpers/LoggerHelper.php';
                LoggerHelper::security('login_failed', "User: $email");
            }
        }

        $viewInstance = new View();
        $viewInstance->setLayout('layouts/auth');
        return $viewInstance->render('auth/login', ['errors' => $errors, 'email' => $email]);
    }

    public function logout() {
        Auth::logout();
        return $this->redirect('/auth/login');
    }

    public function showRegister() {
        $viewInstance = new View();
        $viewInstance->setLayout('layouts/auth');
        return $viewInstance->render('auth/register');
    }

    public function register() {
        $name = $this->request->getBody('name');
        $email = $this->request->getBody('email');
        $password = $this->request->getBody('password');
        $companyName = $this->request->getBody('company_name');

        $validation = $this->validate([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'company_name' => $companyName
        ], [
            'name' => 'required|min:2',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8',
            'company_name' => 'required|min:2'
        ]);

        if (!$validation) {
            require_once __DIR__ . '/../helpers/ValidationHelper.php';
            $viewInstance = new View();
            $viewInstance->setLayout('layouts/auth');
            return $viewInstance->render('auth/register', [
                'errors' => ValidationHelper::getErrors(),
                'name' => $name,
                'email' => $email,
                'company_name' => $companyName
            ]);
        }

        try {
            require_once __DIR__ . '/../models/Tenant.php';

            $db = Database::getInstance();
            $db->beginTransaction();

            $tenantModel = new Tenant();
            $tenantId = $tenantModel->createTenant([
                'name' => $companyName,
                'primary_contact_name' => $name,
                'primary_contact_email' => $email,
                'status' => 'active'
            ]);

            $userModel = new User();
            $userId = $userModel->createUser([
                'tenant_id' => $tenantId,
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'role' => 'tenant_admin',
                'status' => 'active'
            ]);

            require_once __DIR__ . '/../models/Plan.php';
            require_once __DIR__ . '/../models/TenantSubscription.php';

            $planModel = new Plan();
            $plans = $planModel->getActivePlans();
            $starterPlan = $plans[0] ?? null;

            if ($starterPlan) {
                $subscriptionModel = new TenantSubscription();
                $subscriptionModel->createSubscription([
                    'tenant_id' => $tenantId,
                    'plan_id' => $starterPlan['id'],
                    'status' => 'trialing',
                    'start_date' => date('Y-m-d H:i:s'),
                    'renewal_date' => date('Y-m-d H:i:s', strtotime('+30 days'))
                ]);
            }

            require_once __DIR__ . '/../models/TenantUsage.php';
            $usageModel = new TenantUsage();
            $usageModel->getUsage($tenantId);

            $db->commit();

            $user = $userModel->find($userId);
            Auth::login($user);

            require_once __DIR__ . '/../helpers/LoggerHelper.php';
            LoggerHelper::info('Auth', "New tenant registered: $companyName");

            return $this->redirect('/dashboard');

        } catch (Exception $e) {
            $db->rollBack();

            require_once __DIR__ . '/../helpers/LoggerHelper.php';
            LoggerHelper::error('Auth', "Registration failed: " . $e->getMessage());

            $viewInstance = new View();
            $viewInstance->setLayout('layouts/auth');
            return $viewInstance->render('auth/register', [
                'errors' => ['Registration failed. Please try again.'],
                'name' => $name,
                'email' => $email,
                'company_name' => $companyName
            ]);
        }
    }
}
