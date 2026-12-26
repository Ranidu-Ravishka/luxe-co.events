<?php

error_reporting(E_ALL);
ini_set('display_errors', '0');

function app_env(string $name, ?string $default = null): ?string
{
    $value = getenv($name);
    return $value === false ? $default : $value;
}

function app_is_production(): bool
{
    return app_env('APP_ENV', 'local') === 'production';
}

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    if (app_is_production()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

$host = app_env('DB_HOST', '127.0.0.1');
$dbname = app_env('DB_DATABASE', 'wedding_planning');
$username = app_env('DB_USERNAME', 'root');
$password = app_env('DB_PASSWORD', '');
$port = (int) app_env('DB_PORT', '3306');
$sslCa = app_env('DB_SSL_CA');
$configuredAppUrl = app_env('APP_URL');
$configuredAppUrlParts = $configuredAppUrl !== null ? parse_url($configuredAppUrl) : false;

if (app_is_production() && (
    $host === '127.0.0.1'
    || $host === 'localhost'
    || $username === 'root'
    || $password === ''
    || $configuredAppUrl === null
    || $configuredAppUrl === ''
    || $configuredAppUrlParts === false
    || !isset($configuredAppUrlParts['host'], $configuredAppUrlParts['scheme'])
    || strtolower($configuredAppUrlParts['scheme']) !== 'https'
    || isset($configuredAppUrlParts['user'])
    || isset($configuredAppUrlParts['pass'])
    || isset($configuredAppUrlParts['query'])
    || isset($configuredAppUrlParts['fragment'])
)) {
    error_log('Application configuration error: production database settings are incomplete.');
    http_response_code(503);
    exit('Service temporarily unavailable.');
}

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = mysqli_init();
    if ($conn === false) {
        throw new RuntimeException('Could not initialize the database connection.');
    }

    if ($sslCa !== null && $sslCa !== '') {
        $conn->options(MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, true);
        $conn->ssl_set(null, null, $sslCa, null, null);
    }

    $conn->real_connect(
        $host,
        $username,
        $password,
        $dbname,
        $port,
        null,
        $sslCa !== null && $sslCa !== '' ? MYSQLI_CLIENT_SSL : 0
    );
    $conn->set_charset('utf8mb4');
} catch (Throwable $e) {
    error_log('Application database connection failed: ' . $e->getMessage());
    http_response_code(503);
    exit('Service temporarily unavailable.');
}

if (PHP_SAPI === 'cli') {
    $_SESSION = [];
} elseif (session_status() === PHP_SESSION_NONE) {
    $sessionDriver = app_env('SESSION_DRIVER', app_is_production() ? 'database' : 'file');
    if (!in_array($sessionDriver, ['file', 'database'], true)
        || (app_is_production() && $sessionDriver !== 'database')) {
        error_log('Application configuration error: production sessions require the database driver.');
        http_response_code(503);
        exit('Service temporarily unavailable.');
    }

    if ($sessionDriver === 'database') {
        try {
            $conn->query('SELECT session_id FROM app_sessions WHERE 1 = 0');
            require_once __DIR__ . '/MysqliSessionHandler.php';
            session_set_save_handler(new MysqliSessionHandler($conn, 1800), true);
        } catch (Throwable $e) {
            error_log('Application database session storage is not ready.');
            http_response_code(503);
            exit('Service temporarily unavailable.');
        }
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => app_is_production()
            || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    $now = time();
    if (isset($_SESSION['last_activity']) && $now - (int) $_SESSION['last_activity'] > 1800) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last_activity'] = $now;
}

function app_base_url(): string
{
    $configuredUrl = app_env('APP_URL');
    if ($configuredUrl !== null && $configuredUrl !== '') {
        $parts = parse_url($configuredUrl);
        if (
            $parts === false
            || !isset($parts['scheme'], $parts['host'])
            || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
        ) {
            throw new RuntimeException('APP_URL must be an absolute HTTP or HTTPS URL.');
        }
        return rtrim($configuredUrl, '/');
    }

    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    if (!preg_match('/\A[a-z0-9.\-:\[\]]+\z/i', $host)) {
        $host = 'localhost';
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $isHttps ? 'https://' : 'http://';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));

    if ($scriptDir === '/' || $scriptDir === '\\') {
        $scriptDir = '';
    }
    $scriptDir = preg_replace('#/(?:includes|pages|admin)$#', '', $scriptDir);

    return $scheme . $host . rtrim($scriptDir, '/');
}

