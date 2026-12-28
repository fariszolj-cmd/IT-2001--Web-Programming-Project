# AI usage log

This log records where AI tools were used in the FarisCommerce project, what they produced, and how the result was checked. All AI output was reviewed, run and tested before it was committed.

| Field | Meaning |
|---|---|
| Tool | AI assistant used |
| Task | What was asked |
| Output | What the AI produced or changed |
| Verification | How it was checked |

---

## Milestones 1–3 (October – November 2026)

- **Tool:** AI coding assistant
- **Task:** Help with the entity services, bearer-token access control, CRUD routes, Swagger/OpenAPI docs and the external search endpoint.
- **Output:** Service layer per entity, FlightPHP routes, `openapi.json`, `ExternalSearchService`.
- **Verification:** Manual testing with Swagger UI and PowerShell `Invoke-RestMethod`, as described in the README.

## 2026-12-16 – Project check and test script

- **Tool:** Claude Code (Claude Opus 5.5)
- **Task:** Run and test the whole project on a fresh machine and prepare it for presentation.
- **Output:** Fixed the `#order-complete` router path, the Font Awesome stylesheet path and a broken "Shop more" link; added optional DB `port` config; added `tests/api_smoke_test.php` and `PRESENTATION.md`.
- **Verification:** Ran the API test script (52/52 checks passed at that time) and loaded every frontend view over HTTP.

## 2026-12-16 – Milestone 4: authentication, authorization, middleware, logging, connected frontend

- **Tool:** Claude Code (Claude Opus 5.5)
- **Task:** Implement Milestone 4 in a simple way, with admin and user accounts and about 10 clothing products.
- **Output:**
  - Database: `password_hash`, `role` and `created_at` on users; `description` and `image_url` on products; new `cart_items` table; 10 clothing products in 5 categories; sample admin and user accounts.
  - Backend: register/login with bcrypt hashes and JWT (`firebase/php-jwt`); `AuthMiddleware`, reusable `RoleMiddleware`, `RequestLoggerMiddleware`, `ErrorHandlerMiddleware`, `CorsMiddleware`; `Logger` writing `info.log` and `error.log`; user-scoped cart/checkout/orders (`ShopService`); admin statistics; CRUD for the new `cart_items` entity; OpenAPI spec regenerated for all routes.
  - Frontend: AJAX wrapper that sends the JWT on every request, redirects to login on 401 and shows a message on 403; role-aware header and routes; every page loads data from the API (home, store with filters, product detail, cart, checkout, order confirmation, personal dashboard); admin panel with CRUD for all 8 entities; Discover page for the external API. Removed unused static templates.
- **Verification:**
  - `php tests/api_smoke_test.php`: 96/96 API checks passed (login, wrong password, tampered token, 401/403 per role, cart, checkout, own-orders isolation, CRUD on every entity, validation, conflicts, external API).
  - Browser test with Playwright (headless Chromium): 20/20 flows passed with no console errors – guest browsing and filters, 401 redirect when a guest adds to cart, register, login, cart changes, checkout, dashboard, 403 for a user on the admin panel, admin creating/editing/deleting products and users, mobile viewport.
  - OpenAPI file validated with `openapi-spec-validator`; Swagger UI loads all operations.
  - Screenshots of each page were reviewed.

## 2026-12-28 – Milestone 5 repository preparation

- **Tool:** Copilot SDK (AI coding assistant)
- **Task:** Audit Milestone 5 frontend MVC and validation requirements and prepare a Render deployment.
- **Output:** Added an explicit frontend service layer (`frontend/js/services.js`) and moved controller/page/backend calls behind those services so page scripts do not call `Api` directly. Added `render.yaml` and `DEPLOY_RENDER.md`, and updated the README deployment section for Render plus an external MySQL provider.
- **Verification:** Searched frontend JavaScript for direct `Api.*` calls outside `api.js` and `services.js`; syntax-checked changed JavaScript and PHP files locally where tooling permits. Live Render deployment and database connection remain pending because hosting credentials and the public URL were not provided.
- **Reviewed by student:** _add your notes here after reviewing the changes_

## 2026-12-19 – Users can change their own password

- **Tool:** Claude Code (Claude Opus 5.5)
- **Task:** Let a logged-in user change their own password, kept simple.
- **Output:** `AuthService::changePassword()` checks the current password with `password_verify()` and saves the new one as a bcrypt hash (8–72 characters); new route `PUT /api/my/password` (logged in, user id taken from the JWT); "Change password" form on the My account page; OpenAPI entry; info/warning log lines.
- **Verification:** `php tests/api_smoke_test.php`: 103/103 passed, including 7 new checks (no token 401, wrong current password 400, too short 400, empty body 400, success 200, old password rejected, new password accepted). Also tested with curl against the running API, and syntax-checked the frontend JavaScript.
- **Reviewed by student:** _add your notes here_

## 2026-12-26 – Milestone 5 frontend validation and deployment preparation

- **Tool:** Copilot SDK in VS Code
- **Task:** Prepare Milestone 5 work for frontend validation and deployment.
- **Output:** Added login/register client-side validation, environment-variable support to the database configuration, Docker/Apache deployment configuration for serving the SPA and API from one origin, and deployment instructions in the README.
- **Verification:** Pending local PHP/JavaScript syntax and container configuration checks; public deployment and live URL require a hosting account and database credentials.
- **Reviewed by student:** _add your notes here_

## 2026-12-28 – Milestone 5 deployment fixes

- **Tool:** Claude (Claude Sonnet 5.6)
- **Task:** Check Milestone 5 requirements and fix what would break the deployment.
- **Output:** Fixed Apache rewrites (`/api` and `/docs` returned 404), gave Apache write access to the log folder, added default external API settings for env-only hosting, added `DB_SSL_CA` for TLS databases, tightened some client and server validations, updated the deploy guide for TiDB Cloud.
- **Verification:** `tests/api_smoke_test.php` against Apache with the project's vhost and environment-only configuration (102 passed; the live DummyJSON search needs internet, which the test environment did not have). Docker image and hosted database not tested.
- **Reviewed by student:** _add your notes here_
