# LaraPOS - Point of Sale Application

A modern, lightweight Point of Sale (POS) application built with Laravel 13 and Bootstrap 5. Designed for Indonesian retail and F&B businesses with a focus on speed, reliability, and ease of use.

## Features

- **Role-based Access Control**
  - Admin: Full access to products, categories, transactions, and reports
  - Cashier: POS screen and personal transaction history only

- **Product Management**
  - Full CRUD operations with image upload
  - Category organization
  - Stock tracking with low stock alerts

- **POS Screen**
  - Fast product search by name or barcode
  - Session-based shopping cart (no database overhead)
  - Real-time cart updates with full-page refresh
  - Quantity update and item removal

- **Transaction Processing**
  - Cash and QRIS payment methods
  - Automatic stock reduction with race condition protection
  - QR Code generation for QRIS payments
  - Online QRIS checkout via Xendit (Payment Request API) with webhook and status polling

- **Receipt/Invoice**
  - Printable receipts with clean layout
  - Transaction history with filters

## Tech Stack

- **Backend:** Laravel 13 (PHP 8.3+)
- **Frontend:** Bootstrap 5 (via laravel/ui)
- **Database:** MySQL/MariaDB or SQLite (for development)
- **Payment Gateway:** Xendit (QRIS via Payment Request API v3)
- **QR Code:** simplesoftwareio/simple-qrcode
- **Image Processing:** intervention/image

## Security Features

- Mass Assignment protection with `$fillable` attributes
- SQL Injection prevention via Eloquent ORM
- XSS protection via Blade auto-escaping
- CSRF protection on all forms
- Role-based authorization with Policies
- Rate limiting on authentication routes
- File upload validation (MIME type + extension)
- Image compression to prevent malicious uploads

## Installation

### Prerequisites

- PHP 8.3+
- Composer
- Node.js & NPM
- MySQL/MariaDB or SQLite

### Steps

1. **Clone and Install Dependencies**
   ```bash
   composer install
   npm install
   ```

2. **Configure Environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Database Setup**
   ```bash
   # For MySQL/MariaDB
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=larapos
   DB_USERNAME=root
   DB_PASSWORD=

   # Or for SQLite (development only)
   DB_CONNECTION=sqlite
   ```

4. **Run Migrations & Seeders**
   ```bash
   php artisan migrate
   php artisan db:seed
   ```

5. **Create Storage Link**
   ```bash
   php artisan storage:link
   ```

6. **Build Assets**
   ```bash
   npm run build
   ```

7. **Start Server**
   ```bash
   php artisan serve
   ```

Visit `http://localhost:8000`

## Default Accounts

| Role  | Email              | Password |
|-------|-------------------|----------|
| Admin | admin@test.com    | password |
| Cashier | cashier@test.com | password |

## Project Structure

```
larapos/
├── app/
│   ├── Console/Commands/     # Artisan commands (pos:test)
│   ├── Http/
│   │   ├── Controllers/  # Business logic controllers
│   │   └── Middleware/  # RoleMiddleware
│   ├── Models/            # Eloquent models
│   ├── Policies/        # Authorization policies
│   └── Services/        # Business logic services
│       ├── CartService.php          # Session cart management
│       ├── ProductService.php       # Product CRUD + image handling
│       ├── TransactionService.php   # Transaction processing
│       ├── XenditService.php        # Xendit QRIS payments + webhook
│       └── PaymentSimulator.php    # QR Code generation (POS)
├── database/
│   ├── migrations/       # Database schema
│   └── seeders/         # User seeders
├── resources/
│   └── views/          # Blade templates
│       ├── layouts/     # Main layout with sidebar
│       ├── products/   # Product CRUD views
│       ├── categories/# Category views
│       ├── pos/       # POS, invoice, QRIS views
│       └── transactions/ # Transaction views
└── routes/
    └── web.php         # All routes
```

## Routes

