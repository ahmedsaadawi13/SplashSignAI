// FILE: /app/controllers/TenantController.php
<?php

require_once __DIR__ . '/../core/Controller.php';

class TenantController extends Controller {
    public function index() {
        Auth::requireRole('platform_admin');

        require_once __DIR__ . '/../models/Tenant.php';

        $tenantModel = new Tenant();
        $tenants = $tenantModel->all();

        return $this->view('tenants/index', ['tenants' => $tenants]);
    }

    public function settings() {
        Auth::requireRole(['tenant_admin']);

        require_once __DIR__ . '/../models/Tenant.php';

        $tenantId = Auth::tenantId();
        $tenantModel = new Tenant();
        $tenant = $tenantModel->find($tenantId);

        return $this->view('tenants/settings', ['tenant' => $tenant]);
    }

    public function updateSettings() {
        Auth::requireRole(['tenant_admin']);

        $name = $this->request->getBody('name');
        $phone = $this->request->getBody('phone');
        $address = $this->request->getBody('address');

        try {
            require_once __DIR__ . '/../models/Tenant.php';

            $tenantId = Auth::tenantId();
            $tenantModel = new Tenant();

            $tenantModel->update($tenantId, [
                'name' => $name,
                'phone' => $phone,
                'address' => $address
            ]);

            $this->logActivity('tenant', $tenantId, 'updated', 'Updated tenant settings');

            return $this->redirect('/tenant/settings');

        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }
}
