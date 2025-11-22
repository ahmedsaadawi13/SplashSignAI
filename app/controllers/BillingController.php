// FILE: /app/controllers/BillingController.php
<?php

require_once __DIR__ . '/../core/Controller.php';

class BillingController extends Controller {
    public function index() {
        Auth::requireRole(['tenant_admin']);

        require_once __DIR__ . '/../models/Invoice.php';
        require_once __DIR__ . '/../models/Payment.php';

        $tenantId = Auth::tenantId();

        $invoiceModel = new Invoice();
        $invoices = $invoiceModel->getTenantInvoices($tenantId);

        $paymentModel = new Payment();
        $payments = $paymentModel->getTenantPayments($tenantId);

        return $this->view('billing/index', [
            'invoices' => $invoices,
            'payments' => $payments
        ]);
    }
}
