<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

use PDO;
use PDOException;

final class EnglishVerbRepository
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

        $path = self::databasePath();
        if (!is_file($path)) {
            throw new DataStoreUnavailable('The English verb database is not initialized. Run backend/bin/migrate.php.');
        }

        try {
            return new self(new PDO('sqlite:' . $path));
        } catch (PDOException $exception) {
            throw new DataStoreUnavailable('The English verb database could not be opened.', 0, $exception);
        }
    }

    public static function databasePath(): string
    {
        $configuredPath = getenv('LINGUAEOMNIBUS_DB_PATH');
        if (is_string($configuredPath) && trim($configuredPath) !== '') {
            return $configuredPath;
        }

        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'var'
            . DIRECTORY_SEPARATOR . 'linguaeomnibus.sqlite';
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByLemma(string $lemma): ?array
    {
        $sql = <<<'SQL'
            SELECT
                lexeme.lemma,
                lexeme.paradigm_class,
                lexeme.transitivity,
                form.form_type,
                form.surface,
                form.status,
                source.title AS source_title,
                source.source_url,
                source.license_id,
                source.license_url,
                source.attribution_text
            FROM english_verb_lexemes AS lexeme
            LEFT JOIN english_verb_forms AS form ON form.lemma = lexeme.lemma
            LEFT JOIN dataset_sources AS source ON source.id = form.source_id
            WHERE lexeme.lemma = :lemma
            ORDER BY form.form_type
            SQL;

        try {
            $statement = $this->connection->prepare($sql);
            $statement->execute(['lemma' => $lemma]);
            $rows = $statement->fetchAll();
        } catch (PDOException $exception) {
            throw new DataStoreUnavailable('The English verb database query failed.', 0, $exception);
        }

        if ($rows === []) {
            return null;
        }

        $record = [
            'lemma' => $rows[0]['lemma'],
            'paradigmClass' => $rows[0]['paradigm_class'],
            'transitivity' => $rows[0]['transitivity'],
            'forms' => [],
        ];

        foreach ($rows as $row) {
            if ($row['form_type'] === null) {
                continue;
            }
            $record['forms'][$row['form_type']] = [
                'surface' => $row['surface'],
                'status' => $row['status'],
                'source' => [
                    'title' => $row['source_title'],
                    'url' => $row['source_url'],
                    'license' => $row['license_id'],
                    'licenseUrl' => $row['license_url'],
                    'attribution' => $row['attribution_text'],
                ],
            ];
        }

        foreach (['base', 'third_person_singular', 'past_simple', 'past_participle', 'present_participle'] as $requiredForm) {
            if (!isset($record['forms'][$requiredForm])) {
                throw new DataStoreUnavailable('The English verb database contains an incomplete principal-parts record.');
            }
        }

        return $record;
    }
}
