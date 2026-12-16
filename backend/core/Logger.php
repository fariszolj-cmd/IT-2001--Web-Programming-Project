<?php

require_once __DIR__ . '/../config/Database.php';

/**
 * Writes one line per event to two files in the configured log folder:
 *   info.log  - every request (method, path, status, time, user) and auth events
 *   error.log - every failed request (4xx as WARNING, 5xx as ERROR with exception details)
 */
class Logger
{
    public static function info(string $message, array $context = []): void
    {
        self::write('info.log', 'INFO', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::write('error.log', 'WARNING', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::write('error.log', 'ERROR', $message, $context);
    }

    private static function write(string $file, string $level, string $message, array $context): void
    {
        try {
            $dir = Database::getConfig()['log_dir'] ?? (__DIR__ . '/../logs');
        } catch (Throwable $e) {
            $dir = __DIR__ . '/../logs';
        }
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $line = sprintf('[%s] %s %s', date('Y-m-d H:i:s'), $level, $message);
        if ($context !== []) {
            $line .= ' ' . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        if (@file_put_contents($dir . '/' . $file, $line . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
            error_log('FarisCommerce: cannot write ' . $file . ': ' . $line);
        }
    }
}
