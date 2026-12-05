<?php

namespace Tests\Portfolio;

use PDO;
use RuntimeException;

final class DatabaseTarget
{
    private const DATABASE = 'crs_portfolio_suite';

    private const ROLE = 'crs_portfolio_suite';

    private const PORT = 55440;

    private static bool $configured = false;

    // Deliberately different from the seeded walkthrough cluster.
    public static function configure(): void
    {
        if (getenv('CRS_PORTFOLIO_ENABLE_TESTS') !== '1' || getenv('CRS_PORTFOLIO_ENABLE_RUNTIME') !== '1') {
            throw new RuntimeException('Portfolio suite is locked pending separate test database approval.');
        }

        $base = self::base();
        foreach (['data', 'socket'] as $directory) {
            $path = $base.'/'.$directory;
            if (realpath($path) !== $path || (fileperms($path) & 0077) !== 0) {
                throw new RuntimeException('Portfolio suite requires private, non-symlinked PostgreSQL directories.');
            }
        }

        $root = dirname(__DIR__, 2);
        $cache = $root.'/bootstrap/cache/config.php';
        if (file_exists($cache) || is_link($cache)) {
            throw new RuntimeException('Portfolio suite refuses cached Laravel configuration.');
        }

        $settings = [
            'APP_ENV' => 'testing',
            'APP_CONFIG_CACHE' => $cache,
            'DB_CONNECTION' => 'pgsql',
            'DB_URL' => '',
            'DB_HOST' => $base.'/socket',
            'DB_PORT' => (string) self::PORT,
            'DB_DATABASE' => self::DATABASE,
            'DB_USERNAME' => self::ROLE,
            'DB_PASSWORD' => '',
            'CACHE_STORE' => 'array',
            'SESSION_DRIVER' => 'array',
            'QUEUE_CONNECTION' => 'sync',
            'MAIL_MAILER' => 'array',
            'BCRYPT_ROUNDS' => '4',
        ];

        // libpq distinguishes an unset service from a service named "".
        foreach (['PGSERVICE', 'PGSERVICEFILE', 'PGOPTIONS', 'PGPASSFILE'] as $key) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
        }

        // Laravel and PHPUnit can read from different environment sources.
        foreach ($settings as $key => $value) {
            putenv($key.'='.$value);
            $_ENV[$key] = $_SERVER[$key] = $value;
        }

        self::verify(new PDO(
            sprintf('pgsql:host=%s;port=%d;dbname=%s', $settings['DB_HOST'], self::PORT, self::DATABASE),
            self::ROLE,
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
        ));
        self::$configured = true;
    }

    public static function assertConfigured(): void
    {
        if (! self::$configured) {
            throw new RuntimeException('Use the dedicated phpunit.portfolio.xml configuration.');
        }
    }

    public static function verifyConfiguration(string $default, array $pgsql): void
    {
        if ($default !== 'pgsql' || ($pgsql['driver'] ?? null) !== 'pgsql' || ! empty($pgsql['url'])
            || ($pgsql['host'] ?? null) !== self::base().'/socket' || (string) ($pgsql['port'] ?? '') !== (string) self::PORT
            || ($pgsql['database'] ?? null) !== self::DATABASE || ($pgsql['username'] ?? null) !== self::ROLE) {
            throw new RuntimeException('Portfolio suite refused unexpected Laravel database settings.');
        }
    }

    public static function verify(PDO $connection): void
    {
        $actual = $connection->query(<<<'SQL'
            SELECT current_database() AS db, current_user AS username,
                   current_setting('port') AS port,
                   current_setting('data_directory') AS directory,
                   current_setting('unix_socket_directories') AS socket
            FROM pg_roles WHERE rolname = current_user
              AND inet_server_addr() IS NULL AND current_setting('listen_addresses') = ''
              AND NOT rolsuper AND NOT rolcreatedb AND NOT rolcreaterole AND NOT rolreplication
            SQL)->fetch(PDO::FETCH_ASSOC);

        if ($actual !== [
            'db' => self::DATABASE,
            'username' => self::ROLE,
            'port' => (string) self::PORT,
            'directory' => self::base().'/data',
            'socket' => self::base().'/socket',
        ]) {
            throw new RuntimeException('Portfolio suite refused an unexpected PostgreSQL target.');
        }
    }

    private static function base(): string
    {
        $home = getenv('HOME');
        if ($home === false || ! preg_match('#^/[A-Za-z0-9/_ .-]+$#D', $home)) {
            throw new RuntimeException('Portfolio suite requires a valid local HOME path.');
        }

        return $home.'/.local/state/crs-portfolio-suite-pg';
    }
}
