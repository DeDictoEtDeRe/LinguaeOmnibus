<?php
declare(strict_types=1);

use LinguaeOmnibus\Language\EnglishVerbRepository;

require dirname(__DIR__) . '/src/bootstrap.php';

if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    fwrite(STDERR, "PDO SQLite is required to inspect the database.\n");
    exit(1);
}

$arguments = array_slice($argv, 1);
$jsonOutput = in_array('--json', $arguments, true);
$arguments = array_values(array_filter($arguments, static fn (string $argument): bool => $argument !== '--json'));

if ($arguments === []) {
    $arguments = ['help'];
}

$databasePath = EnglishVerbRepository::databasePath();
if (!is_file($databasePath)) {
    fwrite(STDERR, "Database does not exist: {$databasePath}\n");
    fwrite(STDERR, "Run the migration first: php backend/bin/migrate.php\n");
    exit(1);
}

try {
    $connection = new PDO('sqlite:' . $databasePath);
    $connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $connection->exec('PRAGMA query_only = ON');
} catch (PDOException $exception) {
    fwrite(STDERR, "Could not open database: {$exception->getMessage()}\n");
    exit(1);
}

$command = strtolower($arguments[0]);
$query = $arguments[1] ?? '';

$write = static function (array $payload, bool $jsonOutput): void {
    if ($jsonOutput) {
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL;
        return;
    }

    if (isset($payload['error'])) {
        fwrite(STDERR, $payload['error'] . PHP_EOL);
        return;
    }

    if (isset($payload['database'])) {
        echo 'Database: ' . $payload['database'] . PHP_EOL;
        return;
    }

    if (isset($payload['tables'])) {
        foreach ($payload['tables'] as $table) {
            echo $table['name'] . "\t" . $table['rows'] . " rows\n";
        }
        return;
    }

    if (isset($payload['usage'])) {
        foreach ($payload['usage'] as $line) {
            echo $line . PHP_EOL;
        }
        return;
    }

    if (isset($payload['records'])) {
        foreach ($payload['records'] as $record) {
            echo implode("\t", array_map(
                static fn (mixed $value): string => is_string($value) ? $value : (string) $value,
                $record
            )) . PHP_EOL;
        }
    }
};

