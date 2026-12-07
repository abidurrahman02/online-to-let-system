# Online To-Let System

A rental platform for students near **Daffodil International University**. Students can find
rooms, flats and shared seats, and local owners can list places and manage requests. Built with
**PHP 8, MySQL and Tailwind CSS** (no framework), so it runs on **XAMPP**. Based on the CSE-312
Database Management System Lab project at DIU.

![Search](docs/search.png)

## Features

- **Search with advanced filters:** keyword, type (room / flat / seat), area, rent range,
  distance from campus, gender suitability, furnished, Wi-Fi, meals; sort by newest, rent,
  distance or rating; paginated results.
- **Listings:** owners create, edit, hide or re-publish listings with full details and an optional photo.
- **Rental requests:** tenants send a request with a message; owners accept or reject it.
  Accepting uses up a seat, and a listing closes automatically when it is full. Contact numbers
  are shared once a request is accepted.
- **Dual-review system:** after an accepted rental, the tenant rates the place and the owner
  rates the tenant. Listing ratings show in search results; each tenant builds a rating that
  owners see before accepting.
- **Roles:** Tenant, Owner and Admin.
- **Admin panel:** platform statistics, hide listings, enable or disable users.

## Database

| Table | Key columns |
|---|---|
| `users` | id, name, email (unique), password_hash, phone, role, is_active |
| `listings` | id, owner_id → users, title, listing_type, area, address, monthly_rent, available_seats, distance_km, gender_preference, furnished, wifi, meal_included, attached_bath, is_active, average_rating, review_count |
| `rental_requests` | id, listing_id → listings, tenant_id → users, message, status, created_at, decided_at |
| `reviews` | id, request_id → rental_requests, listing_id, review_type, reviewer_id, reviewee_id, rating, comment; unique (request_id, review_type) |

Full schema: `database/schema_mysql.sql`.

## Run it with XAMPP

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.
2. Copy this folder to `C:\xampp\htdocs\online-to-let-system`.
3. Open http://localhost/phpmyadmin and create a database named `tolet_db`
   (collation `utf8mb4_general_ci`).
4. Open http://localhost/online-to-let-system/install.php. It creates the tables and loads demo data.
   Delete `install.php` afterwards.
5. Open http://localhost/online-to-let-system and sign in:

| Role | Email | Password |
|---|---|---|
| Tenant | `tenant@tolet.test` | `tenant123` |
| Owner | `owner@tolet.test` | `owner123` |
| Admin | `admin@tolet.test` | `admin123` |

Database settings are in `config.php` (XAMPP defaults: user `root`, no password).
The site works offline: Tailwind is pre-built into `assets/tailwind.css`
(see `tailwind.config.js` if you change the design).

**Without MySQL:** set `DB_DRIVER=sqlite`, run `php database/seed.php`, then `php -S localhost:8000`.

## Tests

```bash
php tests/run_tests.php
```

12 tests cover search filters and sorting, SQL-injection safety, listing validation, ownership
checks, request rules, seat counting, cancelling, the dual-review rules, tenant ratings and
registration. They use a temporary SQLite database.

## Security

- Passwords hashed with `password_hash()` (bcrypt)
- PDO prepared statements everywhere (no SQL injection)
- Output escaped with `htmlspecialchars()` (no XSS)
- CSRF token on every form; role and ownership checks on every action
- Accepting a request runs inside a database transaction

## Project structure

```
index.php            Search page with filters
listing.php          Listing details, reviews, request form
listing_form.php     Create / edit a listing (owners)
my_requests.php      Tenant: requests, cancel, review places
owner.php            Owner: incoming requests, accept/reject, review tenants, my listings
admin.php            Admin panel
login.php, register.php, logout.php, install.php, config.php
includes/            Database, auth, business rules (services.php), header/footer
database/            MySQL and SQLite schemas, seed script
assets/              Tailwind build and custom CSS
tests/run_tests.php  Tests
```

## Screenshots

| Listing | Tenant requests | Owner dashboard |
|---|---|---|
| ![](docs/listing.png) | ![](docs/tenant-requests.png) | ![](docs/owner-dashboard.png) |

## Team

Developed as a team project for CSE-312 Database Management System Lab: Tasnim Ahmed,
Abidur Rahman, Fatin Israk Sakib, S.H.M Shazib and Mostofa Al Hossain. Supervised by
Mohammed Sami Khan, Lecturer, Dept. of CSE, DIU.
