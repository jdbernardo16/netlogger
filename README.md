# Netcall Logger (DX3ARS)

Ham-radio netcall session logger for the DX3ARS club. Controllers run live netcall sessions from a split-screen console — search the shared station database by callsign, log check-ins, acknowledge stations, and export session logs.

Built with Laravel 12, Vue 3 (Inertia), Tailwind CSS v4, shadcn-vue, and the DX3ARS brand design tokens.

## Requirements

- PHP 8.4+, Composer
- Node 20+, npm

## Setup

```bash
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

The seeder creates an admin account: **admin@dx3ars.test / password** (change before any real deployment).

## Import the station database

Export the club's DATABASE sheet as CSV (columns: `CALLSIGN,NAME,LOCATION,GROUP AFFILIATION`) and save it to `storage/app/private/imports/database.csv`, then:

```bash
php artisan netcall:import-database
```

## Tests

```bash
php artisan test
```

## Features

- User registration with full profile (callsign, name, location, group) + admin approval gate
- Admin user management: approve/reject registrations, toggle roles (self-lockout protected)
- Shared station database: searchable, admin CRUD, CSV import
- Live netcall sessions: split-screen console, callsign search with auto-fill, check-in with duplicate warning, quick-add for unknown stations, ✓ acknowledgment, 5s live polling
- Editable session archives, CSV export (Excel-friendly) and print view
