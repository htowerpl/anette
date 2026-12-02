<?php
// api/get_reviews.php
// Publiczny endpoint: pobiera aktualne opinie z Google Places API (New) z 6-godzinnym buforem operacyjnym poza public_html.

ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=UTF-8');
header('X-Robots-Tag: noindex, nofollow');

function reviews_send_json(int $statusCode, array $payload, string $cacheControl): void {
    http_response_code($statusCode);
    header('Cache-Control: ' . $cacheControl);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// --- Konfiguracja spoza katalogu publicznego ---
$oauthConfigPath = '/home/opxwpceo/domains/google/config_oauth.php';
if (!file_exists($oauthConfigPath)) {
    error_log('get_reviews: brak pliku konfiguracyjnego ' . $oauthConfigPath);
    reviews_send_json(500, [
        'error' => 'Brak konfiguracji Google Places API.',
        'code'  => 'CONFIG_MISSING',
    ], 'no-store');
}

$oauth = require $oauthConfigPath;
$apiKey  = isset($oauth['places_api_key']) && is_string($oauth['places_api_key']) ? trim($oauth['places_api_key']) : '';
$rawPlaceId = isset($oauth['place_id']) && is_string($oauth['place_id']) ? trim($oauth['place_id']) : '';

if (!is_array($oauth) || $apiKey === '' || $rawPlaceId === '') {
    error_log('get_reviews: brak places_api_key lub place_id w config_oauth.php');
    reviews_send_json(500, [
        'error' => 'Brak konfiguracji Google Places API.',
        'code'  => 'CONFIG_MISSING',
    ], 'no-store');
}

$placeId = preg_replace('#^places/#', '', $rawPlaceId);
if (!is_string($placeId) || $placeId === '') {
    error_log('get_reviews: nieprawidlowy place_id w config_oauth.php');
    reviews_send_json(500, [
        'error' => 'Brak konfiguracji Google Places API.',
        'code'  => 'CONFIG_MISSING',
    ], 'no-store');
}

// --- Bufor operacyjny (TTL 6 godzin) ---
$cacheTtl = 21600;
$cacheDir = '/home/opxwpceo/domains/google';
$cacheFile = is_writable($cacheDir)
    ? $cacheDir . '/reviews_cache.json'
    : rtrim(sys_get_temp_dir(), '/\\') . '/anette_reviews_cache.json';

$stalePayload = null;
if (file_exists($cacheFile)) {
    $rawCache = @file_get_contents($cacheFile);
    if (is_string($rawCache) && $rawCache !== '') {
        $cached = json_decode($rawCache, true);
        if (is_array($cached) && array_key_exists('reviews', $cached)) {
            $stalePayload = $cached;
            $mtime = (int) @filemtime($cacheFile);
            if ($mtime > 0 && (time() - $mtime) < $cacheTtl) {
                reviews_send_json(200, $stalePayload, 'public, max-age=1800');
            }
        }
    }
}

// --- Zapytanie do Google Places API (New) ---
$url = 'https://places.googleapis.com/v1/places/' . rawurlencode($placeId) . '?languageCode=pl';
$headers = [
    'X-Goog-Api-Key: ' . $apiKey,
    'X-Goog-FieldMask: rating,userRatingCount,googleMapsUri,googleMapsLinks,reviews',
    'Accept: application/json',
];

$ch = curl_init($url);
if ($ch === false) {
    error_log('get_reviews: curl_init failed');
    if ($stalePayload !== null) {
        reviews_send_json(200, $stalePayload, 'public, max-age=300');
    }
    reviews_send_json(502, [
        'error' => 'Nie udało się połączyć z usługą opinii Google.',
        'code'  => 'CURL_ERROR',
    ], 'no-store');
}

$curlOptions = [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_HTTPHEADER     => $headers,
];
if (!empty($oauth['ca_bundle']) && is_string($oauth['ca_bundle']) && file_exists($oauth['ca_bundle'])) {
    $curlOptions[CURLOPT_CAINFO] = $oauth['ca_bundle'];
}
curl_setopt_array($ch, $curlOptions);

$response  = curl_exec($ch);
$curlErrno = curl_errno($ch);
$curlErr   = curl_error($ch);
$httpCode  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
unset($ch);

// --- Obsługa błędów połączenia i odpowiedzi HTTP ---
if ($response === false || $curlErrno !== 0) {
    error_log('get_reviews cURL #' . $curlErrno . ': ' . $curlErr);
    if ($stalePayload !== null) {
        reviews_send_json(200, $stalePayload, 'public, max-age=300');
    }
    $errCode = in_array($curlErrno, [51, 60, 77], true) ? 'CURL_TLS_ERROR' : 'CURL_ERROR';
    reviews_send_json(502, [
        'error' => 'Nie udało się połączyć z usługą opinii Google.',
        'code'  => $errCode,
    ], 'no-store');
}

if ($httpCode !== 200) {
    error_log('get_reviews Places HTTP ' . $httpCode . ': ' . substr((string) $response, 0, 500));
    if ($stalePayload !== null) {
        reviews_send_json(200, $stalePayload, 'public, max-age=300');
    }
    reviews_send_json(502, [
        'error' => 'Usługa Google Places zwróciła błąd.',
        'code'  => 'API_HTTP_' . $httpCode,
    ], 'no-store');
}

$data = json_decode((string) $response, true);
if (!is_array($data)) {
    error_log('get_reviews: nieprawidłowy JSON w odpowiedzi Google Places API');
    if ($stalePayload !== null) {
        reviews_send_json(200, $stalePayload, 'public, max-age=300');
    }
    reviews_send_json(502, [
        'error' => 'Usługa Google Places zwróciła nieprawidłową odpowiedź.',
        'code'  => 'INVALID_RESPONSE',
    ], 'no-store');
}

// --- Normalizacja danych wyjściowych ---
$googleMapsUri = isset($data['googleMapsUri']) && is_string($data['googleMapsUri'])
    ? $data['googleMapsUri']
    : '';
$reviewsUri = isset($data['googleMapsLinks']['reviewsUri']) && is_string($data['googleMapsLinks']['reviewsUri'])
    ? $data['googleMapsLinks']['reviewsUri']
    : $googleMapsUri;
$writeAReviewUri = isset($data['googleMapsLinks']['writeAReviewUri']) && is_string($data['googleMapsLinks']['writeAReviewUri'])
    ? $data['googleMapsLinks']['writeAReviewUri']
    : ('https://search.google.com/local/writereview?placeid=' . rawurlencode($placeId));

$normalizedReviews = [];
if (isset($data['reviews']) && is_array($data['reviews'])) {
    foreach ($data['reviews'] as $rev) {
        if (!is_array($rev)) {
            continue;
        }

        $author = isset($rev['authorAttribution']['displayName']) && is_string($rev['authorAttribution']['displayName'])
            ? trim($rev['authorAttribution']['displayName'])
            : '';
        if ($author === '') {
            $author = 'Klient Google';
        }

        $text = isset($rev['text']['text']) && is_string($rev['text']['text'])
            ? trim($rev['text']['text'])
            : '';
        if ($text === '' && isset($rev['originalText']['text']) && is_string($rev['originalText']['text'])) {
            $text = trim($rev['originalText']['text']);
        }

        $normalizedReviews[] = [
            'author'       => $author,
            'authorUri'    => isset($rev['authorAttribution']['uri']) && is_string($rev['authorAttribution']['uri']) ? $rev['authorAttribution']['uri'] : '',
            'photoUri'     => isset($rev['authorAttribution']['photoUri']) && is_string($rev['authorAttribution']['photoUri']) ? $rev['authorAttribution']['photoUri'] : '',
            'rating'       => max(0, min(5, (int) ($rev['rating'] ?? 0))),
            'text'         => $text,
            'publishTime'  => isset($rev['publishTime']) && is_string($rev['publishTime']) ? $rev['publishTime'] : '',
            'relativeTime' => isset($rev['relativePublishTimeDescription']) && is_string($rev['relativePublishTimeDescription']) ? $rev['relativePublishTimeDescription'] : '',
            'reviewUri'    => isset($rev['googleMapsUri']) && is_string($rev['googleMapsUri']) ? $rev['googleMapsUri'] : '',
        ];
    }
}

$payload = [
    'rating'          => isset($data['rating']) && is_numeric($data['rating']) ? round((float) $data['rating'], 1) : null,
    'userRatingCount' => isset($data['userRatingCount']) && is_numeric($data['userRatingCount']) ? (int) $data['userRatingCount'] : 0,
    'googleMapsUri'   => $googleMapsUri,
    'reviewsUri'      => $reviewsUri,
    'writeAReviewUri' => $writeAReviewUri,
    'reviews'         => $normalizedReviews,
];

// --- Zapis atomowy bufora operacyjnego ---
$encodedPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if (is_string($encodedPayload)) {
    $tmpFile = $cacheFile . '.tmp.' . getmypid();
    if (@file_put_contents($tmpFile, $encodedPayload, LOCK_EX) !== false) {
        if (!@rename($tmpFile, $cacheFile)) {
            @unlink($tmpFile);
            error_log('get_reviews: nie udało się podmienić pliku cache ' . $cacheFile);
        }
    } else {
        error_log('get_reviews: nie udało się zapisać pliku tymczasowego cache ' . $tmpFile);
    }
}

reviews_send_json(200, $payload, 'public, max-age=1800');
