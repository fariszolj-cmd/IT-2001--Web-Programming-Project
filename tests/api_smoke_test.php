<?php
/**
 * End-to-end test for the FarisCommerce API (Milestone 4: JWT, roles, shop flow, CRUD).
 *
 * Start the API first (php -S 127.0.0.1:8000 -t backend backend/index.php), then run:
 *   php tests/api_smoke_test.php                  (uses http://127.0.0.1:8000)
 *   php tests/api_smoke_test.php http://host:port
 *
 * Uses the sample accounts from backend/database.sql. It creates its own records and
 * deletes them again. Works on Windows, macOS and Linux (needs PHP with curl).
 */

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8000', '/');
$pass = 0;
$fail = 0;

function req(string $method, string $path, int $expected, ?string $token = null, $body = null): ?array
{
    global $base, $pass, $fail;
    $ch = curl_init($base . $path);
    $headers = [];
    if ($token !== null) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, is_string($body) ? $body : json_encode($body));
    }
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 15,
    ]);
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($raw === false) {
        fwrite(STDERR, "Cannot reach $base - is the API server running?\n");
        exit(2);
    }
    $ok = $code === $expected;
    $ok ? $pass++ : $fail++;
    printf("%s %-7s %-48s %d%s\n", $ok ? 'PASS' : 'FAIL', $method, $path, $code,
        $ok ? '' : " (expected $expected) " . substr((string) $raw, 0, 160));
    $decoded = json_decode((string) $raw, true);
    return is_array($decoded) ? $decoded : null;
}

function check(bool $condition, string $label): void
{
    global $pass, $fail;
    $condition ? $pass++ : $fail++;
    printf("%s %s\n", $condition ? 'PASS' : 'FAIL', $label);
}

function section(string $title): void
{
    echo "\n== $title\n";
}

section('Documentation');
req('GET', '/docs', 200);
req('GET', '/openapi.json', 200);

section('Authentication (JWT)');
$admin = req('POST', '/api/auth/login', 200, null, ['email' => 'admin@fariscommerce.com', 'password' => 'Admin123!']);
$ADMIN = $admin['token'] ?? '';
check(($admin['user']['role'] ?? '') === 'admin' && substr_count($ADMIN, '.') === 2, 'admin login returns a JWT and role admin');
$user = req('POST', '/api/auth/login', 200, null, ['email' => 'user@fariscommerce.com', 'password' => 'User123!']);
$USER = $user['token'] ?? '';
check(!isset($user['user']['password_hash']), 'login response never contains the password hash');
req('POST', '/api/auth/login', 401, null, ['email' => 'admin@fariscommerce.com', 'password' => 'wrong-password']);
req('POST', '/api/auth/login', 400, null, ['email' => '']);

$t = time();
$newEmail = "student$t@example.com";
$reg = req('POST', '/api/auth/register', 201, null, ['name' => 'New Student', 'email' => $newEmail, 'password' => 'Secret123', 'role' => 'admin']);
$NEW = $reg['token'] ?? '';
$newId = $reg['user']['user_id'] ?? 0;
check(($reg['user']['role'] ?? '') === 'user', 'self-registration cannot make itself admin');
req('POST', '/api/auth/register', 409, null, ['name' => 'Again', 'email' => $newEmail, 'password' => 'Secret123']);
req('POST', '/api/auth/register', 400, null, ['name' => 'Short', 'email' => "x$t@example.com", 'password' => '123']);
req('GET', '/api/auth/me', 200, $NEW);
req('GET', '/api/auth/me', 401);
req('GET', '/api/auth/me', 401, 'not.a.valid-token');
req('GET', '/api/auth/me', 401, substr($ADMIN, 0, -3) . 'abc'); // tampered signature

