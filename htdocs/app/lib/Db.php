<?php
/**
 * Tiny PDO wrapper. MySQL/MariaDB in production (InfinityFree), SQLite for local previews
 * and the CI smoke test. Table names are written as {name} and get the configured prefix.
 */
defined('YD') || exit;

final class Db
{
    public static array $cfg = [];
    private static ?PDO $pdo = null;
    private static ?string $lastError = null;

    public static function driver(): string
    {
        return (self::$cfg['driver'] ?? 'mysql') === 'sqlite' ? 'sqlite' : 'mysql';
    }

    /**
     * What the connection still lacks: MySQL needs a host, a database name and a password;
     * SQLite only needs its PHP extension. Empty when everything is set.
     */
    public static function missing(): array
    {
        if (self::driver() === 'sqlite') {
            return extension_loaded('pdo_sqlite') ? [] : ['pdo_sqlite'];
        }
        $missing = [];
        foreach (['host' => 'host', 'name' => 'database name', 'pass' => 'password'] as $key => $label) {
            if (trim((string) (self::$cfg[$key] ?? '')) === '') {
                $missing[] = $label;
            }
        }
        return $missing;
    }

    public static function configured(): bool
    {
        return self::missing() === [];
    }

    public static function lastError(): ?string
    {
        return self::$lastError;
    }

    /** Try to connect without throwing. Never tries while settings are missing. */
    public static function available(): bool
    {
        if (!self::configured()) {
            self::$lastError = 'Database settings missing: ' . implode(', ', self::missing()) . ' (app/config.local.php).';
            return false;
        }
        try {
            self::pdo();
            return true;
        } catch (Throwable $e) {
            self::$lastError = $e->getMessage();
            return false;
        }
    }

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }
        if (!self::configured()) {
            throw new RuntimeException('Database is not configured.');
        }
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 8,
        ];
        if (self::driver() === 'sqlite') {
            $path = (string) (self::$cfg['path'] ?? '');
            if ($path === '') {
                $path = YD_STORAGE . '/data/site.sqlite';
            }
            ensure_dir(dirname($path));
            $pdo = new PDO('sqlite:' . $path, null, null, $options);
            $pdo->exec('PRAGMA journal_mode = WAL');
            $pdo->exec('PRAGMA busy_timeout = 5000');
        } else {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                self::$cfg['host'] ?? 'localhost',
                (int) (self::$cfg['port'] ?? 3306),
                self::$cfg['name'] ?? ''
            );
            $pdo = new PDO($dsn, (string) (self::$cfg['user'] ?? ''), (string) (self::$cfg['pass'] ?? ''), $options);
        }
        return self::$pdo = $pdo;
    }

    public static function table(string $name): string
    {
        return preg_replace('/[^a-z0-9_]/i', '', (string) (self::$cfg['prefix'] ?? 'yd_')) . $name;
    }

    /** Replace {name} with the prefixed table name. */
    public static function sql(string $sql): string
    {
        return (string) preg_replace_callback('/\{([a-z_]+)\}/', static fn ($m) => self::table($m[1]), $sql);
    }

    public static function query(string $sql, array $params = []): PDOStatement
    {
        $statement = self::pdo()->prepare(self::sql($sql));
        $statement->execute($params);
        return $statement;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function value(string $sql, array $params = [])
    {
        $value = self::query($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    public static function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        $sql = sprintf(
            'INSERT INTO {%s} (%s) VALUES (%s)',
            $table,
            implode(', ', $columns),
            implode(', ', array_map(static fn ($c) => ':' . $c, $columns))
        );
        self::query($sql, $data);
        return (int) self::pdo()->lastInsertId();
    }

    public static function update(string $table, array $data, string $where, array $params = []): int
    {
        $sets = implode(', ', array_map(static fn ($c) => $c . ' = :' . $c, array_keys($data)));
        return self::query(sprintf('UPDATE {%s} SET %s WHERE %s', $table, $sets, $where), $data + $params)->rowCount();
    }

    /** Insert or replace by primary key — portable between MySQL and SQLite. */
    public static function upsert(string $table, string $key, array $data): void
    {
        $columns = array_keys($data);
        $placeholders = implode(', ', array_map(static fn ($c) => ':' . $c, $columns));
        $updates = array_values(array_filter($columns, static fn ($c) => $c !== $key));
        if (self::driver() === 'sqlite') {
            $set = implode(', ', array_map(static fn ($c) => $c . ' = excluded.' . $c, $updates));
            $sql = sprintf('INSERT INTO {%s} (%s) VALUES (%s) ON CONFLICT(%s) DO UPDATE SET %s', $table, implode(', ', $columns), $placeholders, $key, $set);
        } else {
            $set = implode(', ', array_map(static fn ($c) => $c . ' = VALUES(' . $c . ')', $updates));
            $sql = sprintf('INSERT INTO {%s} (%s) VALUES (%s) ON DUPLICATE KEY UPDATE %s', $table, implode(', ', $columns), $placeholders, $set);
        }
        self::query($sql, $data);
    }

    public static function transaction(callable $callback)
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $result = $callback();
            $pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
