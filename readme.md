# Campus Canteen

A responsive PHP/MySQL application for student meal orders and canteen staff stock and payment management. It uses course-covered HTML/CSS/JavaScript, PHP sessions, PDO prepared statements, MVC-style folders, Fetch/JSON endpoints, server-side validation, escaping and CSRF protection.

## Requirements

- XAMPP with Apache, MySQL and PHP 8.1+.
- PHP extensions `pdo_mysql` and `mbstring`.
- A modern browser with JavaScript enabled.

## Setup

1. Place this project at `C:\xampp\htdocs\evalde` (or copy it there).
2. Start Apache and MySQL in the XAMPP Control Panel.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. Import `database/schema.sql`, then import `database/seed.sql`.
5. Default DB credentials: host `127.0.0.1`, database `school_canteen_app`, username `root`, empty password. To change them, set `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` in the Apache/PHP environment before starting Apache; defaults are in `config/config.php`.
6. Open `http://localhost/evalde/public/`.

For production, point the web server document root to the project's `public` directory. Do not expose `app`, `config`, `database`, or `knowledge` as public web directories.

### Troubleshooting: errno 150 while creating `orders`

In the original `school_canteen` database, MySQL reported that its existing `users` and `menu_items` tables did not exist in the InnoDB engine. Those orphaned table files make a foreign key to `users` impossible, even though the columns in the schema match. The project now defaults to a fresh database named `school_canteen_app`; import the current `database/schema.sql` and `database/seed.sql` there. The application configuration also defaults to `school_canteen_app`.

The original database is left untouched. If it contains data you need, export it before attempting any repair; do not delete its table files manually.

## Demo accounts

All seed accounts use the temporary password `password`:

| Role | Username | Email |
|---|---|---|
| Student | `student1` | `student1@school.test` |
| Staff | `canteen` | `canteen@school.test` |
| Administrator | `admin` | `admin@school.test` |

Change these credentials before using the application outside a local demonstration. Passwords are stored as `password_hash()` hashes.

## Routes and access

Page routes use the front controller query parameter `route`.

| Route | Access | Purpose |
|---|---|---|
| `index.php?route=home` | Public | Landing page and featured meals |
| `index.php?route=login` | Public | Sign in by username or email |
| `index.php?route=register` | Public | Self-register a student account only |
| `index.php?route=account` | Signed in | Update your own username, email or password after confirming your current password |
| `index.php?route=menu` | Public; ordering requires student sign-in | Browse/search meals; students order; staff manage meals and stock |
| `index.php?route=orders` | Signed in | Students see only their own orders; staff/admin see all orders |
| `index.php?route=order&id=1` | Owner or staff/admin | Order details; owners and staff/admin can edit pending lines; staff manage payment/cancellation and admins can reject |
| `index.php?route=users` | Administrator | Create, list, edit and delete accounts |
| `api.php?action=menu&search=rice` | Public, GET | Search available meals as JSON |
| `api.php?action=orders` | Student, POST | Place a JSON order; requires the `X-CSRF-Token` header |

`orders.status = paid` records staff-confirmed payment because the four-entity schema does not define a payment entity. This is not a payment gateway and does not process real payments. Valid statuses are `pending`, `paid`, `cancelled` and `rejected`. Cancelling, rejecting or deleting a pending order restores stock; paid orders cannot be edited or deleted. To update an existing database, run `ALTER TABLE orders MODIFY status ENUM('pending', 'paid', 'cancelled', 'rejected') NOT NULL DEFAULT 'pending';`.

## Database design

Four InnoDB tables: `users`, `menu_items`, `orders`, `order_items`. Each has a primary key; `orders.student_id` references `users.user_id`, while order lines reference `orders.order_id` and `menu_items.item_id`. `order_items.item_id` is the order-line primary key; `menu_item_id` is the separate menu foreign key.

The design follows 3NF: user details, menu facts and order headers live in their respective tables. `order_items` stores the many-to-many relationship and historical `unit_price`. `orders.total` is maintained as required by the schema and is recalculated from order lines when staff edit them. A transaction locks relevant rows while checking/decrementing/restoring stock.

## Security and validation

- PDO uses prepared statements for variable SQL values.
- Rendered database/user values are escaped via `htmlspecialchars()` (`e()`).
- Passwords use `password_hash()` and `password_verify()`; session IDs are regenerated after login and credential changes. Updating your own username, email or password requires the current password.
- Session cookies are HttpOnly, SameSite=Lax and Secure when HTTPS is active.
- All state-changing HTML forms and the JSON order endpoint validate a per-session CSRF token.
- Server-side checks enforce role access, IDs, field length, email shape, prices, stock and quantities. Browser validation is for usability only.
- Public registration always assigns the `student` role on the server; staff and administrator accounts can only be created by an administrator.
- Signed-in users can change only their own username, email and password; updates require the current password and preserve the account role.
- JSON endpoints use explicit status codes; Fetch checks `response.ok` and inserts fetched menu values as text, not HTML.
- Payment here is an instructional record, not PCI-compliant payment processing.

## Test evidence

The cases and expected outcomes are in [TEST_PLAN.md](./TEST_PLAN.md). PHP syntax checks passed for all application PHP files with the XAMPP PHP 8.2 CLI. Apache served the login page, CSS and JavaScript; the anonymous order API returned JSON HTTP 401. The schema and seed scripts successfully created all four InnoDB tables and three demo accounts in an isolated MariaDB 10.4.32 test database. A missing database connection returned a generic setup message without exposing PDO details.

The original `school_canteen` database had InnoDB-orphaned tables. The current schema and seed were verified in a clean MariaDB 10.4.32 database; the configured application database is now `school_canteen_app`. Run PHP syntax validation from PowerShell:

```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { & C:\xampp\php\php.exe -l $_.FullName }
```

## Project structure

```text
app/
  Controllers/CanteenController.php
  Models/{User,MenuItem,Order,OrderItem}.php
  Support/helpers.php
  Views/
config/config.php
database/{schema,seed}.sql
public/
  assets/css/style.css
  assets/js/app.js
  api.php
  index.php
knowledge/
```
