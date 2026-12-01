<?php
// api/admin.php — CMS do aktualności (Google OAuth 2.0 + PKCE + CSRF)
ini_set('display_errors', '0');
error_reporting(E_ALL);

// Nagłówki specyficzne dla panelu administracyjnego (pozostałe nagłówki security ustawia główny .htaccess)
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

// Bezpieczne parametry ciasteczka sesji — ustawiane przed session_start()
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/api/',
    'domain'   => '',
    'secure'   => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_name('anette_admin');
session_start();

// Timeout bezczynności sesji (30 minut)
$idleTimeout = 1800;
if (!empty($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) > $idleTimeout) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

// --- KONFIGURACJA (poza katalogiem publicznym) ---
$oauthConfigPath  = '/home/opxwpceo/domains/google/config_oauth.php';
$emailsConfigPath = '/home/opxwpceo/domains/google/config_emails.php';

if (!file_exists($emailsConfigPath) || !file_exists($oauthConfigPath)) {
    error_log('Admin CMS: brak pliku konfiguracyjnego OAuth lub e-maili.');
    http_response_code(500);
    die('Błąd serwera. Skontaktuj się z administratorem.');
}

$rawEmails      = require $emailsConfigPath;
$ALLOWED_EMAILS = array_map(static function ($e) {
    return strtolower(trim((string) $e));
}, is_array($rawEmails) ? $rawEmails : []);

$oauthConfig = require $oauthConfigPath;
if (empty($oauthConfig['client_id']) || empty($oauthConfig['client_secret'])) {
    error_log('Admin CMS: niekompletna konfiguracja OAuth.');
    http_response_code(500);
    die('Błąd serwera. Skontaktuj się z administratorem.');
}

// Ścisła biała lista dozwolonych hostów dla redirect_uri (ochrona przed Host header injection; obsługuje prod i test)
$allowedHosts = [
    'anette.beauty',
    'www.anette.beauty',
    'test.anette.beauty',
    'www.test.anette.beauty',
];
$currentHost = strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? '')));
if (!in_array($currentHost, $allowedHosts, true)) {
    error_log('Admin CMS: odrzucono nieautoryzowany HTTP_HOST: ' . $currentHost);
    http_response_code(400);
    die('Nieprawidłowe żądanie.');
}
$redirectUri = 'https://' . $currentHost . '/api/admin.php';

require_once __DIR__ . '/db_connect.php'; // Połączenie z bazą ($conn)

/**
 * Walidacja bezpiecznego adresu URL dla zdjęcia (https:// lub bezpieczna ścieżka względna).
 */
function admin_is_valid_image_url(string $value): bool {
    if ($value === '') {
        return true;
    }
    if (preg_match('/[\x00-\x1F\x7F]/', $value)) {
        return false;
    }
    if (preg_match('#^https://\S+$#i', $value)) {
        return filter_var($value, FILTER_VALIDATE_URL) !== false;
    }
    // Ścieżka względna (np. pages/aktualnosci/media/post-1.jpg) — bez schematu i bez //
    if (!preg_match('/^[a-z][a-z0-9+.-]*:/i', $value) && strpos($value, '//') !== 0) {
        return true;
    }
    return false;
}

/**
 * Walidacja bezpiecznego linku CTA (https://, http://, tel:, mailto:, sam numer telefonu lub ścieżka względna).
 */
function admin_is_valid_cta_link(string $value): bool {
    if ($value === '') {
        return true;
    }
    if (preg_match('/[\x00-\x1F\x7F]/', $value)) {
        return false;
    }
    // Czysty numer telefonu (obsługiwany przez app.js jako przycisk "Zadzwoń") lub tel:
    if (preg_match('/^(?:tel:)?[+\d\s()-]{3,30}$/i', $value) && preg_match('/\d{3,}/', $value)) {
        return true;
    }
    if (preg_match('#^https?://\S+$#i', $value)) {
        return filter_var($value, FILTER_VALIDATE_URL) !== false;
    }
    if (preg_match('#^mailto:[^\s@]+@[^\s@]+\.[^\s@]+$#i', $value)) {
        return true;
    }
    // Ścieżka względna bez schematu i bez //
    if (!preg_match('/^[a-z][a-z0-9+.-]*:/i', $value) && strpos($value, '//') !== 0) {
        return true;
    }
    return false;
}