| Method | Route | Role | Description |
|--------|-------|------|-------------|
| GET | /login | - | Login page |
| POST | /login | - | Authentication |
| GET | /dashboard | Admin | Dashboard |
| GET | /admin/products | Admin | Product list |
| POST | /admin/products | Admin | Create product |
| GET | /admin/products/{id}/edit | Admin | Edit product |
| PUT | /admin/products/{id} | Admin | Update product |
| DELETE | /admin/products/{id} | Admin | Delete product |
| GET | /admin/categories | Admin | Category list |
| POST | /admin/categories | Admin | Create category |
| DELETE | /admin/categories/{id} | Admin | Delete category |
| GET | /pos | Cashier | POS screen |
| POST | /pos/cart/add | Cashier | Add to cart |
| POST | /pos/checkout | Cashier | Process payment |
| GET | /pos/transaction/{id}/invoice | Both | View receipt |
| GET | /transactions | Both | Transaction history |

## Usage Guide

### Admin Workflow

1. Login as admin
2. Add categories in "Kategori" menu
3. Add products in "Produk" menu with barcode, prices, and stock
4. Monitor transactions in "Transaksi" menu
5. Check low stock alerts on dashboard

### Cashier Workflow

1. Login as cashier
2. Search product by name or barcode on POS screen
3. Adjust quantity as needed
4. Apply discount (optional)
5. Select payment method (Cash/QRIS)
6. Click "Proses Pembayaran"
7. For QRIS: Show QR code to customer, then click "Konfirmasi"
8. Print receipt if needed

## Configuration

### Timezone

Set timezone in `.env`:
```
APP_TIMEZONE=Asia/Jakarta
```

### Storage Link

The storage link is automatically created during installation. If not:
```bash
php artisan storage:link
```

### Image Upload

- Accepted formats: JPEG, PNG, JPG
- Max size: 2MB
- Automatic compression for images >1MB (scaled to max 1200px)

### Xendit Payment Gateway

Online QRIS checkout uses Xendit's Payment Request API. Set these in `.env`:

```
XENDIT_SECRET_KEY=xnd_...
XENDIT_CALLBACK_TOKEN=...
XENDIT_BASE_URL=https://api.xendit.co
```

- `XENDIT_SECRET_KEY` from Dashboard → Developers → API Keys.
- `XENDIT_CALLBACK_TOKEN` is the Webhook Verification Token from Dashboard → Webhooks.
- Register the webhook URL in the Xendit dashboard as `{APP_URL}/customer/payment/webhook`.

Webhook delivery requires a publicly reachable HTTPS URL. For local development use a tunnel (e.g. `ssh -R 80:localhost:8000 serveo.net`) and set `APP_URL` to the tunnel URL. Without a webhook, payment status can still be confirmed with the "Cek Status" button on the payment page (it polls Xendit directly).

In test mode Xendit returns a dummy QR string. Simulate a payment instead:

```bash
curl -X POST "https://api.xendit.co/v3/payment_requests/{payment_request_id}/simulate" \
  -u "$XENDIT_SECRET_KEY:" \
  -H "api-version: 2024-11-11" \
  -H "Content-Type: application/json" \
  -d '{"amount": 10000}'
```

## Testing

Run the back-end test command:
```bash
php artisan pos:test
```

This simulates:
- Product creation
- Cart operations
- Transaction processing
- Stock reduction verification
- Authorization checks

## License

This project is for personal/commercial use. Modify as needed.

## Screenshots

(Main screenshots would be added here)

## Known Issues

- Public registration is disabled (only admin can create users via seeder)
- Xendit test mode shows a dummy QR string; use payment simulation to confirm
- Webhook confirmation needs a public HTTPS URL (tunnel in local development)
- No export functionality yet (PDF/Excel)
- No multi-cashier concurrent transaction handling in UI (backend is protected)

## Support

For issues or questions, please open an issue on the project repository.