<?php
declare(strict_types=1);

use LinguaeOmnibus\Language\LanguageRegistry;
use LinguaeOmnibus\Language\DataStoreUnavailable;
use LinguaeOmnibus\Language\LexemeMeaningRepository;
use LinguaeOmnibus\Language\AdjectiveMorphologyProvider;
use LinguaeOmnibus\Language\NounMorphologyProvider;
use LinguaeOmnibus\Language\VerbMorphologyProvider;
use LinguaeOmnibus\Language\ConjunctionMorphologyProvider;
use LinguaeOmnibus\Language\PrepositionMorphologyProvider;
use LinguaeOmnibus\Language\AdverbMorphologyProvider;
use LinguaeOmnibus\Language\PronounMorphologyProvider;
use LinguaeOmnibus\Language\DeterminerMorphologyProvider;
use LinguaeOmnibus\Language\NumeralMorphologyProvider;
use LinguaeOmnibus\Language\SentenceMorphologyProvider;
use LinguaeOmnibus\Language\EnglishSentenceAnalyzer;
use LinguaeOmnibus\Language\MemberRepository;
use LinguaeOmnibus\Language\SessionTokenService;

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

// ── Helpers ──────────────────────────────────────────────────────────────

/**
 * Extract and verify the bearer token; returns member id or null.
 */
function requireMember(?string $token): ?int
{
    if ($token === null || $token === '') {
        return null;
    }
    $secret = getenv('LINGUAEOMNIBUS_SECRET') ?: 'linguaeomnibus-dev-secret-key-0123456789';
    $svc = new SessionTokenService($secret);
    return $svc->verify($token);
}

function bearerToken(): ?string
{
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (str_starts_with($auth, 'Bearer ')) {
        return substr($auth, 7);
    }
    return null;
}

/**
 * Read and decode a JSON body (up to 16 KiB).
 *
 * @return array{status: int, body: array<string, mixed>}
 */
function readJsonBody(): array
{
    $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($contentLength > 16384) {
        return ['status' => 413, 'body' => ['error' => ['code' => 'payload_too_large', 'message' => 'Request body exceeds 16 KiB.']]];
    }
    $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($contentType !== 'application/json') {
        return ['status' => 415, 'body' => ['error' => ['code' => 'unsupported_media_type', 'message' => 'Send an application/json request.']]];
    }
    try {
        $rawBody = file_get_contents('php://input', false, null, 0, 16385);
        if ($rawBody === false || strlen($rawBody) > 16384) {
            return ['status' => 413, 'body' => ['error' => ['code' => 'payload_too_large', 'message' => 'Request body exceeds 16 KiB.']]];
        }
        $body = json_decode($rawBody, true, 32, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        return ['status' => 400, 'body' => ['error' => ['code' => 'invalid_json', 'message' => 'Request body must be valid JSON.']]];
    }
    if (!is_array($body)) {
        return ['status' => 400, 'body' => ['error' => ['code' => 'invalid_json', 'message' => 'Request body must be a JSON object.']]];
    }
    return ['status' => 200, 'body' => $body];
}

// ── Health ───────────────────────────────────────────────────────────────

if ($method === 'GET' && $path === '/api/v1/health') {
    $respond(200, ['data' => ['status' => 'ok']]);
}

if (!is_string($path)) {
    $respond(400, ['error' => ['code' => 'invalid_request', 'message' => 'Request path is invalid.']]);
}

// ── Auth: register ────────────────────────────────────────────────────────

if ($path === '/api/v1/auth/register' && $method === 'POST') {
    $parsed = readJsonBody();
    if ($parsed['status'] !== 200) { $respond($parsed['status'], $parsed['body']); }
    $body = $parsed['body'];

    $email = strtolower(trim($body['email'] ?? ''));
    $password = $body['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $respond(422, ['error' => ['code' => 'invalid_input', 'message' => 'A valid email address is required.']]);
        }
    }
    if (strlen($password) < 8) {
        $respond(422, ['error' => ['code' => 'invalid_input', 'message' => 'Password must be at least 8 characters.']]);
    }

    $repo = new MemberRepository();
    if ($repo->findByEmail($email) !== null) {
        $respond(409, ['error' => ['code' => 'email_taken', 'message' => 'This email is already registered.']]);
    }

    $member = $repo->create($email, password_hash($password, PASSWORD_DEFAULT));
    $secret = getenv('LINGUAEOMNIBUS_SECRET') ?: 'linguaeomnibus-dev-secret-key-0123456789';
    $token = (new SessionTokenService($secret))->issue($member['id']);

    $respond(201, [
        'data' => [
            'memberId' => $member['id'],
            'email'    => $member['email'],
            'token'    => $token,
        ],
    ]);
}

