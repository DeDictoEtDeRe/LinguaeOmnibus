<?php
declare(strict_types=1);

namespace LinguaeOmnibus\Language;

use PDO;
use PDOException;

final class LexemeMeaningRepository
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
            throw new DataStoreUnavailable('The lexical database is not initialized. Run backend/bin/migrate.php.');
        }

        try {
            return new self(new PDO('sqlite:' . $path));
        } catch (PDOException $exception) {
            throw new DataStoreUnavailable('The lexical database could not be opened.', 0, $exception);
        }
    }

    /**
     * @return list<array<string, string>>
     */
    public function findByLemma(string $language, string $lemma, string $partOfSpeech): array
    {
        $lemmaKey = self::normalizeLemma($language, $lemma);
        $sql = <<<'SQL'
            SELECT
                sense.gloss,
                sense.gloss_language,
                source.title AS source_title,
                source.source_url,
                source.license_id,
                source.license_url,
                source.attribution_text
            FROM lexeme_senses AS sense
            JOIN dataset_sources AS source ON source.id = sense.source_id
            WHERE sense.language_code = :language
                AND sense.lemma_key = :lemma_key
                AND sense.part_of_speech = :part_of_speech
            ORDER BY sense.sense_number
            SQL;

        try {
            $statement = $this->connection->prepare($sql);
            $statement->execute([
                'language' => $language,
                'lemma_key' => $lemmaKey,
                'part_of_speech' => $partOfSpeech,
            ]);
            $rows = $statement->fetchAll();
        } catch (PDOException $exception) {
            throw new DataStoreUnavailable('The English meaning lookup failed.', 0, $exception);
        }

        return array_map(
            static fn (array $row): array => [
                'gloss' => $row['gloss'],
                'glossLanguage' => $row['gloss_language'],
                'sourceTitle' => $row['source_title'],
                'sourceUrl' => $row['source_url'],
                'license' => $row['license_id'],
                'licenseUrl' => $row['license_url'],
                'attribution' => $row['attribution_text'],
            ],
            $rows
        );
    }

    private static function normalizeLemma(string $language, string $lemma): string
    {
        $normalized = strtolower(trim($lemma));
        if ($language === 'la') {
            return strtr($normalized, ['ā' => 'a', 'ē' => 'e', 'ī' => 'i', 'ō' => 'o', 'ū' => 'u', 'ȳ' => 'y']);
        }

        return $normalized;
    }
}