function site_url($path = ''): string
{
    $base = rtrim(app_base_url(), '/');
    $fragment = '';
    $query = '';

    if (strpos($path, '#') !== false) {
        [$path, $fragment] = explode('#', $path, 2);
        $fragment = '#' . $fragment;
    }

    if (strpos($path, '?') !== false) {
        [$path, $query] = explode('?', $path, 2);
        $query = '?' . $query;
    }

    $path = '/' . ltrim((string) $path, '/');
    $normalized = preg_replace('#/+#', '/', str_replace('\\', '/', $path));
    $segments = array_values(array_filter(explode('/', $normalized), static fn($segment) => $segment !== ''));
    $encoded = implode('/', array_map('rawurlencode', $segments));

    return $base . '/' . $encoded . $query . $fragment;
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

function isAdmin(): bool
{
    return isset($_SESSION['admin']['is_logged_in'])
        && $_SESSION['admin']['is_logged_in'] === true;
}

function getCurrentUser()
{
    global $conn;
    if (!isLoggedIn()) {
        return null;
    }

    $stmt = $conn->prepare('SELECT id, username, email, full_name, role FROM users WHERE id = ?');
    $stmt->bind_param('i', $_SESSION['user_id']);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function getCurrentAdmin()
{
    return $_SESSION['admin'] ?? null;
}

function sanitize($input)
{
    global $conn;
    return mysqli_real_escape_string($conn, trim((string) $input));
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8')
        . '">';
}

function require_csrf_token(): void
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($token) || !isset($_SESSION['csrf_token'])
        || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Invalid request token. Please refresh and try again.');
    }
}

function auth_rate_limit_key(string $scope, string $identifier): string
{
    return hash('sha256', strtolower(trim($scope) . "\0" . strtolower(trim($identifier))));
}

function auth_is_rate_limited(string $scope, string $identifier): bool
{
    global $conn;
    $key = auth_rate_limit_key($scope, $identifier);
    $stmt = $conn->prepare(
        'SELECT locked_until FROM auth_rate_limits
         WHERE identifier_hash = ? AND locked_until > CURRENT_TIMESTAMP LIMIT 1'
    );
    $stmt->bind_param('s', $key);
    $stmt->execute();
    $locked = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $locked;
}

function auth_record_failed_attempt(string $scope, string $identifier): void
{
    global $conn;
    $key = auth_rate_limit_key($scope, $identifier);
    $stmt = $conn->prepare(
        'INSERT INTO auth_rate_limits (identifier_hash, attempts, window_started_at, locked_until)
         VALUES (?, 1, CURRENT_TIMESTAMP, NULL)
         ON DUPLICATE KEY UPDATE
            locked_until = CASE
                WHEN window_started_at < DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 15 MINUTE) THEN NULL
                WHEN attempts + 1 >= 10 THEN DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 15 MINUTE)
                ELSE locked_until
            END,
            attempts = CASE
                WHEN window_started_at < DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 15 MINUTE) THEN 1
                ELSE attempts + 1
            END,
            window_started_at = CASE
                WHEN window_started_at < DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 15 MINUTE) THEN CURRENT_TIMESTAMP
                ELSE window_started_at
            END'
    );
    $stmt->bind_param('s', $key);
    $stmt->execute();
    $stmt->close();
    $conn->query(
        'DELETE FROM auth_rate_limits
         WHERE window_started_at < DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 1 DAY) LIMIT 100'
    );
}

function auth_clear_rate_limit(string $scope, string $identifier): void
{
    global $conn;
    $key = auth_rate_limit_key($scope, $identifier);
    $stmt = $conn->prepare('DELETE FROM auth_rate_limits WHERE identifier_hash = ?');
    $stmt->bind_param('s', $key);
    $stmt->execute();
    $stmt->close();
}

function requireAdmin(): void
{
    if (!isAdmin()) {
        header('Location: ' . site_url('admin/login.php'));
        exit();
    }
}

function logPayPalError($message, $data = []): void
{
    $safeMessage = preg_replace('/[\r\n]+/', ' ', (string) $message);
    error_log('[paypal] ' . $safeMessage);
}