// ── Auth: login ───────────────────────────────────────────────────────────

if ($path === '/api/v1/auth/login' && $method === 'POST') {
    $parsed = readJsonBody();
    if ($parsed['status'] !== 200) { $respond($parsed['status'], $parsed['body']); }
    $body = $parsed['body'];

    $email    = strtolower(trim($body['email'] ?? ''));
    $password = $body['password'] ?? '';

    if ($email === '' || $password === '') {
        $respond(422, ['error' => ['code' => 'invalid_input', 'message' => 'Email and password are required.']]);
    }

    $repo = new MemberRepository();
    $member = $repo->findByEmail($email);
    if ($member === null || !password_verify($password, $member['passwordHash'])) {
        $respond(401, ['error' => ['code' => 'invalid_credentials', 'message' => 'Invalid email or password.']]);
    }

    $secret = getenv('LINGUAEOMNIBUS_SECRET') ?: 'linguaeomnibus-dev-secret-key-0123456789';
    $token = (new SessionTokenService($secret))->issue($member['id']);

    $respond(200, [
        'data' => [
            'memberId' => $member['id'],
            'email'    => $member['email'],
            'token'    => $token,
        ],
    ]);
}

// ── Auth: current member ──────────────────────────────────────────────────

if ($path === '/api/v1/auth/me' && $method === 'GET') {
    $token = bearerToken();
    $memberId = requireMember($token);
    if ($memberId === null) {
        $respond(401, ['error' => ['code' => 'unauthorized', 'message' => 'A valid bearer token is required.']]);
    }
    $repo = new MemberRepository();
    $member = $repo->findById($memberId);
    if ($member === null) {
        $respond(401, ['error' => ['code' => 'unauthorized', 'message' => 'Member not found.']]);
    }
    $respond(200, ['data' => $member]);
}

// ── Language catalog ──────────────────────────────────────────────────────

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

// ── Sentence analysis (members only) ─────────────────────────────────────

if (preg_match('#^/api/v1/languages/([A-Za-z0-9-]+)/sentences/analyze$#', $path, $sentMatch) === 1) {
    if ($method !== 'POST') {
        header('Allow: POST');
        $respond(405, ['error' => ['code' => 'method_not_allowed', 'message' => 'Use POST for this endpoint.']]);
    }

    $token = bearerToken();
    $memberId = requireMember($token);
    if ($memberId === null) {
        $respond(403, ['error' => ['code' => 'member_only', 'message' => 'Sentence analysis is reserved for members. Please sign in or register.']]);
    }

    $langCode = $sentMatch[1];
    $language = $languages->find($langCode);
    if ($language === null) {
        $respond(404, ['error' => ['code' => 'unknown_language', 'message' => 'Language is not registered.']]);
    }

    $parsed = readJsonBody();
    if ($parsed['status'] !== 200) { $respond($parsed['status'], $parsed['body']); }
    $body = $parsed['body'];

    $analyzer = match ($langCode) {
        'en' => new EnglishSentenceAnalyzer(),
        default => null,
    };

    if ($analyzer === null) {
        $respond(501, ['error' => ['code' => 'sentence_not_implemented', 'message' => 'Sentence analysis for ' . $langCode . ' is not yet implemented.']]);
    }

    try {
        $data = $analyzer->analyze($body);
        $respond(200, ['data' => $data]);
    } catch (InvalidArgumentException $exception) {
        $respond(422, ['error' => ['code' => 'invalid_input', 'message' => $exception->getMessage()]]);
    }
}

