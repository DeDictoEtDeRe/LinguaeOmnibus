<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

use PDO;
use PDOException;

final class GermanNounRepository
{
    public function __construct(private PDO $connection)
    {
        $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->connection->exec('PRAGMA foreign_keys = ON');
    }

    public static function connect(): self
    {
        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            throw new DataStoreUnavailable('The PDO SQLite driver is not enabled.');
        }

        $path = EnglishVerbRepository::databasePath();
        if (!is_file($path)) {
            throw new DataStoreUnavailable('The morphology database is not initialized. Run backend/bin/migrate.php.');
        }

        try {
            return new self(new PDO('sqlite:' . $path));
        } catch (PDOException $exception) {
            throw new DataStoreUnavailable('The morphology database could not be opened.', 0, $exception);
        }
    }

    /**
     * Look up a German noun by lemma (case-insensitive via COLLATE NOCASE).
     *
     * @return array{lemma: string, gender: string, pluralEnding: string, umlaut: bool, source: array<string, mixed>}|null
     */
    public function findByLemma(string $lemma): ?array
    {
        $sql = <<<'SQL'
            SELECT
                lexeme.lemma,
                lexeme.gender,
                lexeme.plural_ending,
                lexeme.umlaut,
                source.title          AS source_title,
                source.source_url,
                source.license_id,
                source.license_url,
                source.attribution_text
            FROM german_noun_lexemes AS lexeme
            LEFT JOIN dataset_sources AS source ON source.id = lexeme.source_id
            WHERE lexeme.lemma = :lemma
            LIMIT 1
            SQL;

        try {
            $statement = $this->connection->prepare($sql);
            $statement->execute(['lemma' => $lemma]);
            $row = $statement->fetch();
        } catch (PDOException $exception) {
            throw new DataStoreUnavailable('The German noun database query failed.', 0, $exception);
        }

        if ($row === false || $row['lemma'] === null) {
            return null;
        }

        return [
            'lemma' => $row['lemma'],
            'gender' => $row['gender'],
            'pluralEnding' => $row['plural_ending'],
            'umlaut' => (bool) $row['umlaut'],
            'source' => [
                'title' => $row['source_title'],
                'url' => $row['source_url'],
                'license' => $row['license_id'],
                'licenseUrl' => $row['license_url'],
                'attribution' => $row['attribution_text'],
            ],
        ];
    }
}
