# FarisCommerce (IT-2001 Web Programming Project)

A clothing web shop built as a **single-page application**: an HTML/CSS/JS frontend (jQuery, Bootstrap) talks to a **FlightPHP REST API** over AJAX, and the data lives in **MySQL** (accessed through PDO).

**Features**
- Register and log in with hashed passwords. A **JWT** token is sent with every request.
- Two roles. **admin:** full CRUD on all 8 entities in an admin panel, plus statistics. **user:** shops with a server-side cart, places orders and sees their own order history on a personal dashboard.
- Store with categories, search, price filter and sorting, plus product pages.
- **Discover** page that searches an external API (DummyJSON products).
- Middleware for JWT authentication, role checks, request logging, error handling and CORS. Logs go to `backend/logs/info.log` and `backend/logs/error.log`.
- OpenAPI 3.1 documentation with Swagger UI.
- A responsive layout that works on mobile.

## Quick start

Requirements: PHP 8.1+ (with `pdo_mysql` and `curl`), MySQL or MariaDB, and Composer.

```sh
composer install
# 1. import backend/database.sql (creates the fariscommerce database with sample data)
# 2. copy backend/config/config.example.php to backend/config/config.local.php and fill in
#    the DB credentials and a jwt_secret: php -r "echo bin2hex(random_bytes(32));"
php -S 127.0.0.1:8000 -t backend backend/index.php   # API (Terminal 1)
php -S 127.0.0.1:5500 -t frontend                     # website (Terminal 2)
```

| URL | |
|---|---|
| http://127.0.0.1:5500 | the shop (SPA) |
| http://127.0.0.1:8000/docs | Swagger UI (log in via `POST /api/auth/login`, then **Authorize** with the token) |

**Sample accounts:**

| Role | Email | Password |
|---|---|---|
| admin | `admin@fariscommerce.com` | `Admin123!` |
| user | `user@fariscommerce.com` | `User123!` |

Re-importing `database.sql` resets all data to these samples.

## Deployment
**Live link:** https://fariscommerce.onrender.com


| Role | Email | Password |
|---|---|---|
| admin | `admin@fariscommerce.com` | `Admin123!` |
| user | `user@fariscommerce.com` | `User123!` |

The free instance sleeps when idle, so the first request can take about a minute.

Render hosts the Dockerized PHP/Apache application. Render does not provide a
managed MySQL service, so the database must be hosted by a MySQL-compatible
provider and connected through environment variables. The container serves the
SPA and API from the same origin.

The included `Dockerfile`, `deploy/apache.conf` and `render.yaml` provide the
deployment setup. See [DEPLOY_RENDER.md](./DEPLOY_RENDER.md) for the step-by-step
Render checklist. Configure these environment variables in the web service:

| Variable | Purpose |
|---|---|
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` | Application database connection (Railway/MySQL variable names such as `MYSQLHOST` are also supported) |
| `DB_SSL_CA` | CA certificate path when the database requires TLS (`/etc/ssl/certs/ca-certificates.crt` for TiDB Cloud) |
| `JWT_SECRET` | Long random JWT signing secret |
| `CORS_ALLOWED_ORIGINS` | Comma-separated origins (normally the deployed application URL) |
| `JWT_TTL_SECONDS`, `APP_TIMEZONE`, `LOG_DIR` | Optional application settings |

Import `backend/database.sql` into the hosted MySQL database, set the variables
above, deploy the repository, and verify `/api/products`, `/docs`,
`/openapi.json`, registration/login, checkout, and
`/api/external-search?q=shirt`.

## Tests

```sh
php tests/api_smoke_test.php      # with the API running: expects "PASSED 96  FAILED 0"
```

It checks login, roles (401/403), the cart, checkout, CRUD on every entity, validation and the external API.

## More

- [PRESENTATION.md](./PRESENTATION.md): laptop setup (Windows/XAMPP or Linux), how the project works, and a demo script.
- [AGENTS.md](./AGENTS.md): code map and conventions. [docs/AI_LOG.md](./docs/AI_LOG.md): AI usage log.
