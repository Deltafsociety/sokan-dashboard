<?php
declare(strict_types=1);

/**
 * SQLite connection + auto-migration.
 *
 * The database file lives in data/ which sits OUTSIDE the public web root, so
 * it can never be downloaded even if a host misconfigures the rewrite rules.
 * The schema is applied on first connection; every statement is idempotent
 * (CREATE ... IF NOT EXISTS) so this is safe and cheap to run repeatedly.
 */

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dataDir = dirname(__DIR__) . '/data';
    if (!is_dir($dataDir)) {
        @mkdir($dataDir, 0775, true);
    }

    $dbPath = $dataDir . '/app.sqlite';
    $fresh  = !file_exists($dbPath);

    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    // Enforce foreign keys and use WAL for better concurrent read/write, which
    // matters once several members hit the dashboard at once.
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA journal_mode = WAL');

    migrate($pdo);

    return $pdo;
}

function migrate(PDO $pdo): void
{
    $schema = file_get_contents(__DIR__ . '/schema.sql');
    if ($schema === false) {
        throw new RuntimeException('Unable to read schema.sql');
    }
    $pdo->exec($schema);
}
