<?php
declare(strict_types=1);

use LinguaeOmnibus\Language\EnglishVerbRepository;

require dirname(__DIR__) . '/src/bootstrap.php';

if (!in_array('sqlite', \PDO::getAvailableDrivers(), true)) {
    fwrite(STDERR, "PDO SQLite is required to run migrations.\n");
    exit(1);
}

$databasePath = EnglishVerbRepository::databasePath();
$databaseDirectory = dirname($databasePath);
if (!is_dir($databaseDirectory) && !mkdir($databaseDirectory, 0700, true) && !is_dir($databaseDirectory)) {
    throw new RuntimeException('Could not create the SQLite database directory.');
}

try {
    $connection = new \PDO('sqlite:' . $databasePath);
    $connection->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
    $connection->exec('PRAGMA foreign_keys = ON');
    $connection->exec(
        'CREATE TABLE IF NOT EXISTS schema_migrations (version TEXT PRIMARY KEY, applied_at TEXT NOT NULL)'
    );
} catch (\PDOException $exception) {
    throw new RuntimeException('Could not initialize the SQLite migration database.', 0, $exception);
}

$migrationFiles = glob(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'migrations' . DIRECTORY_SEPARATOR . '*.sql');
if ($migrationFiles === false) {
    throw new RuntimeException('Could not list database migration files.');
}
sort($migrationFiles, SORT_STRING);

foreach ($migrationFiles as $migrationFile) {
    $version = basename($migrationFile, '.sql');
    $check = $connection->prepare('SELECT 1 FROM schema_migrations WHERE version = :version');
    $check->execute(['version' => $version]);
    if ($check->fetchColumn() !== false) {
        continue;
    }

    $sql = file_get_contents($migrationFile);
    if ($sql === false) {
        throw new RuntimeException('Could not read migration ' . $version . '.');
    }

    $connection->beginTransaction();
    try {
        $connection->exec($sql);
        $insert = $connection->prepare(
            'INSERT INTO schema_migrations (version, applied_at) VALUES (:version, :applied_at)'
        );
        $insert->execute([
            'version' => $version,
            'applied_at' => gmdate('c'),
        ]);
        $connection->commit();
    } catch (\Throwable $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $exception;
    }

    fwrite(STDOUT, 'Applied ' . $version . PHP_EOL);
}
