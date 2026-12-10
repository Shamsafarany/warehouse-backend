# Warehouse Management System

A Laravel 13 backend for a warehouse and online store. It has a REST API for customers (browse products, cart, checkout, order history) and an admin panel for staff (catalog, stock, orders, users). Stock is tracked with a full movement history, orders follow a state machine, and the important operations are safe under concurrent use (row locks, one order per cart, no deadlocks).

- **API documentation:** `http://localhost:8000/api/documentation` (Swagger UI)
- **Admin panel:** `http://localhost:8000/admin`
- **Tests:** 324 automated tests, run with `php artisan test`

## Contents

1. [Features](#features)
2. [Tech stack](#tech-stack)
3. [Getting started](#getting-started)
4. [Using the API](#using-the-api)
5. [Admin panel](#admin-panel)
6. [Architecture](#architecture)
7. [Background jobs and email](#background-jobs-and-email)
8. [Caching](#caching)
9. [Logging](#logging)
10. [Testing](#testing)
11. [Design decisions](#design-decisions)
12. [Project status and roadmap](#project-status-and-roadmap)

## Features

**Customer API**
- Register, log in, log out, refresh token, profile, password change and password reset (Sanctum bearer tokens that expire after 7 days).
- Email verification through a signed link. Throttling on all sign-in routes.
- Browse products and categories with search, filters and sorting.
- Cart: add, change quantity, remove, empty.
- Checkout from the cart: stock is checked and reduced in one transaction, and a confirmation email is queued.
- Order history with filters, order details, and cancelling an order (the stock goes back).

**Admin panel and admin API**
- Dashboard: pending orders, orders today, revenue this month, low stock items, latest orders and a low stock list.
- Orders: view, change status along the allowed steps, cancel with stock restored.
- Catalog: categories and products.
- Inventory: low stock highlighting, adjust stock (in or out, with a reason), full stock movement history.
- Users: create customers and admins, change roles, resend verification email, delete.
- Admin only access. Customers get a 403.

**Behind the scenes**
- Events and queued jobs for the order confirmation email and the low stock alert.
- Cached public product and category lists that clear themselves when data changes.
- Audit logs per area (`auth`, `admin`, `customer`).
- A consistent JSON response format and one place that turns business rule errors into clean 422 answers.

## Tech stack

| Area | Choice |
|---|---|
| Language and framework | PHP 8.4, Laravel 13 |
| API authentication | Laravel Sanctum (bearer tokens) |
| Admin panel | Filament 5 (Livewire 4) |
| API docs | OpenAPI through l5-swagger |
| Database | SQLite by default, MySQL or PostgreSQL by configuration |
| Queue and cache | `database` driver by default, Redis ready |
| Tests | PHPUnit 12 |

## Getting started

### Requirements

- PHP **8.4.1 or newer** with the usual Laravel extensions (`pdo_sqlite`, `mbstring`, `intl`, `curl`, `zip`, `bcmath`)
- [Composer](https://getcomposer.org)
- Node and npm are only needed if you build front end assets

The version in `composer.json` says `^8.3`, but the locked packages need PHP 8.4.1 or newer.

### Install

```bash
git clone <your repository url>
cd <project folder>

composer install
cp .env.example .env
php artisan key:generate

touch database/sqlite.sqlite     # only if your DB file does not exist yet
php artisan migrate --seed
```

`php artisan migrate --seed` creates the tables and fills them with demo data: categories, products, customers, carts and orders.

### Run

Open three terminals in the project folder:

```bash
php artisan serve            # the app at http://localhost:8000
php artisan queue:work       # sends the queued emails
php artisan pail             # live log viewer (optional)
```

The `composer dev` script starts the server, queue worker and logs together if you prefer one command.

To clear expired API tokens every day, the scheduler must run. Locally: `php artisan schedule:work`.

### Demo accounts (local only)

| Role | Email | Password |
|---|---|---|
| Admin | `admin@example.com` | `password` |

The seeder also creates more admins and customers with the same factory password. **These accounts exist for local development only. Never seed them on a real server.**

### Email while developing

By default `MAIL_MAILER=log` writes emails into `storage/logs`. To see real looking emails, create a free [Mailtrap](https://mailtrap.io) inbox and put its SMTP settings in `.env`:

```
MAIL_MAILER=smtp
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=<from mailtrap>
MAIL_PASSWORD=<from mailtrap>
```

The `.env` file holds secrets and is never committed.

## Using the API

Base URL: `http://localhost:8000/api/v1`. Full interactive documentation, with every field and response, is at `/api/documentation`. To regenerate it after changing the annotations, run `php artisan l5-swagger:generate`.

### Authentication

```bash
curl -X POST http://localhost:8000/api/v1/auth/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"password"}'
```

The response contains a `token`. Send it on later requests:

```bash
curl http://localhost:8000/api/v1/auth/me \
  -H "Accept: application/json" -H "Authorization: Bearer <token>"
```

### Response format

Every answer has the same shape:

```json
{ "success": true, "status_code": 200, "message": "...", "data": {} }
```

Validation errors return `422` with an `errors` object. Business rule errors (not enough stock, an invalid status change, deleting a product that has orders) return `422` with a clear message. Messages are in Arabic.

### Endpoints

| Area | Endpoints |
|---|---|
| Auth | `POST auth/register`, `auth/login`, `auth/logout`, `auth/refresh`, `auth/forgot-password`, `auth/reset-password`, `GET auth/me`, `PATCH auth/profile`, `PATCH auth/password`, `DELETE auth/profile`, email verification routes |
| Catalog (public) | `GET products`, `GET products/{id}`, `GET categories`, `GET categories/{id}` |
| Cart | `GET cart`, `POST cart`, `PATCH cart/items/{id}`, `DELETE cart/items/{id}`, `DELETE cart` |
| Orders | `POST orders` (checkout), `GET orders/history`, `GET orders/{id}`, `PATCH orders/{id}/cancel` |
| Admin | `POST/PATCH/DELETE admin/products`, `admin/categories`, `POST admin/users`, `GET/PATCH admin/inventories`, `POST admin/inventories/{id}/adjust`, `GET admin/inventories/{id}/movements`, `GET admin/orders`, `PATCH admin/orders/{id}/status` |

### Search, filter and sort

List endpoints accept optional query parameters. Wrong values return a `422`, and empty values are ignored.

| Endpoint | Parameters |
|---|---|
| `GET products` | `search`, `category_id`, `min_price`, `max_price`, `in_stock` (1 or 0), `is_active` (1 or 0), `sort` (`price`, `name`, `created_at`), `direction`, `per_page` (1 to 100), `page` |
| `GET orders/history` | `status`, `from`, `to`, `sort` (`created_at`, `total_amount`), `direction`, `per_page`, `page` |
| `GET admin/orders` | the same, plus `user_id` and `search` (order number, customer email or name) |
| `GET admin/inventories` | `search` (product name), `low_stock` (1 or 0), `out_of_stock` (1 or 0), `sort` (`stock_quantity`, `created_at`, `updated_at`), `direction`, `per_page`, `page` |

Example: `GET /api/v1/products?search=hammer&category_id=...&max_price=50&sort=price&direction=asc`

### Order status flow

```
pending → confirmed → processing → shipped → delivered
   └──────────┴──→ cancelled          (delivered and cancelled are final)
```

Cancelling an order always goes through the same action, whether a customer, an admin in the panel or the status endpoint triggers it, and it always puts the stock back and logs a stock movement.

## Admin panel

The admin panel is built with [Filament](https://filamentphp.com) 5 and lives at `/admin`.

- **Who can enter:** only users whose role is `admin`.
- **What it covers:**
  - **Dashboard:** key numbers, the latest orders and a low stock list with an "Adjust stock" button.
  - **Sales, Orders:** view, change status (only the allowed steps) or cancel (stock returns).
  - **Catalog, Categories and Products:** create, edit and delete. A category with products and a product with orders cannot be deleted.
  - **Warehouse, Inventory:** low stock filter and badge, "Adjust stock", edit the low stock threshold, stock movement history.
  - **Administration, Users:** create users, change roles, resend verification email, delete. You cannot change your own role or delete your own account.
- **The rule:** every button calls the same domain actions as the API, so stock locks, order rules and the movement log always apply. The panel never writes to the database directly.

## Architecture

The code is a modular monolith. Each business area is a domain under `app/Domains`, and every domain has the same layers:

```
app/Domains/<Domain>/
├── Domain/           enums, events, exceptions, state machine: pure business rules
├── Application/      actions (one use case each), services, jobs, listeners, mail
├── Infrastructure/   models, observers, cache, loggers, service provider
├── Policies/         who may do what
└── Presentation/     HTTP controllers, requests, resources, API docs, Filament screens
```

Domains: **Identity**, **Catalog**, **Inventory**, **Cart**, **Order**, **Payment** (data model only) and **Shared**.

### How a request flows

```
HTTP request
  → Form Request     validates the input (rules, allowed filters, allowed sort columns)
  → Controller       thin: authorizes and passes validated data on
  → Service/Action   the business rule, inside a database transaction when it writes
  → Model + scopes   named query pieces such as Inventory::lowStock()
  → Observer         logs the change and clears caches after the transaction commits
  → Resource         turns the model into JSON
```

The Filament screens call the same actions as the controllers.

### Rules the code enforces

- **No deadlocks:** locks on inventory rows are always taken in `product_id` order, in checkout and in cancellation.
- **No double orders:** checkout locks the cart inside the transaction, so a double click creates one order.
- **Stock only changes through actions:** `AdjustStockAction` for manual changes, `PlaceOrderAction` and `CancelOrderAction` for orders. Each writes a stock movement.
- **State machine:** `OrderStateMachine` is the only place that decides which status changes are allowed.
- **Events after commit:** `OrderPlaced` and the observers only fire once the transaction has committed, so a rolled back order never sends an email.
- **One error format:** every expected business error extends `BusinessRuleException`, and one renderer in `bootstrap/app.php` turns it into a clean 422.
- **No lazy loading surprises:** lazy loading is disabled outside production, so a missing `with()` fails in development, not in production.

## Background jobs and email

```
OrderPlaced event (after commit)
  → SendOrderPlacedEmail listener
  → SendOrderPlacedEmailJob (queued)
  → OrderPlacedMail
```

- **Order confirmation:** sent to the customer after checkout.
- **Low stock alert:** `LowStockDetected` fires only when stock crosses below the item's threshold (default 10), so admins are not spammed. One queued job mails each admin, and a second listener writes it to the admin log.
- **Account emails:** verification, password reset and "email verified" are queued too.

Queues use the `database` driver. Run `php artisan queue:work` to process them. In production use a supervised worker.

## Caching

The public product list and category list are cached for 10 minutes per page. Product and category observers clear them after any create, update or delete, including changes made in the admin panel. Filtered and searched product lists are not cached, and neither is anything in the admin panel, because staff need live numbers.

Cache hits, misses and clears are logged to the `admin` channel. The cache uses a version number in each key, because the `database` driver has no tags. `config/cache.php` lists the classes allowed to come back from the cache, so if you cache a new type of object, add it there.

## Logging

| File in `storage/logs` | Contents |
|---|---|
| `laravel.log` | general application log and errors |
| `auth.log` | sign-ins, registrations, password changes |
| `admin.log` | catalog, inventory, user changes, cache activity, low stock alerts |
| `customer.log` | customer activity such as orders |

## Testing

```bash
php artisan test                           # the whole suite
php artisan test --filter=OrderApiTest     # one class
```

The tests use an in-memory SQLite database and fake mail, so they never touch your data. They cover:

- authentication, tokens and email verification;
- catalog, cart, checkout, cancelling, the order state machine and stock movements;
- concurrency rules (rollback on failure, no double order);
- events, queued emails and the low stock alert;
- every Filament screen and its actions;
- search, filters and sorting, including invalid input;
- caching: hits, clears, and a run against the real `database` cache store;
- the API documentation: every route is documented and the documented filters match the real ones.

## Design decisions

- **Domains over layers by type.** A feature's code lives together, so a change to orders touches the Order domain only.
- **Actions for writes.** One class per use case, called by the API and by the admin panel. This is what keeps the two in agreement.
- **Pessimistic locking for stock.** Overselling is the worst bug a warehouse can have, so rows are locked inside the transaction instead of retrying after a conflict.
- **Version number cache keys.** The simplest way to clear every cached page at once on a driver without tags.
- **Whitelisted filters.** Sort columns and filters come from a fixed list in the request class. Search text is escaped so `%` and `_` are plain characters.
- **Admin panel does not use the cache.** Staff must see current data.

## Project status and roadmap

**Done:** authentication, catalog, inventory with movement history, cart, checkout, order lifecycle, queued emails, low stock alerts, admin panel, caching, search and filters, API documentation, automated tests.

**Not built yet, in the planned order:**
1. Docker setup, continuous integration (tests on every push) and a hosted demo.
2. React storefront for customers.
3. Purchasing: suppliers, purchase orders and receiving goods into stock.
4. Product images (upload endpoint and admin screen).
5. Payments through a gateway interface, starting with a fake gateway. A `payments` table exists, but no payment flow yet.

## License

Released under the [MIT license](https://opensource.org/licenses/MIT).
