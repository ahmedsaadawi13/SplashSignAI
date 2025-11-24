# SplashSignAI

**Multi-Tenant AI-Powered E-Signature & Document Management SaaS Platform**

A complete, production-ready e-signature and document workflow platform built with PHP and MySQL, featuring AI-powered document processing, multi-tenant architecture, subscription management, and comprehensive API support.

---

## 🎯 Overview

SplashSignAI is a feature-rich, enterprise-grade document signing and workflow automation platform similar to DocuSign, PandaDoc, and Formstack Documents. It provides:

- **Multi-tenant SaaS architecture** - Single database, fully isolated tenant data
- **E-Signature workflows** - Complete signing experience with role-based signing orders
- **AI Document Processing** - Extract data, classify documents, auto-map fields
- **Document Templates** - Reusable templates with customizable fields
- **Approval Workflows** - Multi-step approval processes
- **Webhooks** - Real-time event notifications with HMAC signatures
- **REST API** - Full programmatic access with API key authentication
- **Subscription & Billing** - Plans, usage tracking, quota enforcement
- **Activity Logging** - Complete audit trail for compliance

---

## 🏗️ Tech Stack

- **Backend**: PHP 7.0+ (compatible with PHP 7.x - 8.x)
- **Database**: MySQL 5.7+ / MariaDB 10.2+ (InnoDB)
- **Architecture**: Custom lightweight MVC (NO frameworks)
- **Frontend**: Vanilla JavaScript, HTML5, CSS3
- **Security**: Password hashing, CSRF protection, prepared statements, role-based access control

---

## 📁 Project Structure

```
SplashSignAI/
├── app/
│   ├── core/               # Core MVC framework
│   │   ├── Router.php
│   │   ├── Controller.php
│   │   ├── Model.php
│   │   ├── View.php
│   │   ├── Database.php
│   │   ├── Auth.php
│   │   ├── Request.php
│   │   ├── Response.php
│   │   └── CSRF.php
│   ├── controllers/        # Application controllers
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── EnvelopeController.php
│   │   ├── SignController.php
│   │   ├── TemplateController.php
│   │   ├── ApiController.php
│   │   └── ...
│   ├── models/             # Data models
│   │   ├── User.php
│   │   ├── Tenant.php
│   │   ├── Envelope.php
│   │   ├── EnvelopeSigner.php
│   │   └── ...
│   ├── views/              # HTML view templates
│   │   ├── layouts/
│   │   ├── auth/
│   │   ├── dashboard/
│   │   ├── envelopes/
│   │   └── ...
│   └── helpers/            # Helper classes
│       ├── AIHelper.php
│       ├── PdfHelper.php
│       ├── WebhookHelper.php
│       ├── ValidationHelper.php
│       ├── FileUploadHelper.php
│       └── LoggerHelper.php
├── config/                 # Configuration files
│   ├── app.php
│   ├── database.php
│   └── routes.php
├── public/                 # Web root
│   ├── index.php
│   ├── .htaccess
│   └── assets/
│       ├── css/
│       └── js/
├── storage/
│   ├── uploads/            # User uploads (templates, envelopes)
│   └── logs/               # Application logs
├── tests/                  # Test scripts
├── database.sql            # Database schema + seed data
├── .env.example            # Environment configuration template
└── README.md
```

---

## 🚀 Installation & Setup

### Requirements

- PHP 7.0 or higher (tested on PHP 7.0 - 8.3)
- MySQL 5.7+ or MariaDB 10.2+
- Apache or Nginx web server
- mod_rewrite enabled (for Apache)

### Required PHP Extensions

- PDO
- pdo_mysql
- mbstring
- openssl
- json
- fileinfo
- gd or imagick (optional, for image processing)

### Step 1: Clone the Repository

```bash
git clone https://github.com/ahmedsaadawi13/SplashSignAI.git
cd SplashSignAI
```

### Step 2: Configure Environment

Copy the example environment file:

```bash
cp .env.example .env
```

Edit `.env` and configure your database:

```env
DB_HOST=localhost
DB_NAME=splashsignai
DB_USER=root
DB_PASS=your_password
```

### Step 3: Create Database

Create a new MySQL database:

```sql
CREATE DATABASE splashsignai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Import the schema and seed data:

```bash
mysql -u root -p splashsignai < database.sql
```

### Step 4: Configure Web Server

#### Apache Configuration

Create a virtual host:

```apache
<VirtualHost *:80>
    ServerName splashsignai.local
    DocumentRoot /path/to/SplashSignAI/public

    <Directory /path/to/SplashSignAI/public>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/splashsignai_error.log
    CustomLog ${APACHE_LOG_DIR}/splashsignai_access.log combined
