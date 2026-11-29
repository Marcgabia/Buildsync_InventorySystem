# BuildSync INV – Inventory System (Member 3)

Laravel 12 API + React (Vite) frontend + MySQL 8, naka-Docker (B3).
Plano at patakaran: [docs/team/BAHAGI-A-INV.md](docs/team/BAHAGI-A-INV.md), [docs/team/BAHAGI-B-C-STANDARD.md](docs/team/BAHAGI-B-C-STANDARD.md).
Integration endpoints: [docs/INTEGRATION.md](docs/INTEGRATION.md).

## Patakbuhin gamit ang Docker

```bash
cp .env.example .env        # tapos lagyan ng INTEGRATION_API_KEY (php -r "echo bin2hex(random_bytes(32));")
docker compose up -d --build
docker compose ps            # dapat 4 na service ang Up: api, frontend, db, scheduler
docker compose exec api php artisan db:seed --class=MasterDataSeeder
```

- Frontend: http://localhost:5173
- API: http://localhost:8000 (health: http://localhost:8000/api/integration/v1/health)

## Patakbuhin nang walang Docker (Laragon)

```bash
composer install
php artisan migrate --seed          # database: inv_db sa MySQL ng Laragon
php artisan serve --port=8000
cd frontend && npm install && npm run dev   # http://localhost:5173
```

## Mga account (local lang, password: `password`)

| Employee | Email | Role |
|---|---|---|
| EMP-0001 | maria.santos@example.com | Admin |
| EMP-0002 | jose.reyes@example.com | Manager |
| EMP-0007 | ramon.villanueva@example.com | Inventory Clerk |

## Tests

```bash
php artisan test
```
