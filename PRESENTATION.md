# FarisCommerce: laptop setup, testing and presentation guide

Use this guide to set the project up on a new computer, check that everything works, and present it.

---

## 1. Set up on the laptop (one time, about 15 minutes)

### What you need
| Tool | Windows | Linux / macOS |
|---|---|---|
| PHP 8.1+ with `pdo_mysql` and `curl` | Install **XAMPP** (includes PHP + MySQL/MariaDB) | `sudo apt install php php-mysql php-curl mariadb-server` / `brew install php mariadb` |
| MySQL / MariaDB | Included in XAMPP: start **MySQL** in the XAMPP Control Panel | system service |
| Composer | <https://getcomposer.org/download/> (Windows installer; point it at `C:\xampp\php\php.exe`) | `sudo apt install composer` / `brew install composer` |
| Git | <https://git-scm.com> | already installed |

On Windows, check that `php -v` and `composer -V` work in a new PowerShell window. If `php` is not found, add `C:\xampp\php` to your PATH. Then make sure these lines in `C:\xampp\php\php.ini` do **not** start with `;`:
```
extension=curl
extension=pdo_mysql
```

### Get the code and install
```sh
git clone https://github.com/fariszolj-cmd/IT-2001--Web-Programming-Project.git
cd IT-2001--Web-Programming-Project
git checkout milestone-4      # until it is merged into main
composer install              # downloads FlightPHP and php-jwt into vendor/ (vendor is not in git)
```

### Create the database
Import `backend/database.sql`. It creates the `fariscommerce` database, all 8 tables, 10 clothing products and the two sample accounts. **Re-importing it resets everything to the sample data**, which is handy right before presenting.
- **XAMPP:** open <http://localhost/phpmyadmin>, select **Import**, choose `backend/database.sql`, then select **Go**.
- **Command line:** `mysql -u root -p < backend/database.sql` (on XAMPP the root password is empty by default: `C:\xampp\mysql\bin\mysql -u root < backend\database.sql`).

### Create your local config (never committed)
Copy `backend/config/config.example.php` to `backend/config/config.local.php` and fill in:
```php
'host' => '127.0.0.1',
'port' => 3306,
'database' => 'fariscommerce',
'username' => 'root',          // XAMPP default
'password' => '',              // XAMPP default is empty
'jwt_secret' => '...',         // run: php -r "echo bin2hex(random_bytes(32));"  and paste the result
```
Leave the other settings as they are.

---

## 2. Run it (before every presentation)

Open **two terminals** in the project folder:

```sh
# Terminal 1: the API (backend)
php -S 127.0.0.1:8000 -t backend backend/index.php

# Terminal 2: the website (frontend)
php -S 127.0.0.1:5500 -t frontend
```

| Open in browser | What it is |
|---|---|
| <http://127.0.0.1:5500> | The shop (single-page app) |
| <http://127.0.0.1:8000/docs> | Swagger UI: interactive API documentation |

Open the site on port 5500 (`127.0.0.1` or `localhost`). The API only accepts browser requests from the origins listed in `cors_allowed_origins`.

**Accounts:** admin `admin@fariscommerce.com` / `Admin123!` · user `user@fariscommerce.com` / `User123!`

### Check everything works (about 10 seconds)
Re-import `database.sql` first so the sample data is fresh. Then, with the API running:
```sh
php tests/api_smoke_test.php
```
The last line should read `PASSED 96  FAILED 0`. The test cleans up after itself.

If it fails:
| Symptom | Fix |
|---|---|
| `Cannot reach http://127.0.0.1:8000` | Terminal 1 isn't running |
| Everything returns `500` | DB not started, wrong username/password/port in `config.local.php`, or `database.sql` not imported. See `backend/logs/error.log` |
| Login returns 500, error.log mentions `jwt_secret` | set a `jwt_secret` of 32+ characters |
| Website shows "Cannot reach the API server" | API not running, or the site was opened from an address that isn't in `cors_allowed_origins` |
| `Call to undefined function curl_init` / `could not find driver` | enable `extension=curl` / `extension=pdo_mysql` in php.ini |
| `vendor/autoload.php` missing or `Class "Firebase\JWT\JWT" not found` | run `composer install` |
| External search returns `500` | no internet; everything else still works |

---

## 3. How the project works (what to explain)

### Big picture
```
Browser (SPA: HTML + jQuery + Bootstrap)                   port 5500
   │  AJAX + "Authorization: Bearer <JWT>"
   ▼
FlightPHP REST API                                         port 8000
   index.php ─ CorsMiddleware, RequestLoggerMiddleware     (every request)
   routes/api.php
     ├─ public routes          login, register, products, categories, external search
     ├─ [AuthMiddleware, RoleMiddleware('admin','user')]   /api/my/...  own cart, checkout, orders
     └─ [AuthMiddleware, RoleMiddleware('admin')]          /api/{entity} CRUD, /api/admin/stats
   services/  (validation, business rules) → dao/ (PDO prepared statements) → MySQL
   ErrorHandlerMiddleware  any exception → JSON error + error.log
```