</VirtualHost>
```

Enable the site and restart Apache:

```bash
sudo a2ensite splashsignai
sudo systemctl restart apache2
```

#### Nginx Configuration

```nginx
server {
    listen 80;
    server_name splashsignai.local;
    root /path/to/SplashSignAI/public;

    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.ht {
        deny all;
    }
}
```

### Step 5: Set Permissions

```bash
chmod -R 775 storage/
chmod -R 775 storage/uploads
chmod -R 775 storage/logs
```

### Step 6: Access the Application

Open your browser and navigate to:

```
http://splashsignai.local
```

---

## 🔐 Default Login Credentials

### Platform Admin
- **Email**: admin@splashsignai.com
- **Password**: admin123

### Demo Tenant 1 (Acme Legal Partners)
- **Email**: john@acmelegal.com
- **Password**: admin123

### Demo Tenant 2 (Skyline Realty Group)
- **Email**: emily@skylinerealty.com
- **Password**: admin123

**⚠️ IMPORTANT**: Change these passwords in production!

---

## 👥 User Roles & Permissions

| Role | Description | Key Permissions |
|------|-------------|-----------------|
| **platform_admin** | SaaS platform owner | Manage all tenants, plans, system settings |
| **tenant_admin** | Account owner | Manage users, templates, webhooks, subscription |
| **document_manager** | Template & workflow manager | Create templates, manage workflows |
| **standard_user** | Regular user | Create/send envelopes, view own documents |
| **signer_only** | External signer | Sign assigned documents only |
| **viewer** | Read-only access | View assigned documents |

---

## 📦 Subscription Plans

Three built-in plans with customizable limits:

### Starter ($29/month)
- 5 users
- 10 templates
- 100 envelopes/month
- 1GB storage
- 1,000 API calls/month
- 100 AI pages/month

### Professional ($79/month)
- 20 users
- 50 templates
- 500 envelopes/month
- 10GB storage
- 5,000 API calls/month
- 500 AI pages/month
- **Features**: Advanced workflows, bulk sending, API access, webhooks, branding, AI extraction

### Enterprise ($199/month)
- Unlimited users
- Unlimited templates
- Unlimited envelopes
- Unlimited storage
- Unlimited API calls
- Unlimited AI processing
- **All Professional features** + SSO, custom integrations, dedicated support

---

## 🔌 REST API

### Authentication

All API requests require an API key in the header:

```http
X-API-KEY: sk_live_your_api_key_here
```

### Create Envelope from Template

**POST** `/api/envelopes/create-from-template`

```json
{
  "template_id": 1,
  "subject": "Contract Agreement #123",
  "message": "Please review and sign this contract",
  "signers": [
    {
      "role_name": "Client",
      "name": "John Doe",
      "email": "john@example.com"
    },
    {
      "role_name": "Attorney",
      "name": "Sarah Smith",
      "email": "sarah@company.com"
    }
  ],
  "variables": {
    "client_name": "John Doe",
    "contract_number": "C-2025-001",
    "start_date": "2025-01-01"
  }
}
```

**Response:**

```json
{
  "status": "success",
  "message": "Envelope created successfully",
  "data": {
    "envelope_id": 123,
    "envelope_number": "ENV-2025-000123",
    "status": "sent"
  }
}
```

### Get Envelope Status

**GET** `/api/envelopes/{envelope_number}`

**Response:**

```json
{
  "status": "success",
  "data": {
    "envelope": {
      "envelope_number": "ENV-2025-000123",
      "subject": "Contract Agreement #123",
      "status": "in_progress",
      "created_at": "2025-01-15 10:30:00",
      "completed_at": null,
      "signers": [
        {
          "name": "John Doe",
          "email": "john@example.com",
          "role": "Client",
          "status": "signed",
          "signed_at": "2025-01-15 14:20:00"
        },
        {
          "name": "Sarah Smith",
          "email": "sarah@company.com",
          "role": "Attorney",
          "status": "pending",
          "signed_at": null
        }
      ]
    }
  }
}
```

### List Envelopes

**GET** `/api/envelopes?status=completed&from=2025-01-01&to=2025-01-31&page=1`

### Upload Document for AI Extraction

**POST** `/api/documents/upload-for-extraction`

**Content-Type**: `multipart/form-data`

**Form Data:**
- `file`: PDF file

**Response:**

```json
{
  "status": "success",
  "message": "Document processed successfully",
  "data": {
    "extracted_data": {
      "fields": {
        "client_name": {"value": "John Doe", "confidence": 0.95},
        "contract_id": {"value": "C-2025-001", "confidence": 0.92},
        "total_amount": {"value": "50000.00", "confidence": 0.88}
      },
      "metadata": {
        "page_count": 3,
        "extraction_timestamp": "2025-01-15 10:30:00"
      }
    }
  }
}
```

---

## 🪝 Webhooks

### Supported Events

- `envelope.created` - New envelope created
- `envelope.sent` - Envelope sent to signers
- `envelope.completed` - All signers have signed
- `signer.viewed` - Signer viewed the document
- `signer.signed` - Signer completed signing
- `signer.declined` - Signer declined to sign

### Webhook Payload Example

```json
{
  "event": "signer.signed",
  "timestamp": "2025-01-15T14:20:00+00:00",
  "envelope_id": 123,
  "signer": {
    "id": 456,
    "name": "John Doe",
    "email": "john@example.com",
    "role": "Client",
    "status": "signed",
    "signed_at": "2025-01-15T14:20:00+00:00"
  }
}
```

### Security

All webhooks include an HMAC-SHA256 signature in the header:

```http
X-Webhook-Signature: sha256_hash_of_payload
```

Validate the signature:

```php
$expectedSignature = hash_hmac('sha256', $payload, $secret_token);
$isValid = hash_equals($expectedSignature, $receivedSignature);
```

---

## 🤖 AI Integration

The system includes AI helper stubs ready for integration with real AI services:

### Current Implementation (Stubs)

All AI functions in `app/helpers/AIHelper.php` return simulated data for testing.

### Recommended AI Services

1. **OpenAI GPT-4 Vision**
   - Best for: Document understanding, field extraction
   - Setup: Add `OPENAI_API_KEY` to `.env`

2. **Anthropic Claude**
   - Best for: Complex document analysis
   - Setup: Add `ANTHROPIC_API_KEY` to `.env`

3. **Google Document AI**
   - Best for: Form parsing, OCR
   - Setup: Configure service account credentials

4. **Azure Form Recognizer**
   - Best for: Invoices, receipts, custom documents
   - Setup: Configure Azure credentials

### Integration Example (OpenAI)

Replace the stub in `AIHelper::extractDataFromPdf()`:

```php
use OpenAI\Client;

