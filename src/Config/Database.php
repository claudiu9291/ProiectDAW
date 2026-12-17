<?php
declare(strict_types=1);

namespace App\Config;

use App\Core\Env;
use PDO;
use RuntimeException;

/**
 * Conexiune PDO la baza de date relațională.
 *  - MySQL/MariaDB (producție, docker-compose): DB_DSN=mysql:host=...;dbname=...;charset=utf8mb4 (+ parolă obligatorie)
 *  - SQLite (implicit, zero configurare): storage/database.sqlite, creată automat din database/schema.sqlite.sql
 *
 * Toate interogările folosesc prepared statements reale (ATTR_EMULATE_PREPARES = false) => protecție SQL injection.
 */
final class Database
{
    public static function connect(string $rootPath): PDO
    {
        $dsn = Env::get('DB_DSN');
        if ($dsn === null) {
            $storage = Env::get('STORAGE_PATH', $rootPath . '/storage');
            $dsn = 'sqlite:' . $storage . '/database.sqlite';
        }
        return self::fromDsn($dsn, Env::get('DB_USER'), Env::get('DB_PASS'), $rootPath . '/database/schema.sqlite.sql');
    }

    public static function fromDsn(string $dsn, ?string $user = null, ?string $password = null, ?string $sqliteSchema = null): PDO
    {
        $isSqlite = str_starts_with($dsn, 'sqlite:');

        if (!$isSqlite && ($password === null || $password === '')) {
            throw new RuntimeException('SECURITATE: conexiunea la baza de date fără parolă este interzisă (setează DB_PASS).');
        }
        if ($isSqlite && $dsn !== 'sqlite::memory:') {
            $dir = dirname(substr($dsn, strlen('sqlite:')));
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
        }

        $pdo = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);

        if ($isSqlite) {
            $pdo->exec('PRAGMA foreign_keys = ON');
            if ($sqliteSchema !== null) {
                self::migrateSqlite($pdo, $sqliteSchema);
            }
        }
        self::hashDemoPasswords($pdo);

        return $pdo;
    }

    /**
     * Fișierele SQL conțin marcaje ({{HASH_ADMIN}} etc.) în locul parolelor demo; la prima conexiune
     * le înlocuim cu hash-uri bcrypt generate de password_hash (parola în clar nu ajunge în baza de date).
     */
    public static function hashDemoPasswords(PDO $pdo): void
    {
        $demoPasswords = [
            '{{HASH_ADMIN}}' => 'Admin!2026',
            '{{HASH_FARMER}}' => 'Fermier!2026',
            '{{HASH_CLIENT}}' => 'Client!2026',
        ];

        try {
            $rows = $pdo->query("SELECT id, password_hash FROM users WHERE password_hash LIKE '{{HASH%'")->fetchAll();
        } catch (\PDOException) {
            return; // schema nu este încă creată
        }

        $update = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        foreach ($rows as $row) {
            $plain = $demoPasswords[$row['password_hash']] ?? null;
            if ($plain !== null) {
                $update->execute([':hash' => password_hash($plain, PASSWORD_DEFAULT), ':id' => (int) $row['id']]);
            }
        }
    }

    /** Creează schema + datele demo la prima rulare (doar pentru SQLite). */
    public static function migrateSqlite(PDO $pdo, string $schemaFile): void
    {
        $exists = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'users'")->fetchColumn();
        if ($exists !== false) {
            return;
        }
        if (!is_file($schemaFile)) {
            throw new RuntimeException('Fișierul de schemă lipsește: ' . $schemaFile);
        }
        $pdo->exec((string) file_get_contents($schemaFile));
    }

    public static function driver(PDO $pdo): string
    {
        return (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    }
}