section('Change own password');
req('PUT', '/api/my/password', 401, null, ['current_password' => 'Secret123', 'new_password' => 'Changed123']);
req('PUT', '/api/my/password', 400, $NEW, ['current_password' => 'wrong-password', 'new_password' => 'Changed123']);
req('PUT', '/api/my/password', 400, $NEW, ['current_password' => 'Secret123', 'new_password' => 'short']);
req('PUT', '/api/my/password', 400, $NEW, []);
req('PUT', '/api/my/password', 200, $NEW, ['current_password' => 'Secret123', 'new_password' => 'Changed123']);
req('POST', '/api/auth/login', 401, null, ['email' => $newEmail, 'password' => 'Secret123']); // old password no longer works
req('POST', '/api/auth/login', 200, null, ['email' => $newEmail, 'password' => 'Changed123']);

section('Public catalog (no login needed)');
$products = req('GET', '/api/products', 200);
check(count($products ?? []) >= 10, 'at least 10 products are available');
req('GET', '/api/categories', 200);
req('GET', '/api/products/1', 200);
req('GET', '/api/products/999999', 404);
req('GET', '/api/products/abc', 400);

section('Authorization (roles)');
req('GET', '/api/users', 401);
req('GET', '/api/users', 403, $USER);
req('POST', '/api/products', 403, $USER, ['name' => 'Hack', 'category_id' => 1, 'price' => 1]);
req('DELETE', '/api/products/1', 403, $USER);
req('GET', '/api/admin/stats', 403, $USER);
$users = req('GET', '/api/users', 200, $ADMIN);
check(!isset($users[0]['password_hash']), 'user list never contains password hashes');
req('GET', '/api/admin/stats', 200, $ADMIN);

section('Shopping as a regular user');
req('POST', '/api/my/cart/items', 401, null, ['product_id' => 1]);
$cart = req('POST', '/api/my/cart/items', 201, $NEW, ['product_id' => 1, 'quantity' => 2]);
req('POST', '/api/my/cart/items', 201, $NEW, ['product_id' => 3]);
$cart = req('PATCH', '/api/my/cart/items/1', 200, $NEW, ['quantity' => 3]);
check(($cart['item_count'] ?? 0) === 4, 'cart counts 3 + 1 items');
req('PATCH', '/api/my/cart/items/1', 400, $NEW, ['quantity' => 0]);
req('POST', '/api/my/cart/items', 404, $NEW, ['product_id' => 999999]);
req('DELETE', '/api/my/cart/items/3', 200, $NEW);
req('DELETE', '/api/my/cart/items/3', 404, $NEW);
$order = req('POST', '/api/my/checkout', 201, $NEW);
$orderId = $order['order_id'] ?? 0;
check(($order['payment_status'] ?? '') === 'paid' && ($order['total'] ?? '') === '89.97', 'checkout creates a paid order with the right total');
$emptyCart = req('GET', '/api/my/cart', 200, $NEW);
check(($emptyCart['items'] ?? null) === [], 'cart is empty after checkout');
req('POST', '/api/my/checkout', 400, $NEW);
$mine = req('GET', '/api/my/orders', 200, $NEW);
check(count($mine ?? []) === 1, 'user sees only their own order');
req('GET', "/api/my/orders/$orderId", 200, $NEW);
req('GET', "/api/my/orders/$orderId", 404, $USER); // another user's order