// ── Legacy morphology routes ─────────────────────────────────────────────

$legacyRoutes = [
    '/api/v1/japanese/verbs/conjugate' => ['language' => 'ja', 'operation' => 'verbs'],
    '/api/v1/japanese/nouns/inflect'  => ['language' => 'ja', 'operation' => 'nouns'],
];
$route = $legacyRoutes[$path] ?? null;

if ($route === null && preg_match(
    '#^/api/v1/languages/([A-Za-z0-9-]+)/(verbs/conjugate|nouns/inflect|adjectives/inflect|conjunctions/inflect|prepositions/inflect|adverbs/inflect|pronouns/inflect|determiners/inflect|numerals/inflect)$#',
    $path,
    $morphologyMatch
) === 1) {
    $route = [
        'language' => $morphologyMatch[1],
        'operation' => match (true) {
            str_starts_with($morphologyMatch[2], 'verbs/')        => 'verbs',
            str_starts_with($morphologyMatch[2], 'nouns/')       => 'nouns',
            str_starts_with($morphologyMatch[2], 'adjectives/')   => 'adjectives',
            str_starts_with($morphologyMatch[2], 'conjunctions/') => 'conjunctions',
            str_starts_with($morphologyMatch[2], 'prepositions/') => 'prepositions',
            str_starts_with($morphologyMatch[2], 'adverbs/')     => 'adverbs',
            str_starts_with($morphologyMatch[2], 'pronouns/')    => 'pronouns',
            str_starts_with($morphologyMatch[2], 'determiners/') => 'determiners',
            str_starts_with($morphologyMatch[2], 'numerals/')    => 'numerals',
            default                                               => 'nouns',
        },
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

$provider = match ($route['operation']) {
    'verbs'        => $languages->verbProvider($route['language']),
    'nouns'        => $languages->nounProvider($route['language']),
    'adjectives'   => $languages->adjectiveProvider($route['language']),
    'conjunctions' => $languages->conjunctionProvider($route['language']),
    'prepositions' => $languages->prepositionProvider($route['language']),
    'adverbs'      => $languages->adverbProvider($route['language']),
    'pronouns'     => $languages->pronounProvider($route['language']),
    'determiners'  => $languages->determinerProvider($route['language']),
    'numerals'     => $languages->numeralProvider($route['language']),
};

if ($provider === null) {
    $respond(501, [
        'error' => [
            'code' => 'morphology_not_implemented',
            'message' => 'Morphology for this language and operation is not implemented yet.',
        ],
    ]);
}

$parsed = readJsonBody();
if ($parsed['status'] !== 200) { $respond($parsed['status'], $parsed['body']); }
$body = $parsed['body'];

try {
    switch ($route['operation']) {
        case 'verbs':
            $data = $provider instanceof VerbMorphologyProvider ? $provider->conjugate($body) : null;
            break;
        case 'nouns':
            $data = $provider instanceof NounMorphologyProvider ? $provider->inflect($body) : null;
            break;
        case 'adjectives':
            $data = $provider instanceof AdjectiveMorphologyProvider ? $provider->inflectAdjective($body) : null;
            break;
        case 'conjunctions':
            $data = $provider instanceof ConjunctionMorphologyProvider ? $provider->inflectConjunction($body) : null;
            break;
        case 'prepositions':
            $data = $provider instanceof PrepositionMorphologyProvider ? $provider->inflectPreposition($body) : null;
            break;
        case 'adverbs':
            $data = $provider instanceof AdverbMorphologyProvider ? $provider->inflectAdverb($body) : null;
            break;
        case 'pronouns':
            $data = $provider instanceof PronounMorphologyProvider ? $provider->inflectPronoun($body) : null;
            break;
        case 'determiners':
            $data = $provider instanceof DeterminerMorphologyProvider ? $provider->inflectDeterminer($body) : null;
            break;
        case 'numerals':
            $data = $provider instanceof NumeralMorphologyProvider ? $provider->inflectNumeral($body) : null;
            break;
        default:
            $data = null;
    }

    if ($data === null) {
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