// Wylogowanie wyłącznie metodą POST z weryfikacją tokenu CSRF (ochrona przed logout-CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['logout'])) {
    $postCsrf = $_POST['csrf_token'] ?? '';
    $sessCsrf = $_SESSION['csrf_token'] ?? '';
    if (is_string($postCsrf) && is_string($sessCsrf) && $sessCsrf !== '' && hash_equals($sessCsrf, $postCsrf)) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
    header('Location: ' . $redirectUri);
    exit;
}

// --- LOGOWANIE PRZEZ GOOGLE (OAuth 2.0 + state + PKCE) ---
if (empty($_SESSION['admin_logged_in'])) {

    // KROK 2: Obsługa powrotu z Google (wymiana kodu autoryzacyjnego na token)
    if (isset($_GET['code'])) {
        $getCode   = $_GET['code'];
        $getState  = $_GET['state'] ?? '';
        $sessState = $_SESSION['oauth_state'] ?? '';
        $verifier  = $_SESSION['pkce_verifier'] ?? '';

        unset($_SESSION['oauth_state'], $_SESSION['pkce_verifier']);

        if (!is_string($getCode) || !is_string($getState) || !is_string($sessState)
            || $sessState === '' || !hash_equals($sessState, $getState)) {
            $loginError = 'Nieprawidłowe żądanie logowania (state). Odśwież stronę i spróbuj ponownie.';
        } else {
            $tokenParams = [
                'code'          => $getCode,
                'client_id'     => $oauthConfig['client_id'],
                'client_secret' => $oauthConfig['client_secret'],
                'redirect_uri'  => $redirectUri,
                'grant_type'    => 'authorization_code',
            ];
            if (is_string($verifier) && $verifier !== '') {
                $tokenParams['code_verifier'] = $verifier;
            }

            $ch = curl_init('https://oauth2.googleapis.com/token');
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => http_build_query($tokenParams),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
            ]);
            $response = curl_exec($ch);
            $curlErr  = curl_error($ch);
            unset($ch);

            $data = is_string($response) ? json_decode($response, true) : null;

            if ($curlErr !== '' || empty($data['access_token']) || !is_string($data['access_token'])) {
                error_log('Admin CMS OAuth token error: ' . $curlErr);
                $loginError = 'Logowanie przez Google nie powiodło się. Spróbuj ponownie.';
            } else {
                // Pobranie danych użytkownika z przekazaniem tokena w nagłówku Authorization (nie w URL)
                $ch2 = curl_init('https://www.googleapis.com/oauth2/v2/userinfo');
                curl_setopt_array($ch2, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT        => 10,
                    CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $data['access_token']],
                ]);
                $userRaw = curl_exec($ch2);
                $userErr = curl_error($ch2);
                unset($ch2);

                $userInfo = ($userErr === '' && is_string($userRaw)) ? json_decode($userRaw, true) : null;
                $email    = strtolower(trim((string) ($userInfo['email'] ?? '')));
                $verified = !empty($userInfo['verified_email']);

                if ($email !== '' && $verified && in_array($email, $ALLOWED_EMAILS, true)) {
                    session_regenerate_id(true); // Ochrona przed session fixation
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_email']     = $email;
                    $_SESSION['csrf_token']      = bin2hex(random_bytes(32));
                    $_SESSION['last_activity']   = time();
                    error_log('Admin CMS: logowanie OK (' . $email . ')');
                    header('Location: ' . $redirectUri);
                    exit;
                } else {
                    error_log('Admin CMS: odrzucono logowanie (' . ($email !== '' ? $email : 'nieznany') . ')');
                    $loginError = 'Brak uprawnień dostępu dla wybranego konta.';
                }
            }
        }
    }

    // KROK 1: Generowanie bezpiecznego linku logowania (state + PKCE S256)
    $_SESSION['oauth_state']   = bin2hex(random_bytes(16));
    $pkceVerifier              = rtrim(strtr(base64_encode(random_bytes(64)), '+/', '-_'), '=');
    $_SESSION['pkce_verifier'] = $pkceVerifier;
    $pkceChallenge             = rtrim(strtr(base64_encode(hash('sha256', $pkceVerifier, true)), '+/', '-_'), '=');

    $authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id'             => $oauthConfig['client_id'],
        'redirect_uri'          => $redirectUri,
        'response_type'         => 'code',
        'scope'                 => 'openid email profile',
        'access_type'           => 'online',
        'state'                 => $_SESSION['oauth_state'],
        'code_challenge'        => $pkceChallenge,
        'code_challenge_method' => 'S256',
        'prompt'                => 'select_account',
    ]);
}