section('Admin CRUD on every entity');
$c = req('POST', '/api/categories', 201, $ADMIN, ['name' => "Test category $t"])['category_id'] ?? 0;
$p = req('POST', '/api/products', 201, $ADMIN, ['name' => 'Test Scarf', 'category_id' => $c, 'price' => 12.5, 'description' => 'Warm', 'image_url' => 'assets/images/items/1.jpg'])['product_id'] ?? 0;
req('PUT', "/api/products/$p", 200, $ADMIN, ['price' => 15]);
req('POST', '/api/products', 400, $ADMIN, ['name' => 'Negative', 'category_id' => $c, 'price' => -5]);
req('POST', '/api/products', 400, $ADMIN, ['name' => 'Bad image', 'category_id' => $c, 'price' => 5, 'image_url' => 'javascript:alert(1)']);
req('POST', '/api/products', 400, $ADMIN, ['name' => 'x', 'category_id' => $c, 'price' => 1, 'unknown_field' => 1]);
req('POST', '/api/products', 400, $ADMIN, '{bad json');
req('POST', '/api/products', 409, $ADMIN, ['name' => 'x', 'category_id' => 999999, 'price' => 1]);
$u = req('POST', '/api/users', 201, $ADMIN, ['name' => 'Second Admin', 'email' => "admin$t@example.com", 'password' => 'Admin12345', 'role' => 'admin']);
$uId = $u['user_id'] ?? 0;
check(($u['role'] ?? '') === 'admin' && !isset($u['password_hash']), 'admin can create another admin');
req('POST', '/api/auth/login', 200, null, ['email' => "admin$t@example.com", 'password' => 'Admin12345']);
req('PATCH', "/api/users/$uId", 200, $ADMIN, ['role' => 'user']);
req('PATCH', "/api/users/$uId", 400, $ADMIN, ['role' => 'superuser']);
req('POST', '/api/users', 409, $ADMIN, ['name' => 'Dup', 'email' => $newEmail, 'password' => 'Secret123']);
$cart = req('POST', '/api/carts', 201, $ADMIN, ['user_id' => $uId])['cart_id'] ?? 0;
$ci = req('POST', '/api/cart_items', 201, $ADMIN, ['cart_id' => $cart, 'product_id' => $p, 'quantity' => 1])['cart_item_id'] ?? 0;
req('PATCH', "/api/cart_items/$ci", 200, $ADMIN, ['quantity' => 2]);
$o = req('POST', '/api/orders', 201, $ADMIN, ['user_id' => $uId, 'order_date' => date('Y-m-d')])['order_id'] ?? 0;
req('POST', '/api/orders', 400, $ADMIN, ['user_id' => $uId, 'order_date' => '16-12-2026']);
$pay = req('POST', '/api/payments', 201, $ADMIN, ['order_id' => $o, 'status' => 'pending'])['payment_id'] ?? 0;
req('PATCH', "/api/payments/$pay", 200, $ADMIN, ['status' => 'paid']);
req('PATCH', "/api/payments/$pay", 400, $ADMIN, ['status' => 'stolen']);
$oi = req('POST', '/api/order_items', 201, $ADMIN, ['order_id' => $o, 'product_id' => $p, 'quantity' => 2])['item_id'] ?? 0;
req('PATCH', "/api/order_items/$oi", 200, $ADMIN, ['quantity' => 3]);
foreach (['users', 'categories', 'products', 'carts', 'cart_items', 'orders', 'payments', 'order_items'] as $entity) {
    req('GET', "/api/$entity", 200, $ADMIN);
}
req('GET', '/api/widgets', 404, $ADMIN);
req('PATCH', '/api/products', 405, $ADMIN);

section('Cleanup (children before parents)');
req('DELETE', "/api/categories/$c", 409, $ADMIN); // still has a product
req('DELETE', "/api/order_items/$oi", 204, $ADMIN);
req('DELETE', "/api/payments/$pay", 204, $ADMIN);
req('DELETE', "/api/orders/$o", 204, $ADMIN);
req('DELETE', "/api/orders/$orderId", 204, $ADMIN);
req('DELETE', "/api/cart_items/$ci", 204, $ADMIN);
req('DELETE', "/api/carts/$cart", 204, $ADMIN);
req('DELETE', "/api/products/$p", 204, $ADMIN);
req('DELETE', "/api/categories/$c", 204, $ADMIN);
req('DELETE', "/api/users/$uId", 204, $ADMIN);
req('DELETE', "/api/users/$newId", 204, $ADMIN);
req('GET', '/api/auth/me', 401, $NEW); // deleted user's token no longer works

section('External search (needs internet)');
$r = req('GET', '/api/external-search?q=shirt', 200);
if (is_array($r)) {
    printf("     %s returned %d results, first: %s\n", $r['source'] ?? '?', $r['total'] ?? 0, $r['items'][0]['title'] ?? '-');
}
req('GET', '/api/external-search?q=', 400);

echo "\nPASSED $pass  FAILED $fail\n";
exit($fail === 0 ? 0 : 1);
