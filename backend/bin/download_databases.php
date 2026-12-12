<?php
declare(strict_types=1);

$manifestPath = getenv('LINGUAEOMNIBUS_DATABASE_MANIFEST');
if (!is_string($manifestPath) || trim($manifestPath) === '') {
    $manifestPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'data'
        . DIRECTORY_SEPARATOR . 'databases.json';
}

$manifestJson = file_get_contents($manifestPath);
if ($manifestJson === false) {
    throw new RuntimeException('Could not read the database manifest: ' . $manifestPath);
}

$manifest = json_decode($manifestJson, true, 32, JSON_THROW_ON_ERROR);
if (!is_array($manifest) || !is_array($manifest['databases'] ?? null)) {
    throw new RuntimeException('The database manifest must contain a databases array.');
}

$projectRoot = dirname(__DIR__, 2);
$downloadDirectory = $projectRoot . DIRECTORY_SEPARATOR . 'backend'
    . DIRECTORY_SEPARATOR . 'var';
if (!is_dir($downloadDirectory) && !mkdir($downloadDirectory, 0700, true) && !is_dir($downloadDirectory)) {
    throw new RuntimeException('Could not create the database download directory.');
}

foreach ($manifest['databases'] as $database) {
    if (!is_array($database)) {
        throw new RuntimeException('A database manifest entry must be an object.');
    }

    foreach (['id', 'url', 'destination', 'sha256', 'size'] as $requiredKey) {
        if (!isset($database[$requiredKey])) {
            throw new RuntimeException('Database manifest entry is missing ' . $requiredKey . '.');
        }
    }

    $id = (string) $database['id'];
    $url = (string) $database['url'];
    $destination = (string) $database['destination'];
    $expectedHash = strtolower((string) $database['sha256']);
    $expectedSize = (int) $database['size'];

    if ($id === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
        throw new RuntimeException('Database manifest contains an invalid id or URL.');
    }
    if (!preg_match('/^[a-f0-9]{64}$/D', $expectedHash) || $expectedSize <= 0) {
        throw new RuntimeException('Database manifest contains an invalid SHA-256 or size.');
    }

    $relativeDestination = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $destination);
    $destinationPath = $projectRoot . DIRECTORY_SEPARATOR . $relativeDestination;
    $allowedRoot = realpath($downloadDirectory);
    $destinationDirectory = dirname($destinationPath);
    if (
        str_starts_with($relativeDestination, '..' . DIRECTORY_SEPARATOR)
        || !str_starts_with($destinationPath, $allowedRoot . DIRECTORY_SEPARATOR)
    ) {
        throw new RuntimeException('Database destination escapes backend/var: ' . $destination);
    }

    if (!is_dir($destinationDirectory) && !mkdir($destinationDirectory, 0700, true) && !is_dir($destinationDirectory)) {
        throw new RuntimeException('Could not create database destination directory.');
    }

    $temporaryPath = $destinationPath . '.download-' . getmypid();
    $curl = PHP_OS_FAMILY === 'Windows' ? 'curl.exe' : 'curl';
    $command = [
        $curl,
        '--fail',
        '--location',
        '--retry',
        '3',
        '--connect-timeout',
        '30',
        '--max-time',
        '300',
        '--output',
        $temporaryPath,
        $url,
    ];
    $process = proc_open(
        $command,
        [
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ],
        $pipes
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Could not start curl to download database ' . $id . '.');
    }
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);
    if ($exitCode !== 0) {
        @unlink($temporaryPath);
        throw new RuntimeException(
            'Could not download database ' . $id . ' from ' . $url
            . ($stderr !== false && trim($stderr) !== '' ? ': ' . trim($stderr) : '')
        );
    }

    $actualSize = filesize($temporaryPath);
    $actualHash = hash_file('sha256', $temporaryPath);
    if ($actualSize !== $expectedSize || $actualHash === false || strtolower($actualHash) !== $expectedHash) {
        @unlink($temporaryPath);
        throw new RuntimeException('Checksum or size verification failed for database ' . $id . '.');
    }

    if (!rename($temporaryPath, $destinationPath)) {
        @unlink($temporaryPath);
        throw new RuntimeException('Could not promote database ' . $id . '.');
    }

    fwrite(STDOUT, 'Downloaded and verified ' . $id . ' (' . $actualSize . " bytes)\n");
}
