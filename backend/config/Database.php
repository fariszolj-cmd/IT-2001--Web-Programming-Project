<?php

class Database
{
    private static ?array $config = null;
    private static ?PDO $connection = null;

    public static function getConfig(): array
    {
        if (self::$config !== null) {
            return self::$config;
        }

        $configPath = __DIR__ . '/config.local.php';
        $config = [];
        if (is_file($configPath)) {
            $loaded = require $configPath;
            if (!is_array($loaded)) {
                throw new RuntimeException('The local configuration must return an array.');
            }
            $config = $loaded;
        }

        $env = static fn (array $names): ?string => array_reduce(
            $names,
            static fn (?string $found, string $name) => $found ?? (getenv($name) !== false ? getenv($name) : null),
            null
        );

        $config['host'] = $env(['DB_HOST', 'MYSQLHOST']) ?? ($config['host'] ?? '127.0.0.1');
        $config['port'] = (int) ($env(['DB_PORT', 'MYSQLPORT']) ?? ($config['port'] ?? 3306));
        $config['database'] = $env(['DB_NAME', 'MYSQLDATABASE']) ?? ($config['database'] ?? '');
        $config['username'] = $env(['DB_USER', 'MYSQLUSER']) ?? ($config['username'] ?? '');
        $config['password'] = $env(['DB_PASSWORD', 'MYSQLPASSWORD']) ?? ($config['password'] ?? '');
        $config['charset'] = $env(['DB_CHARSET']) ?? ($config['charset'] ?? 'utf8mb4');
        $config['ssl_ca'] = $env(['DB_SSL_CA']) ?? ($config['ssl_ca'] ?? '');
        $config['jwt_secret'] = $env(['JWT_SECRET']) ?? ($config['jwt_secret'] ?? '');
        $config['jwt_ttl_seconds'] = (int) ($env(['JWT_TTL_SECONDS']) ?? ($config['jwt_ttl_seconds'] ?? 86400));
        $config['timezone'] = $env(['APP_TIMEZONE']) ?? ($config['timezone'] ?? 'Europe/Sarajevo');
        $config['log_dir'] = $env(['LOG_DIR']) ?? ($config['log_dir'] ?? __DIR__ . '/../logs');

        // Public defaults, so the external API also works without config.local.php (hosted deployment).
        $config['external_api'] = array_merge([
            'timeout_seconds' => 5,
            'dummyjson_base_url' => 'https://dummyjson.com',
            'olx_base_url' => 'https://api.olx.ba',
            'olx_api_token' => '',
        ], $config['external_api'] ?? []);

        $cors = $env(['CORS_ALLOWED_ORIGINS']);
        if ($cors !== null) {
            $config['cors_allowed_origins'] = array_values(array_filter(array_map('trim', explode(',', $cors))));
        } elseif (!isset($config['cors_allowed_origins'])) {
            $config['cors_allowed_origins'] = [];
        }

        if (!is_file($configPath) && $env(['DB_HOST', 'MYSQLHOST']) === null) {
            throw new RuntimeException(
                'Missing backend/config/config.local.php. Copy config.example.php and set local credentials, or provide DB_* environment variables.'
            );
        }
        if ($config['jwt_secret'] === '') {
            throw new RuntimeException('A JWT_SECRET or jwt_secret configuration value is required.');
        }

        return self::$config = $config;
    }

    /** One shared PDO connection per request. */
    public static function getConnection(): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        $config = self::getConfig();
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            (int) ($config['port'] ?? 3306),
            $config['database'],
            $config['charset'] ?? 'utf8mb4'
        );
/**konekcija sa bazom */
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        // Hosted databases often require TLS: DB_SSL_CA is the path to the provider's CA certificate.
        if ($config['ssl_ca'] !== '') {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $config['ssl_ca'];
        }

        return self::$connection = new PDO($dsn, $config['username'], $config['password'], $options);
    }
}
