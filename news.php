<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-cache, no-store, must-revalidate');

function sendError(string $message, int $statusCode = 500): void {
    http_response_code($statusCode);
    echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Konfiguracja połączenia z bazą danych
$configFile = '/home/opxwpceo/domains/google/config_db.php';

if (!file_exists($configFile)) {
    error_log('News API: brak pliku konfiguracyjnego bazy danych.');
    sendError('Brak pliku konfiguracyjnego bazy danych');
}

$config = require $configFile;
if (!is_array($config) || empty($config['host']) || empty($config['name']) || empty($config['user'])) {
    error_log('News API: niekompletna konfiguracja bazy danych.');
    sendError('Nieprawidłowa konfiguracja bazy danych');
}

$host    = (string) $config['host'];
$db      = (string) $config['name'];
$user    = (string) $config['user'];
$pass    = (string) ($config['pass'] ?? '');
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    error_log('News API: błąd połączenia z bazą danych: ' . $e->getMessage());
    sendError('Błąd połączenia z bazą danych');
}

$isPaginated = isset($_GET['limit']) || isset($_GET['offset']);

try {
    if ($isPaginated) {
        $rawLimit  = filter_input(INPUT_GET, 'limit', FILTER_VALIDATE_INT);
        $rawOffset = filter_input(INPUT_GET, 'offset', FILTER_VALIDATE_INT);

        $limit  = ($rawLimit !== false && $rawLimit !== null) ? $rawLimit : 3;
        $offset = ($rawOffset !== false && $rawOffset !== null) ? $rawOffset : 0;

        $limit  = max(1, min(50, $limit));
        $offset = max(0, min(100000, $offset));

        $queryLimit = $limit + 1;
        $sql = 'SELECT `date`, `title`, `content`, `image`, `link` FROM `Anette_news` ORDER BY `date` DESC, `id` DESC LIMIT :limit OFFSET :offset';
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':limit', $queryLimit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll();
        if (!is_array($rows)) {
            $rows = [];
        }

        $hasMore = count($rows) > $limit;
        if ($hasMore) {
            $rows = array_slice($rows, 0, $limit);
        }

        echo json_encode([
            'items'      => $rows,
            'hasMore'    => $hasMore,
            'limit'      => $limit,
            'offset'     => $offset,
            'nextOffset' => $offset + count($rows),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } else {
        // Kompatybilność wsteczna: wywołanie bez parametrów zwraca płaską tablicę
        $sql  = 'SELECT `date`, `title`, `content`, `image`, `link` FROM `Anette_news` ORDER BY `date` DESC, `id` DESC LIMIT 20';
        $stmt = $pdo->query($sql);
        $news = $stmt->fetchAll();

        if (!is_array($news)) {
            $news = [];
        }

        echo json_encode($news, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} catch (\PDOException $e) {
    error_log('News API: błąd pobierania danych: ' . $e->getMessage());
    sendError('Błąd pobierania danych');
}