### Authentication (JWT)
1. **Register:** `UserService` hashes the password with `password_hash()` (bcrypt). The plain password is never stored. New accounts always get role `user`.
2. **Login:** `AuthService` checks the password with `password_verify()`. If it's correct, it creates a **JWT** signed with HS256 using the secret from `config.local.php`. The token contains the user id, name, email, role and an expiry time (24 h).
3. The frontend stores the token in `localStorage`. **`js/api.js` adds it to every AJAX request** as `Authorization: Bearer <token>`.
4. **`AuthMiddleware`** runs before every protected route. It checks the signature and expiry, then loads the user from the database, so a deleted user's token stops working immediately. A missing, invalid or expired token returns **401**.

### Authorization (roles)
- **`RoleMiddleware`** is reusable. You attach it to a group of routes with the roles that may use them: `new RoleMiddleware('admin')` or `new RoleMiddleware('admin', 'user')`. The wrong role returns **403**.
- **user:** browse the catalog, manage their own cart, check out and see their own orders. The `/api/my/...` routes take the user id **from the token**, so nobody can see someone else's orders.
- **admin:** everything above, plus full CRUD on all 8 entities and the statistics.
- **In the UI:** the "Admin panel" link and button only appear for admins. If a user opens `#admin`, they see a 403 message. Any API 401 sends you to the login page and brings you back to where you were after login. Any 403 shows "You don't have permission".

### Additional middleware
| Middleware | What it does |
|---|---|
| `RequestLoggerMiddleware` | Runs for every request and writes one line to `info.log` after the response: method, URL, status, duration, user id, IP |
| `ErrorHandlerMiddleware` | Catches every exception and turns it into the right status and JSON: 400 validation, 401, 403, 404, 405, 409 conflict, 500. It writes `error.log` and never shows SQL or file paths to the client |
| `CorsMiddleware` | Lets the frontend on port 5500 call the API on port 8000 with the Authorization header. Only the allowed origins from the config can |

### Logging (`backend/logs/`)
- **info.log:** every request, plus events such as `User registered`, `User logged in` and `Order placed`.
- **error.log:** `WARNING` for client errors such as a wrong password or a 403, and `ERROR` for server errors, including the exception class and the file:line.
```
[2026-12-16 20:30:01] INFO GET /api/products 200 {"ms":1.3,"user_id":null,"ip":"127.0.0.1"}
[2026-12-16 20:30:05] INFO User logged in {"user_id":1,"role":"admin"}
[2026-12-16 20:30:09] WARNING GET /api/users You do not have permission to do this. {"status":403,"user_id":2}
```

### Connected frontend
- `js/router.js` loads each page from `views/` into the page without a reload. Routes marked `auth` or `admin` are protected.
- **Every page gets its data by AJAX:** products, categories, the cart (stored in the database per user), checkout, orders, the dashboard and the admin tables. The HTML views contain no product or order data.
- **Admin panel (`#admin`):** an overview with counts, revenue and recent orders, plus a tab for each entity with Add, Edit (in a form dialog) and Delete. Dropdowns for related records, such as a product's category or an order's customer, are filled from the API.
- **Discover page:** search the external DummyJSON API through our backend.

### Database (8 tables)
`users` (with `password_hash`, `role`), `categories`, `products` (with `description` and `image_url`), `carts` (one per user), `cart_items`, `orders`, `payments`, `order_items`.
Foreign keys protect the data. For example, you **can't delete a category that still has products** (409).

---

## 4. Demo script (about 7 minutes)

1. **Guest:** open <http://127.0.0.1:5500>. Show the products and categories loading from the API: browser DevTools → Network → `products`. Filter the store by category, search "denim", sort by price.
2. **401 behavior:** as a guest, click **Add to cart**. The API answers 401, and the app sends you to **Sign in** with a message.
3. **User:** log in as `user@fariscommerce.com`. You go straight back to the product. Add items, change quantities in the **Cart**, **Checkout**, and the order confirmation appears. Open **My account** to see the personal dashboard with order history and total spent.
4. **403 behavior:** still as the user, type `#admin` in the URL. The app shows "403 – Access denied". There's no Admin link in the menu.
5. **Admin:** log out and log in as `admin@fariscommerce.com`. The **Admin panel** link appears. Show the Overview statistics. In **Products**, add a new item, edit its price, then delete it. In **Users**, show the roles. Try deleting a category that has products, and a conflict message appears.
6. **External API:** open **Discover** and search "shirt". These are live results from DummyJSON.
7. **Swagger:** open <http://127.0.0.1:8000/docs>. Run `POST /api/auth/login`, copy the token, click **Authorize**, and try `GET /api/users`. Then use the user's token on the same request to show 403.
8. **Logs:** open `backend/logs/info.log` and `error.log` and point at the requests you just made.
9. **Tests:** run `php tests/api_smoke_test.php` (on fresh data) and show `PASSED 96  FAILED 0`.

### Likely questions
- *Where is the password stored?* Only as a bcrypt hash (`password_hash`), and the API never returns it.
- *What's inside the JWT? Can a user change their role in it?* It holds the user id, role and expiry. It's signed with a secret only the server knows, so any change breaks the signature and gives a 401. The server also reloads the user from the database on every request.
- *How is the middleware reusable?* `RoleMiddleware` takes the allowed roles as constructor arguments and is attached to route groups.
- *How do you prevent SQL injection and XSS?* Prepared statements for all values in PHP, and `UI.esc()` for every API value shown in HTML.
- *Where are the secrets?* DB credentials, the JWT secret and API keys are in `config.local.php`, which `.gitignore` keeps out of git. `config.example.php` is the committed template.
- *What's not done?* Public hosting on a domain (a separate course requirement) and real payments (checkout simulates a paid payment).
