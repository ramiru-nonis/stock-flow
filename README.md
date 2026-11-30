# Stock Flow: Simple Inventory / Stock Tracker for a Small Shop

A Laravel 12 application that tracks what a small shop has on its shelves, records
every stock change in a permanent audit trail, and warns when items run low.

## The business problem

Small shops often track stock on paper or in a shared spreadsheet. Counts drift,
nobody can say who changed a figure or why, items run out unnoticed, and every
person with the file can change everything. Stock Flow solves this:

- Quantities change **only** through recorded Stock In and Stock Out operations.
- Every change stores who, what, how many, why and when.
- Each product has its own low-stock threshold.
- The owner and staff have different, server-enforced permissions.

## Roles

| Capability | Owner | Staff |
|---|:---:|:---:|
| Log in / log out | ✅ | ✅ |
| Dashboard, recent movements, low-stock alerts | ✅ | ✅ |
| View and search products; view categories | ✅ | ✅ |
| Record Stock In / Stock Out with reason and note | ✅ | ✅ |
| Low Stock page | ✅ | ✅ |
| Add, edit, delete products | ✅ | ❌ |
| Add, edit, delete categories | ✅ | ❌ |
| Full filterable Stock History | ✅ | ❌ |
| Add, deactivate, reactivate staff | ✅ | ❌ |

Public registration is disabled. Owners are created only from the server console.

## Technology

