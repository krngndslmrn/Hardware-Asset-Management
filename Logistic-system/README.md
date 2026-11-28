# Dispatch – Logistics & Delivery Management

- `backend/`  → Laravel API (complete project)
- `frontend/` → Vite + React web app (unchanged — same API paths and JSON shape)

## Features
Create delivery requests · Assign drivers · Track status (with history) ·
Record/edit delivery details · Confirm receipt · Public tracking by code

## Run locally
Requirements: PHP 8.2+ (with pdo_sqlite or pdo_pgsql), Composer, Node 20+.

```bash
cd backend
composer install
composer run setup          # creates .env, app key, SQLite file, runs migrations
php artisan serve --port=3001
```

Optional sample drivers: `php artisan db:seed`

In a second terminal:

```bash
cd frontend
cp .env.example .env        # VITE_API_URL=http://localhost:3001
npm install
npm run dev                 # http://localhost:5173
```

### Database
Laravel defaults to SQLite (zero setup) and that works fine. To keep using Neon Postgres,
edit `backend/.env`:

```
DB_CONNECTION=pgsql
DB_URL="postgresql://user:password@ep-xxxx.region.aws.neon.tech/neondb?sslmode=require"
ALLOWED_ORIGIN=http://localhost:5173
```
(needs the `pdo_pgsql` PHP extension), then run `php artisan migrate`.
`/api/setup` is gone — migrations replace it.

## Deploy
Any PHP host works (Laravel Forge, Railway, Render, shared hosting with PHP 8.2+).
Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` (`php artisan key:generate --show`),
the DB variables, and `ALLOWED_ORIGIN` = your frontend URL, then run `php artisan migrate --force`.
Set `VITE_API_URL` in the frontend to the backend URL and build with `npm run build`.

## API
| Method | Path | Purpose |
|---|---|---|
| GET/POST | /api/deliveries | list / create request |
| GET/PATCH | /api/deliveries/:id | view with history / record details |
| POST | /api/deliveries/:id/assign | assign driver `{driver_id}` |
| POST | /api/deliveries/:id/status | update status `{status, note}` |
| POST | /api/deliveries/:id/confirm | confirm receipt `{received_by, receipt_notes}` |
| GET/POST | /api/drivers | list / add driver |
| GET | /api/track?code=TRK-XXXX | public tracking |

Status flow: pending → assigned → picked_up → in_transit → out_for_delivery → delivered → received
(failed / cancelled branch off along the way). Rules live in `app/Models/Delivery.php`.
