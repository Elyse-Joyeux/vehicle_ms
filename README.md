# Magerwa Vehicle Tracking Management System

A full-stack vehicle tracking system for **Magerwa** (Rwanda's Public Bonded Warehouse), built with **Laravel 12**, MySQL, HTML, CSS, and Bootstrap 5.

## Features

| Module | Description |
|--------|-------------|
| **Admin Auth** | Sign up (names, email, phone, national ID) and login. All APIs require a Bearer token. |
| **Client Management** | Register clients with names, national ID, telephone, and address. |
| **Vehicle Management** | Register vehicles with chassis number, manufacturer, year, price, and model. |
| **Linkage & Records** | Link vehicles to clients with a unique plate number. Paginated display with search. |

## Project Structure

```
vehicle/
├── app/
│   ├── Http/Controllers/Api/   # REST API controllers
│   ├── Http/Middleware/          # Bearer token authentication
│   └── Models/                   # Eloquent models
├── config/vts.php                # App settings (token TTL, pagination)
├── database/schema.sql           # MySQL schema (manual import)
├── public/
│   ├── assets/                   # CSS & JavaScript
│   ├── login.html, signup.html   # Auth pages
│   ├── index.html                # Dashboard
│   └── clients.html, vehicles.html, link.html, records.html
├── routes/api.php                # API routes
└── .env                          # Environment & database credentials
```

## Setup

### 1. Prerequisites

- PHP 8.2+ with extensions: `mysqli`, `mbstring`, `openssl`
- MySQL 8.0+ or MariaDB 10.3+ (running)
- Composer

### 2. Database

Import the schema (creates `magerwa_vts` database and tables):

```bash
mysql -u root -p < database/schema.sql
```

Or in the MySQL shell:

```sql
source C:/xampp/htdocs/vehicle/database/schema.sql;
```

### 3. Configure Database

Edit `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=magerwa_vts
DB_USERNAME=root
DB_PASSWORD=rca123
```

### 4. Install Dependencies

```bash
cd vehicle
composer install
```

### 5. Run the Application

Start MySQL, then:

```bash
php artisan serve
```

Open: **http://127.0.0.1:8000/login.html**

## Usage Flow

1. **Sign up** at `/login.html` → Create admin account
2. **Log in**
3. **Register clients** on the Clients page
4. **Register vehicles** on the Vehicles page
5. **Link** an unlinked vehicle to a client and assign a plate number
6. **View records** on the Records page (paginated, searchable)

## API Reference

All protected endpoints require:

```
Authorization: Bearer <token>
Content-Type: application/json
```

Base URL: `http://127.0.0.1:8000/api/`

### Auth

| Method | Endpoint | Body |
|--------|----------|------|
| POST | `auth/signup` | `{ names, email, phone, national_id, password }` |
| POST | `auth/login` | `{ email, password }` |
| POST | `auth/logout` | — (requires token) |
| GET  | `auth/me` | — (requires token) |

### Clients (protected)

| Method | Endpoint | Body / Query |
|--------|----------|--------------|
| GET  | `clients?page=1&per_page=10&search=` | — |
| POST | `clients` | `{ names, national_id, telephone, address }` |

### Vehicles (protected)

| Method | Endpoint | Body / Query |
|--------|----------|--------------|
| GET  | `vehicles?page=1&per_page=10&search=` | — |
| POST | `vehicles` | `{ chassis_number, manufacturer, manufacture_year, price, model_name }` |

### Assignments (protected)

| Method | Endpoint | Body / Query |
|--------|----------|--------------|
| GET  | `assignments?page=1&per_page=10&search=` | Paginated linked records |
| GET  | `assignments/unlinked` | Unlinked vehicles + all clients |
| POST | `assignments` | `{ vehicle_id, client_id, plate_number }` |

### Dashboard (protected)

| Method | Endpoint |
|--------|----------|
| GET  | `dashboard` |

## Tech Stack

- **Frontend:** HTML5, CSS3, Bootstrap 5.3, vanilla JavaScript
- **Backend:** Laravel 12 (routing & validation) with **mysqli** database connection
- **Database:** MySQL with InnoDB foreign keys and unique constraints

## License

Academic / project use for Magerwa VTS coursework.