Laravel 12 · PHP · MySQL / MariaDB · Eloquent · Jetstream (Livewire stack) ·
Fortify · Livewire 3 · Sanctum · Tailwind CSS 3 · Blade · Vite · PHPUnit 11 ·
[ExchangeRate-API](https://www.exchangerate-api.com)

## Requirements

- **PHP 8.4.1 or newer.** `composer.json` allows `^8.2`, but the versions in
  `composer.lock` (Symfony 8 components) need 8.4.1.
- PHP extensions: `pdo_mysql`, `mbstring`, `openssl`, `ctype`, `curl`, `dom`,
  `fileinfo`, `tokenizer`, `xml`
- Composer 2, Node.js 20.19+ or 22.12+, npm
- MySQL. This is the only database the project uses, for both the app and its
  tests. XAMPP's "MySQL" is MariaDB, which uses the same Laravel `mysql` driver;
  the project was verified on MariaDB 10.11. On Oracle MySQL use 8.0.16 or newer,
  the first version that enforces `CHECK` constraints.

## Installation

```bash
composer install
npm install
cp .env.example .env        # only if you do not already have a .env
php artisan key:generate    # only for a new .env
```

### MySQL configuration

Create the database (phpMyAdmin, or the command line):

```sql
CREATE DATABASE stock_flow CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Then set these values in `.env`:

```dotenv
APP_NAME="Stock Flow"
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=stock_flow
DB_USERNAME=root
DB_PASSWORD=
```

### Migrations and demo data

```bash
php artisan migrate --seed
```

To start again from an empty database (this **deletes all data**):

```bash
php artisan migrate:fresh --seed
```

### Demo accounts (development only)

| Role | Email | Password |
|---|---|---|
| Owner | `owner@stockflow.test` | `password` |
| Staff | `staff@stockflow.test` | `password` |

These are for local demonstration. The seeder **refuses to run when
`APP_ENV=production`**. You can choose a different password with
`DEMO_USER_PASSWORD` before seeding. In production, create the owner with:

```bash
php artisan shop:create-owner
```

## Running the application

```bash
php artisan serve           # http://localhost:8000
npm run dev                 # second terminal: Vite with hot reload
```

For a build without the Vite dev server, run `npm run build`.
`composer run dev` starts the server, a queue listener, logs and Vite together.
It uses `php artisan pail`, which needs the `pcntl` extension and so does not
work on Windows. On Windows, use the separate commands.

### Queue worker and scheduler (optional)

The app works fully **without** either one: if no rate is cached, it is fetched
during the request. They only keep the exchange rate warm in advance.

```bash
php artisan queue:work      # processes the RefreshExchangeRate job
php artisan schedule:work   # runs the scheduler locally
php artisan schedule:list   # shows what is scheduled
```

| Task | Frequency |
|---|---|
| `RefreshExchangeRate` job | every 4 hours (the cached rate lasts 6) |
| `sanctum:prune-expired` | daily |

On a server, add one cron entry, `* * * * * php /path/artisan schedule:run`, and
keep `queue:work` running under a process manager.

## ExchangeRate-API setup

Prices are **stored only in LKR**. The USD figure is calculated when the page is
rendered and is never saved.

1. Get a free key at <https://www.exchangerate-api.com>.
2. Add it to `.env` (never to `.env.example` or Git):
   ```dotenv
   EXCHANGE_RATE_API_KEY=your-key-here
   ```
3. Run `php artisan config:clear`.

Optional settings: `SHOP_BASE_CURRENCY` (LKR), `SHOP_DISPLAY_CURRENCY` (USD),
`SHOP_TIMEZONE` (Asia/Colombo).

How [`ExchangeRateService`](app/Services/ExchangeRateService.php) behaves:

| Situation | Result |
|---|---|
| Fresh rate cached | Used; no HTTP request |
| Cache expired | One request (3 s timeout; one retry for network or 5xx errors) |
| Request fails or response is invalid | Last successful rate; a warning is logged |
| Never fetched, or no key | LKR prices only, with a short notice |
| Just after a failure | No new request for 5 minutes, so pages stay fast |

One rate is reused for every row on a page. The key is sent as an
`Authorization: Bearer` header, so it never appears in a URL or URL log.

## Running tests

Tests **wipe their database**, so they use a separate one. Create it once:

```sql
CREATE DATABASE stock_flow_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Then, with MySQL running:

```bash
php artisan test
```

[`phpunit.xml`](phpunit.xml) selects `stock_flow_test`; the host, username and
password come from `.env`. As a safeguard,
[`tests/TestCase.php`](tests/TestCase.php) stops **before anything is wiped** if
the database in use does not end in `_test` (for example, because of a cached
config or a `DB_DATABASE` shell variable).

All ExchangeRate-API traffic is faked with `Http::fake()`, and
`Http::preventStrayRequests()` fails any test that tries a real request.

## REST API (Sanctum)

Base URL: `http://localhost:8000/api`. Send `Authorization: Bearer <token>`.

| Method | Endpoint | Token ability | Role |
|---|---|---|---|
| POST | `/tokens` | none (email + password) | any active user |
| GET | `/user` | any | any |
| GET | `/products` (`search`, `category_id`, `per_page`) | `inventory:read` | owner, staff |
| GET | `/products/{product}` | `inventory:read` | owner, staff |
| GET | `/low-stock` | `inventory:read` | owner, staff |
| GET | `/stock-movements` (`product_id`, `user_id`, `type`, `reason`, `per_page`) | `inventory:read` | **owner only** |
| POST | `/stock-movements` | `stock:write` | owner, staff |
| DELETE | `/tokens/current` | any | revoke this token |
| DELETE | `/tokens` | any | revoke all my tokens |

There are deliberately no API routes for managing products, categories or staff.

A request must pass **both** checks: the token ability (what this token may do)
and the policy (what this user may do). A staff token with every ability still
cannot read the stock history.

Create tokens either on the **API Tokens** page in the app, or through the API
(bash / Git Bash syntax; in PowerShell use `curl.exe` or Postman):

```bash
# 1. Get a token (the optional "abilities" array requests less than everything)
curl -X POST http://localhost:8000/api/tokens \
  -H "Accept: application/json" \
  -d email=staff@stockflow.test -d password=password -d device_name=demo

# 2. Read products
curl http://localhost:8000/api/products -H "Authorization: Bearer TOKEN"

# 3. Record a sale
curl -X POST http://localhost:8000/api/stock-movements \
  -H "Authorization: Bearer TOKEN" -H "Content-Type: application/json" \
  -d '{"product_id":1,"type":"out","reason":"sale","quantity":2,"note":"API demo"}'

# 4. Revoke the token
curl -X DELETE http://localhost:8000/api/tokens/current -H "Authorization: Bearer TOKEN"
```

Status codes: `200` OK, `201` created, `204` revoked, `401` no or invalid token,
`403` not permitted, `404` not found, `422` validation error or insufficient
stock, `429` rate limited.

Rate limits: 60 requests per minute; `/tokens` allows 5 per minute per email and
IP. Tokens from `/tokens` expire after 30 days (`API_TOKEN_TTL_DAYS`). Tokens
created on the web page have no expiry, so revoke them there when finished.
Accounts using two-factor authentication must create tokens on the web page.

## Architecture

```
Browser ─► Routes (auth + "can:" policy middleware)
            ├─► Controllers ─► Form Requests ─► Eloquent
            └─► Livewire components ─────────┐
API client ─► Sanctum + abilities ─► API controllers ─► API Resources
                                             │
                      Livewire form / API ─► StockService
                                              │  DB::transaction + lockForUpdate
                                              ▼
                           StockMovementRecorded (dispatched after commit)
                              ├─► FlushInventoryCache
                              └─► LogStockMovement
```

| Location | Responsibility |
|---|---|
| `app/Services/StockService.php` | The only code that changes stock |
| `app/Services/ExchangeRateService.php` | API call, validation, caching, fallback |
| `app/Services/InventoryStatsService.php` | Cached dashboard counters |
| `app/Support/StockMovementRules.php` | Rules shared by the web form and the API |
| `app/Enums` | Roles, movement types, reasons, token abilities |
| `app/Policies` | All role-based authorization decisions |
| `app/Observers/InventoryCacheObserver.php` | Flushes counts when products or categories change |
| `app/Livewire` | `ProductTable`, `StockMovementForm`, `LowStockTable`, `StockHistoryTable` |
| `app/Events`, `app/Listeners`, `app/Jobs` | Event-driven side effects and background refresh |

### How a stock change stays correct

`StockService` opens a transaction and re-reads the product with
`lockForUpdate()`. Any other request for the same product now waits. It checks
that the result is not negative, saves the quantity, and inserts the
`StockMovement`. Both writes commit together or not at all. The event fires only
after the commit.

Without the lock, two tills could both read "5 in stock" and both sell 5.

### Database

```
users ──────────< stock_movements >────────── products >────────── categories
                  (audit trail)               (soft deletes)
```

| Table | Key columns |
|---|---|
| `users` | name, email (unique), password, `role` (owner/staff), `is_active` |
| `categories` | name (unique), description |
| `products` | category_id, name, sku (unique), description, selling_price, quantity, low_stock_threshold, deleted_at |
| `stock_movements` | product_id, user_id, type (in/out), reason, quantity, note, timestamps |

(Jetstream and Sanctum add their own standard columns and tables.)

- Foreign keys use **restrict on delete**: the database refuses to remove a user,
  product or category that is still referenced.
- `quantity` is unsigned. MySQL/MariaDB also get `CHECK` constraints for
  `stock_movements.quantity > 0` and `selling_price >= 0`.
- Indexes: `sku` (unique), `products.name`, `products.category_id`,
  `(product_id, created_at)`, `(user_id, created_at)`, `created_at`.

### Design decisions

- **New products start at 0 stock.** The opening quantity is entered as a Stock
  In, so every unit is explained by the audit trail.
- **Audit records are append-only.** The `StockMovement` model throws on update
  or delete. This guards the Eloquent model path; direct SQL by a database
  administrator is outside it.
- **Staff are deactivated, never deleted.** Deactivating also deletes their
  tokens and database sessions. History still shows their name.
- **Products are soft-deleted.** Their SKU stays reserved and their history stays
  readable.
- **A category that has ever held a still-retained product cannot be deleted**,
  including soft-deleted products, because history depends on them.

## Security controls

| Threat | Mitigation in this system |
|---|---|
| Unauthorized product, category or staff changes | Policies on every route, repeated in Form Requests; hidden buttons are only cosmetic |
| Calling Livewire actions directly | Components authorize in `boot()` (every request); the movement type is `#[Locked]` |
| Creating or becoming an owner | Registration disabled; `role` is not mass assignable; staff form forces `staff`; owners come from the console |
| Password theft | Laravel hashing (bcrypt); stronger password rules in production; optional two-factor authentication |
| Password guessing | Rate limits on web login and `/api/tokens` |
| Two-factor bypass through the API | `/api/tokens` refuses accounts that use two-factor authentication |
| Former staff keeping access | `EnsureUserIsActive` middleware; tokens and sessions removed on deactivation |
| SQL injection | Eloquent and query builder with bound parameters; the only raw SQL is two fixed `CHECK` statements in migrations |
| CSRF | Laravel CSRF protection on all web forms and Livewire requests |
| XSS | Blade `{{ }}` escaping; `Js::from()` for values used in JavaScript; input validation |
| Mass assignment | Explicit `$fillable`; `quantity`, `role`, `is_active` excluded |
| Unauthorized API access | Sanctum tokens, token abilities **and** policies; revocation and expiry |
| Leaking data through the API | API Resources list allowed fields; generic 404 message |
| Negative or incorrect stock | Validation, transaction, row lock, unsigned column, `CHECK` constraint |
| Tampering with history | Append-only model, restrict-on-delete foreign keys, account deletion disabled |
| API key exposure | Environment variable via `config/services.php`; Bearer header; never logged |
| External API failure | Timeouts, limited retry, response validation, cache fallback, cooldown |
| Clickjacking and content sniffing | `SecurityHeaders` middleware (adds HSTS over HTTPS) |
| Sensitive log data | Stock logs contain identifiers and quantities, not notes or personal details |
| Accidental production data loss | `migrate:fresh` and `db:wipe` are blocked in production |

### Production checklist

```dotenv
APP_ENV=production
APP_DEBUG=false          # never expose stack traces or configuration
APP_URL=https://your-domain
FORCE_HTTPS=true
SESSION_SECURE_COOKIE=true
LOG_LEVEL=warning
```

Also configure a real mail provider for password resets, use a database user with
its own strong password, serve only the `public/` directory, run
`php artisan optimize`, and create the owner with `php artisan shop:create-owner`.
Behind a load balancer or proxy, configure Laravel's trusted proxies.

## Local password reset

`MAIL_MAILER=log` means reset links are written to `storage/logs/laravel.log`.
