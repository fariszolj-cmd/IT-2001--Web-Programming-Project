<?php

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../core/HttpException.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';
require_once __DIR__ . '/../middleware/ErrorHandlerMiddleware.php';
require_once __DIR__ . '/../services/ApiService.php';
require_once __DIR__ . '/../services/AuthService.php';
require_once __DIR__ . '/../services/ShopService.php';
require_once __DIR__ . '/../services/ExternalSearchService.php';

/*
 * Route overview
 *   Public:        POST /api/auth/register, POST /api/auth/login,
 *                  GET  /api/products[/id], GET /api/categories[/id], GET /api/external-search
 *   Logged in:     GET  /api/auth/me, PUT /api/my/password, /api/my/... (own cart, checkout, own orders)
 *   Admin only:    full CRUD on every entity: /api/{entity}[/{id}], GET /api/admin/stats
 *
 * Errors are thrown as exceptions and turned into JSON by ErrorHandlerMiddleware.
 */

function json_body(): array
{
    $raw = Flight::request()->getBody();
    $decoded = json_decode($raw === '' ? '{}' : $raw);
    if (!$decoded instanceof stdClass) {
        throw new InvalidArgumentException('Request body must be a valid JSON object.');
    }
    return (array) $decoded;
}

function record_id(string $id): int
{
    if (!ctype_digit($id) || (int) $id < 1) {
        throw new InvalidArgumentException('Record id must be a positive integer.');
    }
    return (int) $id;
}

function crud(string $entity, string $method, ?int $id = null, array $data = []): void
{
    if (!ApiService::supportsEntity($entity)) {
        throw new HttpException(404, 'Resource not found.');
    }
    $result = (new ApiService(Database::getConnection()))->handle($entity, $method, $id, $data);
    if ($result['status'] === 204) {
        Flight::response()->status(204);
        return;
    }
    Flight::json($result['body'], $result['status']);
}

function shop(): ShopService
{
    return new ShopService(Database::getConnection());
}

function current_user_id(): int
{
    return (int) AuthMiddleware::user()['user_id'];
}

Flight::map('error', [ErrorHandlerMiddleware::class, 'handle']);
Flight::map('notFound', static fn () => ErrorHandlerMiddleware::handle(new HttpException(404, 'Resource not found.')));
Flight::map('methodNotFound', static fn () => ErrorHandlerMiddleware::handle(new HttpException(405, 'Method not allowed for this URL.')));

// ---------- Public ----------
Flight::route('POST /api/auth/register', static function (): void {
    Flight::json((new AuthService(Database::getConnection()))->register(json_body()), 201);
});
/** povez sa kontrolerom */
Flight::route('POST /api/auth/login', static function (): void {
    Flight::json((new AuthService(Database::getConnection()))->login(json_body()));
});

foreach (['products', 'categories'] as $publicEntity) {
    Flight::route('GET /api/' . $publicEntity, static fn () => crud($publicEntity, 'GET'));
    Flight::route('GET /api/' . $publicEntity . '/@id', static fn (string $id) => crud($publicEntity, 'GET', record_id($id)));
}

Flight::route('GET /api/external-search', static function (): void {
    $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
    if ($page === false) {
        throw new InvalidArgumentException('Page must be an integer.');
    }
    $service = new ExternalSearchService(Database::getConfig());
    Flight::json($service->search(
        (string) ($_GET['q'] ?? ''),
        (string) ($_GET['source'] ?? 'dummyjson'),
        isset($_GET['username']) ? (string) $_GET['username'] : null,
        $page
    ));
});

// ---------- Any logged-in user (admin or user) ----------
Flight::group('/api', static function (): void {
    Flight::route('GET /auth/me', static fn () => Flight::json(AuthMiddleware::user()));
    Flight::route('PUT /my/password', static fn () =>
        Flight::json((new AuthService(Database::getConnection()))->changePassword(current_user_id(), json_body())));

    Flight::route('GET /my/cart', static fn () => Flight::json(shop()->getCart(current_user_id())));
    Flight::route('POST /my/cart/items', static fn () => Flight::json(shop()->addToCart(current_user_id(), json_body()), 201));
    Flight::route('PATCH /my/cart/items/@productId', static fn (string $productId) =>
        Flight::json(shop()->setQuantity(current_user_id(), record_id($productId), json_body())));
    Flight::route('DELETE /my/cart/items/@productId', static fn (string $productId) =>
        Flight::json(shop()->removeFromCart(current_user_id(), record_id($productId))));

    Flight::route('POST /my/checkout', static fn () => Flight::json(shop()->checkout(current_user_id()), 201));
    Flight::route('GET /my/orders', static fn () => Flight::json(shop()->myOrders(current_user_id())));
    Flight::route('GET /my/orders/@id', static fn (string $id) => Flight::json(shop()->getOrder(current_user_id(), record_id($id))));
}, [new AuthMiddleware(), new RoleMiddleware('admin', 'user')]);

// ---------- Admin only ----------
Flight::group('/api', static function (): void {
    Flight::route('GET /admin/stats', static fn () => Flight::json(shop()->adminStats()));

    Flight::route('GET /@entity', static fn (string $entity) => crud($entity, 'GET'));
    Flight::route('GET /@entity/@id', static fn (string $entity, string $id) => crud($entity, 'GET', record_id($id)));
    Flight::route('POST /@entity', static fn (string $entity) => crud($entity, 'POST', null, json_body()));
    Flight::route('PUT /@entity/@id', static fn (string $entity, string $id) => crud($entity, 'PUT', record_id($id), json_body()));
    Flight::route('PATCH /@entity/@id', static fn (string $entity, string $id) => crud($entity, 'PATCH', record_id($id), json_body()));
    Flight::route('DELETE /@entity/@id', static fn (string $entity, string $id) => crud($entity, 'DELETE', record_id($id)));
}, [new AuthMiddleware(), new RoleMiddleware('admin')]);
