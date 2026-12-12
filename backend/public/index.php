<?php
declare(strict_types=1);

use LinguaeOmnibus\Language\LanguageRegistry;
use LinguaeOmnibus\Language\DataStoreUnavailable;
use LinguaeOmnibus\Language\LexemeMeaningRepository;
use LinguaeOmnibus\Language\NounMorphologyProvider;
use LinguaeOmnibus\Language\VerbMorphologyProvider;

require dirname(__DIR__) . '/src/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$requestId = bin2hex(random_bytes(8));
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$languages = new LanguageRegistry();

$respond = static function (int $status, array $payload) use ($requestId): never {
    http_response_code($status);
    echo json_encode(
        $payload + ['requestId' => $requestId],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    );
    exit;
};

if ($method === 'GET' && $path === '/api/v1/health') {
    $respond(200, ['data' => ['status' => 'ok']]);
}

if (!is_string($path)) {
    $respond(400, ['error' => ['code' => 'invalid_request', 'message' => 'Request path is invalid.']]);
}

if ($path === '/api/v1/languages') {
    if ($method !== 'GET') {
        header('Allow: GET');
        $respond(405, ['error' => ['code' => 'method_not_allowed', 'message' => 'Use GET for this endpoint.']]);
    }

    $respond(200, ['data' => $languages->all()]);
}

if (preg_match('#^/api/v1/languages/([A-Za-z0-9-]+)$#', $path, $languageMatch) === 1) {
    if ($method !== 'GET') {
        header('Allow: GET');
        $respond(405, ['error' => ['code' => 'method_not_allowed', 'message' => 'Use GET for this endpoint.']]);
    }

    $language = $languages->find($languageMatch[1]);
    if ($language === null) {
        $respond(404, ['error' => ['code' => 'unknown_language', 'message' => 'Language is not registered.']]);
    }

    $respond(200, ['data' => $language]);
}

$legacyRoutes = [
    '/api/v1/japanese/verbs/conjugate' => ['language' => 'ja', 'operation' => 'verbs'],
    '/api/v1/japanese/nouns/inflect' => ['language' => 'ja', 'operation' => 'nouns'],
];
$route = $legacyRoutes[$path] ?? null;
if ($route === null && preg_match(
    '#^/api/v1/languages/([A-Za-z0-9-]+)/(verbs/conjugate|nouns/inflect)$#',
    $path,
    $morphologyMatch
) === 1) {
    $route = [
        'language' => $morphologyMatch[1],
        'operation' => str_starts_with($morphologyMatch[2], 'verbs/') ? 'verbs' : 'nouns',
    ];
}

if ($route === null) {
    $respond(404, ['error' => ['code' => 'not_found', 'message' => 'API route not found.']]);
}

if ($method !== 'POST') {
    header('Allow: POST');
    $respond(405, ['error' => ['code' => 'method_not_allowed', 'message' => 'Use POST for this endpoint.']]);
}

$language = $languages->find($route['language']);
if ($language === null) {
    $respond(404, ['error' => ['code' => 'unknown_language', 'message' => 'Language is not registered.']]);
}

$provider = $route['operation'] === 'verbs'
    ? $languages->verbProvider($route['language'])
    : $languages->nounProvider($route['language']);
if ($provider === null) {
    $respond(501, [
        'error' => [
            'code' => 'morphology_not_implemented',
            'message' => 'Morphology for this language and operation is not implemented yet.',
        ],
    ]);
}

$contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
if ($contentLength > 16384) {
    $respond(413, ['error' => ['code' => 'payload_too_large', 'message' => 'Request body exceeds 16 KiB.']]);
}

$contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
if ($contentType !== 'application/json') {
    $respond(415, ['error' => ['code' => 'unsupported_media_type', 'message' => 'Send an application/json request.']]);
}

try {
    $rawBody = file_get_contents('php://input', false, null, 0, 16385);
    if ($rawBody === false || strlen($rawBody) > 16384) {
        $respond(413, ['error' => ['code' => 'payload_too_large', 'message' => 'Request body exceeds 16 KiB.']]);
    }
    $body = json_decode($rawBody, true, 32, JSON_THROW_ON_ERROR);
} catch (JsonException) {
    $respond(400, ['error' => ['code' => 'invalid_json', 'message' => 'Request body must be valid JSON.']]);
}

if (!is_array($body)) {
    $respond(400, ['error' => ['code' => 'invalid_json', 'message' => 'Request body must be a JSON object.']]);
}

try {
    if ($route['operation'] === 'verbs' && $provider instanceof VerbMorphologyProvider) {
        $data = $provider->conjugate($body);
    } elseif ($route['operation'] === 'nouns' && $provider instanceof NounMorphologyProvider) {
        $data = $provider->inflect($body);
    } else {
        $respond(501, [
            'error' => [
                'code' => 'morphology_not_implemented',
                'message' => 'Morphology for this language and operation is not implemented yet.',
            ],
        ]);
    }

    if ($route['language'] !== 'en') {
        $data['englishMeanings'] = LexemeMeaningRepository::connect()->findByLemma(
            $data['language'],
            $data['lemma'],
            $data['partOfSpeech']
        );
    }

    $respond(200, ['data' => $data]);
} catch (InvalidArgumentException $exception) {
    $respond(422, ['error' => ['code' => 'invalid_input', 'message' => $exception->getMessage()]]);
} catch (DataStoreUnavailable $exception) {
    error_log('[' . $requestId . '] ' . $exception->getMessage());
    $respond(503, [
        'error' => [
            'code' => 'data_store_unavailable',
            'message' => 'Linguistic data is temporarily unavailable.',
        ],
    ]);
}