$client = new Client(getenv('OPENAI_API_KEY'));
$response = $client->chat()->create([
    'model' => 'gpt-4-vision-preview',
    'messages' => [
        [
            'role' => 'user',
            'content' => [
                ['type' => 'text', 'text' => 'Extract key fields from this contract'],
                ['type' => 'image_url', 'image_url' => base64_encode(file_get_contents($pdfImagePath))]
            ]
        ]
    ]
]);
```

---

## 🧪 Testing

Run the included test scripts:

### Test Database Connection

```bash
php tests/test_db_connection.php
```

### Test Envelope Creation

```bash
php tests/test_create_envelope.php
```

### Test AI Extraction (Stub)

```bash
php tests/test_ai_extraction_stub.php
```

### Test Webhook Dispatch

```bash
php tests/test_webhook_dispatch.php
```

---

## 📊 Database Schema

### Key Tables

- **tenants** - Multi-tenant organization data
- **users** - User accounts with roles
- **plans** - Subscription plans
- **tenant_subscriptions** - Active subscriptions
- **tenant_usage** - Usage tracking for quotas
- **document_templates** - Reusable document templates
- **template_fields** - Field definitions for templates
- **envelopes** - Document instances to sign
- **envelope_signers** - Signer assignments
- **envelope_field_values** - Captured field data
- **workflows** - Approval workflows
- **webhooks** - Webhook configurations
- **webhook_events** - Webhook delivery queue
- **activity_logs** - Audit trail

---

## 🔒 Security Features

- **Password Hashing**: bcrypt with `password_hash()`
- **CSRF Protection**: Token validation on all state-changing requests
- **SQL Injection Prevention**: PDO prepared statements exclusively
- **XSS Protection**: `htmlspecialchars()` on all output
- **Tenant Isolation**: Strict tenant_id filtering on all queries
- **API Key Authentication**: Secure token-based API access
- **Webhook Signatures**: HMAC-SHA256 payload signing
- **Role-Based Access Control**: Granular permission system
- **Session Security**: Session regeneration on login
- **Rate Limiting**: API call tracking and enforcement

---

## 📈 Scaling & Performance

### Current Architecture

- Single MySQL database
- Session-based authentication
- File-based storage

### Recommended Scaling Path

1. **Database Optimization**
   - Read replicas for reporting
   - Connection pooling
   - Query caching

2. **File Storage**
   - Migrate to S3/cloud storage
   - CDN for static assets

3. **Caching**
   - Redis for sessions
   - Memcached for query results

4. **Job Queue**
   - Webhook delivery via queue workers
   - AI processing background jobs

5. **Microservices**
   - Separate PDF processing service
   - Dedicated webhook delivery service
   - AI extraction service

---

## 🛠️ Maintenance

### CRON Jobs

Add these to your crontab:

```bash
# Process pending webhooks every 5 minutes
*/5 * * * * php /path/to/SplashSignAI/scripts/process_webhooks.php

# Reset monthly usage on 1st of each month
0 0 1 * * php /path/to/SplashSignAI/scripts/reset_monthly_usage.php

# Clean old logs (30+ days)
0 2 * * 0 php /path/to/SplashSignAI/scripts/clean_old_logs.php
```

### Logs

Application logs are stored in:
- `/storage/logs/app-YYYY-MM-DD.log`

View recent logs:

```bash
tail -f storage/logs/app-$(date +%Y-%m-%d).log
```

---

## 🤝 Contributing

This is a complete starter template. To contribute:

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Submit a pull request

---

## 📝 License

This project is open-source and available under the MIT License.

---

## 💬 Support

For issues and questions:
- Create an issue on GitHub
- Email: ahmed.sha3ban13@gmail.com

---

## 🎉 Credits

**SplashSignAI** - Built with ❤️ using pure PHP, MySQL, and vanilla JavaScript.

A production-ready, enterprise-grade e-signature platform without dependencies on heavy frameworks.

---

**Ready to sign the future? 🚀**
