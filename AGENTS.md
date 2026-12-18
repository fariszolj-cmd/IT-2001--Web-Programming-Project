# AGENTS.md – guide for AI coding assistants

This is the code-checked handoff for **FarisCommerce**, the IT-2001 Web Programming project: a clothing web shop built as a single-page application. Read it before changing anything; the code remains the source of truth. Log meaningful AI-assisted work in `docs/AI_LOG.md`.

## Course rules that must stay true

- Stack: **PHP + FlightPHP** REST API, **PDO** for MySQL, frontend is **plain HTML/CSS/JS** (jQuery, Bootstrap). Never mix backend and frontend code: `backend/` is pure PHP, `frontend/` is static files only.
- The frontend is a **single page app** (hash router) and talks to the API **only via AJAX**. No hard-coded entity data in the frontend.
- **JWT** authentication, **two roles** (`admin`, `user`), role checks as reusable middleware.
- Extra middleware (request logging, error handling, CORS), an **info log** and an **error log**.
- API documented in **OpenAPI** (`backend/openapi.json`, Swagger UI at `/docs`). Update it with every route change.
- Secrets (DB credentials, JWT secret, API keys) live only in `backend/config/config.local.php` (git-ignored). `config.example.php` is the committed template.
- At least 5 entities with CRUD (there are 8), one external API (DummyJSON), mobile friendly.

## Repository map

```text
backend/
  index.php                 Entry: CORS + request logger on Flight "start", loads routes, Flight::start()
  routes/api.php            All routes, grouped by access level (public / logged in / admin)
  middleware/
    AuthMiddleware.php      Verifies "Authorization: Bearer <JWT>", loads user, Flight::set('user')
    RoleMiddleware.php      Reusable role check: new RoleMiddleware('admin') or ('admin','user')
    RequestLoggerMiddleware.php  One info.log line per request (method, path, status, ms, user, ip)
    ErrorHandlerMiddleware.php   Flight::map('error'): exception -> HTTP status + JSON + error.log
    CorsMiddleware.php      Allowed origins from config; answers OPTIONS preflight
  core/HttpException.php    Throw with a status (401, 403, 404, 409…) from anywhere
  core/Logger.php           info.log (INFO) and error.log (WARNING for 4xx, ERROR for 5xx)
  services/
    AuthService.php         register, login (password_verify), JWT issue/verify (firebase/php-jwt, HS256)
    ShopService.php         user-scoped cart, checkout (transaction), own orders; admin stats
    ApiService.php          generic CRUD dispatch to one EntityService per entity
    EntityService.php       field allowlist, required fields, per-field validation hook
    <Entity>Service.php     validation rules per entity (UserService hashes passwords)
    ExternalSearchService.php  DummyJSON product search (+ optional OLX seller listings)
  dao/BaseDao.php           prepared-statement CRUD; "hidden" columns are never returned
  dao/<Entity>Dao.php       table, primary key, writable columns
  config/Database.php       config loader + one shared PDO connection
  config/config.example.php template for config.local.php
  database.sql              schema + sample data (DROPS and recreates tables!)
  openapi.json, docs/       OpenAPI 3.1 spec + Swagger UI
  logs/                     info.log, error.log (git-ignored)
frontend/
  index.html                SPA shell: header (role-aware), #toast-area, #app
  js/config.js              API base URL (:5500 -> :8000/api, otherwise same origin /api)
  js/api.js                 Api.get/post/patch/del: adds JWT, 401 -> login page, 403 -> message; UI helpers
  js/auth.js                token storage, login/register/logout, .guest-only/.auth-only/.admin-only
  js/router.js              routes + access rules ("auth", "admin"), fires viewLoaded(route, params)
  js/pages/shop.js          home, store (filter/sort/search), product detail, discover (external API)
  js/pages/cart.js          cart, checkout, order confirmation
  js/pages/account.js       personal dashboard
  js/pages/admin.js         admin panel: stats + generic CRUD table/modal for all 8 entities
  views/*.html              HTML templates loaded by the router (no data in them)
  css/app.css               project styles on top of the Bootstrap template
tests/api_smoke_test.php    96 end-to-end API checks (needs the API running and fresh sample data)
PRESENTATION.md             laptop setup, demo script, how it works
```

## Access model

| Who | Can |
|---|---|
| Guest | `POST /api/auth/register`, `POST /api/auth/login`, `GET /api/products[/id]`, `GET /api/categories[/id]`, `GET /api/external-search` |
| user | everything a guest can + `GET /api/auth/me`, own cart `/api/my/cart…`, `POST /api/my/checkout`, own orders `/api/my/orders[/id]` |
| admin | everything + full CRUD on `users, categories, products, carts, cart_items, orders, payments, order_items` at `/api/{entity}[/{id}]` + `GET /api/admin/stats` |

`/api/my/...` routes always use the user id from the verified JWT, never from the request. Self-registration always creates role `user`; only an admin can create admins (via `/api/users`).

Route order matters in `routes/api.php`: specific routes (`/my/...`, `/admin/stats`, public GETs) are registered before the generic `/@entity` admin routes.

## Database

| Table | Columns | Notes |
|---|---|---|
| users | name, email (unique), password_hash (hidden), role enum(admin,user), created_at | |
| categories | name (unique) | delete restricted while products use it |
| products | category_id, name, description, price DECIMAL(10,2), image_url | |
| carts | user_id (unique) | created automatically on first cart use |
| cart_items | cart_id, product_id, quantity, unique(cart_id, product_id) | cascade on cart/product delete |
| orders | user_id, order_date | user delete restricted while orders exist |
| payments | order_id (unique), status pending/paid/failed/refunded | checkout records "paid" (simulated) |
| order_items | order_id, product_id, quantity | product delete restricted |

Order totals are computed from current product prices (no price snapshot column).

## HTTP status conventions

400 validation / bad JSON / bad id · 401 no or invalid JWT, wrong login · 403 role not allowed · 404 not found · 405 wrong method · 409 duplicate or still-referenced record · 500 unexpected (details only in `error.log`).

## Run and test

```sh
composer install
# import backend/database.sql, create backend/config/config.local.php from the example
php -S 127.0.0.1:8000 -t backend backend/index.php     # API + Swagger at /docs
php -S 127.0.0.1:5500 -t frontend                       # SPA
php tests/api_smoke_test.php                            # expects PASSED 96 FAILED 0 on fresh sample data
```

Sample logins: `admin@fariscommerce.com / Admin123!`, `user@fariscommerce.com / User123!`.

## Conventions for changes

- New entity: table in `database.sql`, DAO (allowlisted columns, hidden columns), EntityService with validation, register in `ApiService`, admin config in `frontend/js/pages/admin.js`, schemas + paths in `openapi.json`.
- Throw `HttpException` / `InvalidArgumentException` instead of writing error responses by hand.
- Frontend: render with `UI.esc()` for every API value (XSS); call the API only through `Api.*`; add new pages to `router.js` with the right `access`.
- Keep `README.md`, `PRESENTATION.md`, this file and `docs/AI_LOG.md` up to date.
- Not done yet: public hosting on a domain (required by the course), password reset, real payment provider.