try {
    switch ($command) {
        case 'path':
            $write(['database' => $databasePath], $jsonOutput);
            break;

        case 'tables':
            $tableRows = $connection->query(
                "SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"
            )->fetchAll();
            $tables = [];
            foreach ($tableRows as $tableRow) {
                $name = $tableRow['name'];
                $quotedName = '"' . str_replace('"', '""', $name) . '"';
                $tables[] = [
                    'name' => $name,
                    'rows' => (int) $connection->query("SELECT COUNT(*) FROM {$quotedName}")->fetchColumn(),
                ];
            }
            $write(['tables' => $tables], $jsonOutput);
            break;

        case 'de':
            $kind = strtolower($arguments[1] ?? '');
            $search = $arguments[2] ?? '';
            if ($kind === 'stats') {
                $statement = $connection->query(
                    "SELECT language_code, part_of_speech, COUNT(*) AS count
                     FROM lexeme_senses
                     GROUP BY language_code, part_of_speech
                     ORDER BY language_code, part_of_speech"
                );
                $write(['records' => $statement->fetchAll()], $jsonOutput);
                break;
            }
            if (!in_array($kind, ['noun', 'nouns', 'verb', 'verbs'], true)) {
                throw new InvalidArgumentException('Use: de noun <lemma>, de nouns [query], de verb <lemma>, or de verbs [query].');
            }

            if ($kind === 'noun' || $kind === 'nouns') {
                if ($kind === 'noun' && $search === '') {
                    throw new InvalidArgumentException('A German noun lemma is required.');
                }

                $sql = $kind === 'noun'
                    ? <<<'SQL'
                        SELECT sense.lemma, sense.gloss, sense.source_id
                        FROM lexeme_senses AS sense
                        WHERE sense.language_code = 'de'
                            AND sense.part_of_speech = 'noun'
                            AND sense.lemma_key = :query
                        ORDER BY sense.lemma_key, sense.sense_number
                        SQL
                    : <<<'SQL'
                        SELECT sense.lemma, sense.gloss, sense.source_id
                        FROM lexeme_senses AS sense
                        WHERE sense.language_code = 'de'
                            AND sense.part_of_speech = 'noun'
                            AND sense.lemma_key LIKE :query
                        ORDER BY sense.lemma_key, sense.sense_number
                        SQL;
                $statement = $connection->prepare($sql);
                $statement->execute([
                    'query' => $kind === 'noun'
                        ? strtolower($search)
                        : '%' . strtolower($search) . '%',
                ]);
                $records = $statement->fetchAll();
                $sourceStatement = $connection->prepare(
                    'SELECT title, source_url, license_id, license_url, attribution_text
                     FROM dataset_sources WHERE id = :source_id'
                );
                foreach ($records as &$record) {
                    $sourceStatement->execute(['source_id' => $record['source_id']]);
                    $source = $sourceStatement->fetch();
                    if ($source !== false) {
                        $record = array_merge($record, [
                            'source_title' => $source['title'],
                            'source_url' => $source['source_url'],
                            'license_id' => $source['license_id'],
                            'license_url' => $source['license_url'],
                            'attribution_text' => $source['attribution_text'],
                        ]);
                    }
                    unset($record['source_id']);
                }
                unset($record);
                $write(['records' => $records], $jsonOutput);
                break;
            }

            if ($kind === 'verb' && $search === '') {
                throw new InvalidArgumentException('A German verb lemma is required.');
            }

            $sql = $kind === 'verb'
                ? <<<'SQL'
                    SELECT
                        lexeme.lemma,
                        lexeme.paradigm_class,
                        lexeme.auxiliary,
                        lexeme.imperative_perfect_supported,
                        form.form_type,
                        form.surface,
                        form.status,
                        source.title AS source_title,
                        source.source_url,
                        source.license_id,
                        source.license_url,
                        source.attribution_text
                    FROM german_verb_lexemes AS lexeme
                    LEFT JOIN german_verb_forms AS form ON form.lemma = lexeme.lemma
                    LEFT JOIN dataset_sources AS source ON source.id = form.source_id
                    WHERE lexeme.lemma = :query
                    ORDER BY lexeme.lemma, form.form_type
                    SQL
                : <<<'SQL'
                    SELECT
                        lexeme.lemma,
                        lexeme.paradigm_class,
                        lexeme.auxiliary,
                        lexeme.imperative_perfect_supported,
                        form.form_type,
                        form.surface,
                        form.status,
                        source.title AS source_title,
                        source.source_url,
                        source.license_id,
                        source.license_url,
                        source.attribution_text
                    FROM german_verb_lexemes AS lexeme
                    LEFT JOIN german_verb_forms AS form ON form.lemma = lexeme.lemma
                    LEFT JOIN dataset_sources AS source ON source.id = form.source_id
                    WHERE lexeme.lemma LIKE :query
                    ORDER BY lexeme.lemma, form.form_type
                    SQL;
            $statement = $connection->prepare($sql);
            $statement->execute([
                'query' => $kind === 'verb'
                    ? strtolower($search)
                    : '%' . strtolower($search) . '%',
            ]);
            $write(['records' => $statement->fetchAll()], $jsonOutput);
            break;

        case 'help':
        default:
            $usage = [
                'usage' => [
                    'php backend/bin/database_cli.php path',
                    'php backend/bin/database_cli.php tables',
                    'php backend/bin/database_cli.php de nouns [query]',
                    'php backend/bin/database_cli.php de noun <lemma>',
                    'php backend/bin/database_cli.php de verbs [query]',
                    'php backend/bin/database_cli.php de verb <lemma>',
                    'php backend/bin/database_cli.php de stats',
                    'Add --json for JSON output.',
                ],
            ];
            $write($usage, $jsonOutput);
            break;
    }
} catch (InvalidArgumentException | PDOException $exception) {
    $write(['error' => $exception->getMessage()], $jsonOutput);
    exit(1);
}