// --- EKRAN LOGOWANIA ---
if (empty($_SESSION['admin_logged_in'])) {
    ?>
    <!DOCTYPE html>
    <html lang="pl">
    <head>
        <meta charset="utf-8">
        <title>Logowanie | Anette Admin</title>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <style>
            body { font-family: sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; background: #f4f4f4; margin: 0; }
            .login-box { background: white; padding: 3rem 2rem; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); text-align: center; width: 100%; max-width: 400px; box-sizing: border-box; }
            .google-btn { display: inline-flex; align-items: center; justify-content: center; gap: 10px; background: #fff; color: #444; border: 1px solid #ddd; padding: 12px 24px; border-radius: 4px; text-decoration: none; font-weight: 500; transition: background 0.2s, box-shadow 0.2s; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
            .google-btn:hover { background: #f8f8f8; box-shadow: 0 2px 5px rgba(0,0,0,0.15); }
            .google-icon { width: 18px; height: 18px; flex-shrink: 0; }
            .error { color: #b91c1c; font-size: 0.9rem; margin-top: 14px; }
        </style>
    </head>
    <body>
        <div class="login-box">
            <h2 style="margin-top:0; margin-bottom: 2rem;">Anette Beauty Admin</h2>

            <a href="<?php echo htmlspecialchars($authUrl, ENT_QUOTES, 'UTF-8'); ?>" class="google-btn">
                <svg class="google-icon" viewBox="0 0 48 48" aria-hidden="true">
                    <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                    <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                    <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                    <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
                </svg>
                Zaloguj przez Google
            </a>

            <?php if (isset($loginError)): ?>
                <div class="error"><?php echo htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// --- PANEL CMS ---

if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message  = '';
$formData = [
    'id'      => '',
    'date'    => date('Y-m-d'),
    'title'   => '',
    'content' => '',
    'image'   => '',
    'link'    => '',
];

// Obsługa formularza (Zapis / Usuwanie)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['logout'])) {
    $postCsrf = $_POST['csrf_token'] ?? '';
    if (!is_string($postCsrf) || !hash_equals($_SESSION['csrf_token'], $postCsrf)) {
        http_response_code(400);
        die("<div class='error'>Błąd bezpieczeństwa (CSRF). Odśwież stronę i spróbuj ponownie.</div>");
    }

    try {
        if (isset($_POST['delete_id'])) {
            $delId = filter_var($_POST['delete_id'], FILTER_VALIDATE_INT);
            if ($delId !== false && $delId > 0) {
                $stmt = $conn->prepare('DELETE FROM Anette_news WHERE id = :id');
                $stmt->execute([':id' => $delId]);
                $message = "<div class='success'>Wpis usunięty.</div>";
            } else {
                $message = "<div class='error'>Nieprawidłowy identyfikator wpisu do usunięcia.</div>";
            }
        } else {
            $rawId   = isset($_POST['id']) && is_string($_POST['id']) ? trim($_POST['id']) : '';
            $id      = $rawId !== '' ? filter_var($rawId, FILTER_VALIDATE_INT) : null;
            $date    = isset($_POST['date']) && is_string($_POST['date']) ? trim($_POST['date']) : '';
            $title   = isset($_POST['title']) && is_string($_POST['title']) ? trim($_POST['title']) : '';
            $content = isset($_POST['content']) && is_string($_POST['content']) ? trim($_POST['content']) : '';
            $image   = isset($_POST['image']) && is_string($_POST['image']) ? trim($_POST['image']) : '';
            $link    = isset($_POST['link']) && is_string($_POST['link']) ? trim($_POST['link']) : '';

            $errors = [];
            if ($rawId !== '' && ($id === false || $id <= 0)) {
                $errors[] = 'Nieprawidłowe ID wpisu.';
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                $errors[] = 'Nieprawidłowy format daty (wymagany RRRR-MM-DD).';
            }
            if ($content === '') {
                $errors[] = 'Treść aktualności jest wymagana.';
            }
            if (mb_strlen($title) > 200) {
                $errors[] = 'Tytuł może mieć maksymalnie 200 znaków.';
            }
            if (!admin_is_valid_image_url($image)) {
                $errors[] = 'Link do zdjęcia musi zaczynać się od https:// lub być bezpieczną ścieżką względną.';
            }
            if (!admin_is_valid_cta_link($link)) {
                $errors[] = 'Link przycisku ma niedozwolony format (dozwolone: numer telefonu, tel:, https://, mailto: lub ścieżka względna).';
            }

            if (!empty($errors)) {
                $message = "<div class='error'>" . htmlspecialchars(implode(' ', $errors), ENT_QUOTES, 'UTF-8') . "</div>";
                // Zachowaj wpisane dane w formularzu, aby nie utracić treści przy literówce
                $formData = [
                    'id'      => ($id !== false && $id !== null) ? (string) $id : '',
                    'date'    => $date !== '' ? $date : date('Y-m-d'),
                    'title'   => $title,
                    'content' => $content,
                    'image'   => $image,
                    'link'    => $link,
                ];
            } else {
                $dbTitle = $title !== '' ? $title : '';
                $dbImage = $image !== '' ? $image : null;
                $dbLink  = $link  !== '' ? $link  : null;

                if ($id) {
                    $sql  = 'UPDATE Anette_news SET `date`=:date, `title`=:title, `content`=:content, `image`=:image, `link`=:link WHERE id=:id';
                    $stmt = $conn->prepare($sql);
                    $stmt->execute([
                        ':date'    => $date,
                        ':title'   => $dbTitle,
                        ':content' => $content,
                        ':image'   => $dbImage,
                        ':link'    => $dbLink,
                        ':id'      => $id,
                    ]);
                    $message = "<div class='success'>Wpis zaktualizowany!</div>";
                } else {
                    $postHash = md5($content . microtime());
                    $sql      = 'INSERT INTO Anette_news (`post_hash`, `date`, `title`, `content`, `image`, `link`) VALUES (:post_hash, :date, :title, :content, :image, :link)';
                    $stmt     = $conn->prepare($sql);
                    $stmt->execute([
                        ':post_hash' => $postHash,
                        ':date'      => $date,
                        ':title'     => $dbTitle,
                        ':content'   => $content,
                        ':image'     => $dbImage,
                        ':link'      => $dbLink,
                    ]);
                    $message = "<div class='success'>Nowy wpis dodany!</div>";
                }
            }
        }
    } catch (PDOException $e) {
        error_log('Admin CMS - błąd zapisu: ' . $e->getMessage());
        $message = "<div class='error'>Wystąpił błąd podczas zapisu do bazy danych.</div>";
    }
}

// Pobranie listy wpisów
$newsList = [];
try {
    $stmt     = $conn->query('SELECT * FROM Anette_news ORDER BY `date` DESC, id DESC');
    $newsList = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Admin CMS - błąd odczytu: ' . $e->getMessage());
    $message = "<div class='error'>Nie można pobrać listy wpisów.</div>";
}

$isEditing = ($formData['id'] !== '');
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Panel Admina | Anette</title>
    <script src="admin.js?v=20261129_1" defer></script>
    <style>
        body { font-family: sans-serif; max-width: 1200px; margin: 0 auto; padding: 20px; background: #f9f9f9; }
        header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid #ddd; padding-bottom: 1rem; }
        h1 { margin: 0; font-size: 1.5rem; }
        .logout-form { display: inline; margin: 0; padding: 0; background: none; box-shadow: none; }
        .logout-btn { background: none; border: none; color: #d9534f; font-size: 0.9rem; cursor: pointer; text-decoration: underline; padding: 0; }
        .logout-btn:hover { color: #b52b27; background: none; }
        .user-info { font-size: 0.85rem; color: #666; margin-right: 1rem; }
        .container { display: grid; grid-template-columns: 1fr 350px; gap: 2rem; }
        @media (max-width: 800px) { .container { grid-template-columns: 1fr; } .list-panel { order: 2; } }

        form#newsForm { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); display: grid; gap: 1rem; }
        label { font-weight: bold; display: block; margin-bottom: 0.3rem; }
        input, textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        textarea { min-height: 150px; }
        button.primary { background: #28a745; color: white; border: none; padding: 12px; font-size: 1rem; cursor: pointer; border-radius: 4px; }
        button.primary:hover { background: #218838; }
        button.reset { background: #6c757d; color: white; border: none; padding: 12px; font-size: 1rem; cursor: pointer; border-radius: 4px; margin-top: 10px; }
        button.reset:hover { background: #5a6268; }
        button.delete { background: #dc3545; color: white; border: none; padding: 12px; font-size: 1rem; cursor: pointer; border-radius: 4px; margin-top: 20px; width: 100%; }
        button.delete:hover { background: #c82333; }

        .success { background: #d4edda; color: #155724; padding: 10px; border-radius: 4px; margin-bottom: 1rem; }
        .error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin-bottom: 1rem; }
        .hint { font-size: 0.85rem; color: #666; margin-top: -0.5rem; margin-bottom: 0.5rem; }

        .list-panel { background: white; padding: 1rem; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); max-height: 800px; overflow-y: auto; }
        .news-item { padding: 10px; border-bottom: 1px solid #eee; cursor: pointer; transition: background 0.2s; display: flex; gap: 10px; align-items: flex-start; }
        .news-item:hover { background: #f0f8ff; }
        .news-item img { width: 60px; height: 60px; object-fit: cover; border-radius: 4px; background: #f0f0f0; flex-shrink: 0; }
        .news-item div { flex: 1; min-width: 0; }
        .news-item small { color: #888; display: block; }
        .news-item strong { display: block; font-size: 0.95rem; }
    </style>
</head>
<body>
    <header>
        <div>
            <h1>Anette Beauty - Admin</h1>
        </div>
        <div>
            <span class="user-info"><?php echo htmlspecialchars($_SESSION['admin_email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
            <form method="post" class="logout-form">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <button type="submit" name="logout" value="1" class="logout-btn">Wyloguj się</button>
            </form>
        </div>
    </header>

    <?php echo $message; ?>

    <div class="container">
        <!-- FORMULARZ -->
        <div class="form-panel">
            <form method="post" id="newsForm">
                <h2 id="formTitle"><?php echo $isEditing ? 'Edytuj wpis (ID: ' . htmlspecialchars($formData['id'], ENT_QUOTES, 'UTF-8') . ')' : 'Dodaj nową aktualność'; ?></h2>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="id" id="id" value="<?php echo htmlspecialchars($formData['id'], ENT_QUOTES, 'UTF-8'); ?>">

                <div>
                    <label for="date">Data publikacji</label>
                    <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($formData['date'], ENT_QUOTES, 'UTF-8'); ?>" required>
                </div>

                <div>
                    <label for="title">Tytuł (opcjonalnie)</label>
                    <input type="text" id="title" name="title" maxlength="200" value="<?php echo htmlspecialchars($formData['title'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Np. Nowy zabieg w ofercie">
                </div>

                <div>
                    <label for="content">Treść</label>
                    <textarea id="content" name="content" required placeholder="Treść aktualności..."><?php echo htmlspecialchars($formData['content'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>

                <div>
                    <label for="image">Link do zdjęcia (URL)</label>
                    <input type="text" id="image" name="image" value="<?php echo htmlspecialchars($formData['image'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://...">
                    <p class="hint">Możesz wkleić link https:// (np. do zdjęcia na serwerze lub FB/Instagrama) albo zostawić puste.</p>
                </div>

                <div>
                    <label for="link">Link przycisku (opcjonalnie)</label>
                    <input type="text" id="link" name="link" value="<?php echo htmlspecialchars($formData['link'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Np. tel:123456789 lub https://...">
                    <p class="hint">Wpisz numer telefonu (np. 123456789) aby dodać przycisk "Zadzwoń".</p>
                </div>

                <button type="submit" class="primary" id="submitBtn"><?php echo $isEditing ? 'Zapisz zmiany' : 'Opublikuj'; ?></button>
                <button type="button" class="reset" id="resetBtn">Wyczyść / Nowy wpis</button>
            </form>

            <form method="post" id="deleteForm" style="<?php echo $isEditing ? 'display:block;' : 'display:none;'; ?> margin-top:0; padding:0; box-shadow:none; background:none;">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="delete_id" id="delete_id" value="<?php echo htmlspecialchars($formData['id'], ENT_QUOTES, 'UTF-8'); ?>">
                <button type="submit" class="delete">Usuń ten wpis</button>
            </form>
        </div>

        <!-- LISTA WPISÓW -->
        <div class="list-panel">
            <h3>Lista wpisów (kliknij aby edytować)</h3>
            <?php foreach ($newsList as $news): ?>
                <div class="news-item" data-news="<?php echo htmlspecialchars((string) json_encode($news, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>">
                    <?php if (!empty($news['image']) && admin_is_valid_image_url((string) $news['image'])): ?>
                        <img src="<?php echo htmlspecialchars((string) $news['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="">
                    <?php endif; ?>
                    <div>
                        <small><?php echo htmlspecialchars((string) ($news['date'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></small>
                        <strong><?php echo htmlspecialchars(!empty($news['title']) ? (string) $news['title'] : '(Bez tytułu)', ENT_QUOTES, 'UTF-8'); ?></strong>
                        <span style="font-size:0.8rem; color:#666;"><?php echo htmlspecialchars(mb_substr(strip_tags((string) ($news['content'] ?? '')), 0, 50), ENT_QUOTES, 'UTF-8') . '...'; ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <p style="text-align: center; margin-top: 2rem;">
        <a href="/" target="_blank" rel="noopener noreferrer">Wróć na stronę główną</a>
    </p>
</body>
</html>
