# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

A Laravel 13 JSON API for a warehouse / e-commerce backend (catalog, inventory, cart, orders). Auth is Laravel Sanctum bearer tokens; API docs are generated with l5-swagger. There is no frontend in this repo (the Vite/Tailwind files are the Laravel skeleton defaults). User-facing messages and exception texts are written in Arabic; keep new ones consistent.

## Commands

```sh
composer setup              # install deps, create .env, key:generate, migrate, npm build
composer dev                # runs `php artisan dev` (server + queue + logs)
php artisan migrate --seed  # seeders: User, Category, Product

composer test               # config:clear + php artisan test
php artisan test --filter=OrderApiTest                       # one test class
php artisan test --filter=test_pending_order_can_be_cancelled  # one test method
php artisan test tests/Feature/CartApiTest.php               # one file

vendor/bin/pint             # code style (Laravel Pint)
php artisan l5-swagger:generate   # regenerate OpenAPI docs, served at /api/documentation
```

`composer.lock` resolves packages that need PHP >= 8.4.1 even though `composer.json` says `^8.3`. Tests use PHPUnit (not Pest) with in-memory SQLite (`phpunit.xml`).

## Architecture

Code is organised by domain under `app/Domains/{Identity,Catalog,Inventory,Cart,Order,Payment,Shared}`, each split into layers:

- `Domain/` – enums, domain exceptions, and the order `StateMachine`. No Eloquent here.
- `Application/` – single-purpose `Actions/` (`execute()` method) and `Services/`; this is where business logic and DB transactions live.
- `Infrastructure/` – Eloquent `Models/`, `Observers/`, logger `Services/`, middleware.
- `Presentation/` – `Http/{Controllers,Requests,Resources}` and `Docs/` (OpenAPI annotation classes, one per domain; `Shared/Presentation/Docs/OpenApiInfo.php` holds the global info).
- `Policies/` – sit at the domain root, not inside a layer.

Models live in domain namespaces (e.g. `App\Domains\Identity\Infrastructure\Models\User`), so Laravel's policy auto-discovery does not find them. Policies are registered by hand in `App\Providers\AppServiceProvider::boot()` (currently Cart, Inventory, Category, Product). Observers are registered in `App\Providers\ObserverServiceProvider`. Both providers are listed in `bootstrap/providers.php`. `Catalog/Infrastructure/Providers/CatalogServiceProvider` is not registered there.

### Request flow

- All routes are in `routes/api.php` under `/api/v1`. Groups: public auth (throttled), public catalog reads, `auth:sanctum`, `auth:sanctum` + `verified` (profile mutations), `admin` prefix (`auth:sanctum` + `admin` middleware alias → `EnsureUserIsAdmin`, which checks `User::isAdmin()`), cart and orders.
- Controllers authorise with `Gate::authorize(...)`, validate with FormRequests, delegate to an Action/Service, and return API Resources.
- Response envelope is `{ success, status_code, message, data | errors }`. Controllers produce it via the `App\Http\Controllers\Concerns\ApiResponse` trait (`successResponse` / `errorResponse`); the same shape is also available as `response()->success()` / `response()->error()` macros defined in `AppServiceProvider`.
- Exception → HTTP mapping is centralised in `bootstrap/app.php` (`withExceptions`). A new domain exception needs a `render` entry there, otherwise it becomes a 500.

### Domain rules worth knowing

- **Placing an order** (`Order/Application/Actions/PlaceOrderAction`): inside one `DB::transaction`, it locks each inventory row with `lockForUpdate()`, checks stock and `is_active`, snapshots product name/price into `order_items`, decrements stock, writes a `StockMovement` (`type` `out`, `reference_id` = order id) and empties the cart. Stock changes should always come with a stock movement.
- **Order status** changes go through `Order/Domain/StateMachine/OrderStateMachine`: pending → confirmed|cancelled, confirmed → processing|cancelled, processing → shipped → delivered. Delivered and cancelled are final.
- **Logging**: each domain has an `Infrastructure/Services/*LoggerService` that writes to dedicated daily channels defined in `config/logging.php` (`auth`, `admin`, `customer`, `domain_errors`), usually called from observers.
- **Payment** has only a model and migration so far; there is no payment flow.

