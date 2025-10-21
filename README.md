# Poultrix - Web-Based Chicken Farm Management (PHP + MySQL)

This project includes a static frontend and a lightweight PHP REST API connected to MySQL.

## Backend (PHP + MySQL)

- API root: `/api`
- Database: `poultrix_db`
- Schema and sample data: `database/schema.sql`

### Setup

1. Install PHP 8.1+ and MySQL 8+
2. Import schema and seed data:
   - Use your MySQL client to run `database/schema.sql`
3. Configure DB credentials (if needed):
   - Edit `api/db.php` constructor to set host/user/password
4. Serve the project with PHP's built-in server or a web server:

```bash
php -S localhost:8000 -t .
```

Open `http://localhost:8000/api/health` to verify the backend is running.

### Endpoints

- `GET /api/health` – health check
- CRUD collections:
  - `/api/users`
  - `/api/farms`
  - `/api/flocks`
  - `/api/inventory`
  - `/api/expenses`
  - `/api/production`
  - `/api/audit`

Methods supported: `GET` (list or by id), `POST` (create), `PUT/PATCH` (update by id), `DELETE` (delete by id). All inputs/outputs are JSON.

### Notes

- Default DB user/pass in `api/db.php` are `root`/empty for local dev.
- User creation hashes passwords using `password_hash` (bcrypt).

## Frontend

Static assets remain under `assets/` and existing HTML pages under `assets/pages/`.