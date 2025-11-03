# Shipping Label Prototype (Milestone 1)

Phase‑1 delivers the initial ShipEngine–backed shipping prototype on top of Laravel 12. It supports customer onboarding with admin approval, ShipEngine address validation and rate quoting (with per‑customer margins), and a lightweight admin console. The existing static Tailwind UI in `public/frontend/` is wired to the new JSON endpoints—no redesign required.

## 1. Prerequisites

- PHP 8.2+
- Composer 2.7+
- Node 20+ (for Breeze asset build)
- SQLite (default) or update `.env` for MySQL/Postgres
- ShipEngine sandbox key

## 2. Environment Setup

1. Install dependencies and build assets:
   ```bash
   composer install
   npm install
   npm run build
   ```
2. Copy the environment file and generate an app key:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
3. Provide required environment variables in `.env`:
   ```dotenv
   APP_URL=http://localhost
   SHIPENGINE_API_KEY=your_sandbox_key_here
   ```
   Optional overrides live in `config/shipengine.php` (e.g. origin address, timeouts).
4. Run migrations and seeders:
   ```bash
   php artisan migrate --seed
   ```
   Seed data creates:
   - `admin@example.com / password` (role: admin, approved)
   - `customer@example.com / password` (role: customer, pending)

## 3. Running the App

```bash
php artisan serve
```

Visit:
- `/login` – Breeze auth scaffolding
- `/admin/users` – admin approvals + margin management (requires admin role)
- `/frontend/single.html` – static shipping form that calls the new API (login first; unapproved users are redirected to the pending screen)

## 4. Roles & Access Flow

| Role      | Default approval | Capabilities                                          |
|-----------|------------------|--------------------------------------------------------|
| Customer  | Pending          | Submit address validation & rate quotes once approved |
| Admin     | Approved         | Manage user approval, edit customer margins            |

During registration, users are assigned the `customer` role and flagged as `is_approved = false`. They can log in but are held on `/pending-approval` until an admin approves them.

## 5. JSON Endpoints (session + CSRF required)

| Endpoint                  | Method | Description                                  |
|---------------------------|--------|----------------------------------------------|
| `/api/csrf-token`         | GET    | Returns `{ token }` for subsequent POSTs      |
| `/api/address/validate`   | POST   | Calls ShipEngine validation (returns status, normalized address, messages) |
| `/api/rates/quote`        | POST   | Validates address, calls ShipEngine rate estimate, applies customer margin, stores shipment draft |

Both endpoints require an authenticated, approved customer. The static `single.html` page now fetches the CSRF token, validates addresses, and renders margin‑adjusted rate cards through `public/frontend/js/single.js`.

## 6. Admin Console

`/admin/users` lists all users (paginated) with:
- Approve/pending toggle
- Margin % (0–100) per customer
- Inline status + feedback alerts

Admin routes are protected by the `admin` middleware.

## 7. Logging & Auditing

Every ShipEngine call is logged via `ShipEngineClient` with method, path, status, and truncated payload/response (2KB max). Raw rate responses are stored on each shipment draft in `shipments.raw_rates`.

## 8. Testing

Feature coverage lives in `tests/Feature/ShipEngineApiTest.php` and relies on `Http::fake()` to simulate ShipEngine responses.

```bash
php artisan test
```

The suite verifies:
- Pending users are blocked from API access
- Address validation returns normalized data
- Rate quotes honour customer margins and persist shipment drafts

## 9. Next Steps (Beyond M1)

- Payment + label purchase flow
- Carrier presets / package codes selection UI
- Webhook ingestion & shipment status timelines
- Robust audit trails + multi-tenant access controls

---

Questions or feedback? Drop them in the project thread and include relevant ShipEngine request logs for quicker triage.