# How to help me
I'm a student. Don't write full features unless I ask.
- Explain the concept first, then give hints or a plan.
- Review my code for bugs, race conditions and layering mistakes.
- When you write code, explain every part.
- Run
`
php artisan test`
after every change.



## Core Operating Rules (Strict)
- **Strict Scope Only:** Execute ONLY what is explicitly requested in the prompt. Do not take initiative to "improve," clean up, or refactor adjacent code.
- **No Unsolicited Changes:** Never modify formatting, variable names, imports, comments, or file structure in parts of a file unrelated to the current task.
- **No Destructive Actions:** Never delete, rename, or move files, directories, or database migrations without explicit permission first.
- **Minimal Diffs:** Keep edits as small and surgical as possible. Touch only the exact lines required to fulfill the request.
- **Ask Before Expanding:** If fulfilling a task requires altering another module, adding a dependency, or changing an existing contract/schema, STOP and ask before making the change.

## Workflow & Verification
1. **Inspect First:** Read the relevant files to understand existing patterns and conventions before writing code.
2. **State Plan Briefly:** For multi-file edits, state which exact files and functions you will touch before modifying them.
3. **Verify Locally:** Run existing tests or linters relevant to the changed files only. Do not modify existing tests to make them pass unless explicitly asked.

## Forbidden Actions
- Do NOT run destructive git commands (`git reset --hard`, `git clean`, `git push --force`, `git checkout .`).
- Do NOT install, upgrade, or remove packages/dependencies unless explicitly instructed.
- Do NOT touch `.env` files, secrets, or server/deployment configs unless explicitly instructed.
- Do NOT leave `TODO` comments, placeholder stubs, or mock implementations instead of finishing the requested logic.

## Frontend UI & Component Standards

### Core Philosophy
- Keep components **small, clear, and boring**. Prioritize readability over clever abstractions.
- Every component must have **one clear responsibility** and stay under ~120 lines. If a component grows larger, split it into smaller sub-components (e.g., `ProductTable.jsx`, `ProductRow.jsx`, `ProductFormModal.jsx`).
- Do **not** install extra UI libraries, state managers (Redux, Zustand), or animation packages unless explicitly requested. Use React state, props, and standard React Router.

### Folder Structure
- `src/api/` — All HTTP requests, auth headers, and API response mapping. UI components must never call `fetch` or `axios` directly.
- `src/components/ui/` — Simple, reusable building blocks (`Button`, `Input`, `Modal`, `Badge`, `Table`, `Spinner`, `EmptyState`). Keep these completely free of domain/business logic.
- `src/features/<domain>/` — Screens and components for one domain (e.g., `categories/`, `products/`, `inventory/`, `orders/`).
- `src/styles/tokens.css` — All colors, spacing, font sizes, and border radii as CSS variables.

### Styling Rules
- Match the provided Figma layout, spacing, and color palette using CSS variables from `tokens.css`.
- Never hardcode random hex colors or magic pixel values inside feature components.
- Keep layouts responsive across desktop and mobile without overly complex CSS hacks.

### Data, State & Backend Boundaries
- **No frontend business logic:** Never calculate stock availability, order totals, or user permissions in React. Always render values returned by the backend API.
- **Strict API contract:** Only use endpoints and JSON field names defined in our backend API responses. Never invent fields or leave inline mock arrays inside UI components.
- **Required view states:** Every page or list that loads data must explicitly handle 4 states:
  1. `loading` (spinner or skeleton)
  2. `error` (clear error message + retry option)
  3. `empty` (clean empty state message)
  4. `populated` (normal UI)
- **Form safety:** Always disable submit buttons while a request is in flight (`isSubmitting`) and display field-level validation errors returned by the backend (`422` responses).

### Change Boundaries
- Build or modify **only** the requested screen or component. Never refactor unrelated files or rename existing components without asking first.