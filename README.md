# BuildSync INV – Inventory System

Inventory module of the BuildSync group project. It owns **products, warehouses, stock levels, stock movements and low-stock alerts**, and exchanges data with the other three systems (CRM, Procurement and HR) through a REST integration API.

| | |
|---|---|
| Backend | Laravel 12 (PHP 8.3), Laravel Sanctum |
| Frontend | React + Vite, axios |
| Database | MySQL 8 |
| Runtime | Docker Compose: `api`, `frontend`, `db`, `scheduler` |
| Live | Frontend http://52.62.182.195:5173 · API http://52.62.182.195:8000 |

## Features

- **Products and warehouses** with reorder levels and one default warehouse per branch
- **Stock levels** per SKU per warehouse
- **Stock movements**: every stock change (sales, purchases, returns, adjustments, transfers, opening balances) goes through one service, `StockMovementService::post()`, inside a database transaction with row locks. Outgoing movements are all-or-nothing: if any item is short, nothing changes.
- **Low-stock alerts**: when stock drops to the reorder level, an alert is opened and a purchase request is queued for Procurement. The alert closes automatically when stock is replenished.
- **Integration API** (`/api/integration/v1`) secured with an `X-API-KEY` header, idempotent by `source_system` + `reference_number`
- **Outbox with retries** (1, 2, 4, 8 minutes; failed after 5 attempts) so the app keeps working when another system is down
- **Master-data sync** of employees, branches, departments, suppliers and supplier products from their owners
- **Roles**: Admin, Manager, Inventory Clerk. Logins are blocked when HR marks an employee as inactive.
- **Integrations page** (Admin): system health, outbox with retry, recent request logs

## Project structure

```
app/
  Console/Commands/      ProcessOutbox, SyncMasterData, IntegrationHealth
  Http/Controllers/Api/  endpoints used by the React frontend
  Http/Controllers/Integration/  endpoints used by the other systems
  Http/Middleware/       VerifyIntegrationKey, EnsureRole, EnsureCanLogin
  Services/              StockMovementService, LowStockService, Integration/{IntegrationClient,Outbox}
database/
  migrations/            schema
  seeders/               MasterDataSeeder + data/*.csv (shared sample data)
frontend/                React + Vite app
docs/                    INTEGRATION.md (API reference), DEPLOY.md (server guide)
tests/Feature/           PHPUnit feature tests
```

## Running with Docker

```bash
cp .env.example .env          # then set INTEGRATION_API_KEY
docker compose up -d --build
docker compose ps              # api, frontend, db and scheduler should be Up
docker compose exec api php artisan db:seed --class=MasterDataSeeder
```

- Frontend: http://localhost:5173
- API health: http://localhost:8000/api/integration/v1/health

Generate an API key with `php -r "echo bin2hex(random_bytes(32));"`.

## Running without Docker

```bash
composer install
php artisan migrate --seed            # MySQL database: inv_db
php artisan serve --port=8000
cd frontend && npm install && npm run dev   # http://localhost:5173
```

## Sample accounts (local only)

Password for all three: `password`

| Employee | Email | Role |
|---|---|---|
| EMP-0001 | maria.santos@example.com | Admin |
| EMP-0002 | jose.reyes@example.com | Manager |
| EMP-0007 | ramon.villanueva@example.com | Inventory Clerk |

## Tests

```bash
php artisan test
```

## Documentation

- [docs/INTEGRATION.md](docs/INTEGRATION.md): integration endpoints with sample requests and responses
- [docs/DEPLOY.md](docs/DEPLOY.md): AWS deployment, updates and connecting to the other systems
- [docs/team/](docs/team/): the group's shared specification
