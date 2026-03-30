<?php

// ============================================================
// Chargement Environnement (.env)
// ============================================================

function loadEnv(string $path): void
{
    if (!file_exists($path)) return;
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        if (strpos($line, '=') === false) continue;
        [$key, $value] = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($value, " \"'");
    }
}

// ============================================================
// Securite — Nettoyage XSS
// ============================================================

function clean(string $value): string
{
    // Ne pas encoder ici : les vues font htmlspecialchars() à l'affichage.
    // Encoder à l'entrée ET à la sortie provoque un double-encodage (&amp;amp;).
    return strip_tags(trim($value));
}

function isValidEmail(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function isValidLength(string $value, int $min = 2, int $max = 255): bool
{
    $len = mb_strlen(trim($value));
    return $len >= $min && $len <= $max;
}

// ============================================================
// Mots de passe — bcrypt
// ============================================================

function hashPassword(string $password): string
{
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

function verifyPassword(string $password, string $hash): bool
{
    return password_verify($password, $hash);
}

function isValidPassword(string $password): bool
{
    return mb_strlen($password) >= 8;
}

// ============================================================
// Formatage
// ============================================================

function formatPrix(float $prix): string
{
    return number_format($prix, 2, ',', ' ') . ' MAD';
}

function formatDate(string $date): string
{
    if (empty($date)) return '—';
    return date('d/m/Y à H:i', strtotime($date));
}

function truncate(string $text, int $max = 60): string
{
    return mb_strlen($text) > $max ? mb_substr($text, 0, $max) . '…' : $text;
}



// ============================================================
// Parametres du magasin (BDD + fallback .env)
// ============================================================

function storeSettings(bool $forceReload = false): array
{
    static $cache = null;

    if ($cache !== null && !$forceReload) {
        return $cache;
    }

    $fallback = [
        'store_name' => $_ENV['APP_NAME'] ?? 'Gestion Magasin',
        'store_tagline' => $_ENV['STORE_TAGLINE'] ?? 'Workspace',
        'company_name' => $_ENV['COMPANY_NAME'] ?? ($_ENV['APP_NAME'] ?? 'Gestion Magasin'),
        'company_legal_form' => $_ENV['COMPANY_LEGAL_FORM'] ?? '',
        'company_address' => $_ENV['COMPANY_ADDRESS'] ?? '',
        'company_city' => $_ENV['COMPANY_CITY'] ?? 'Maroc',
        'company_phone' => $_ENV['COMPANY_PHONE'] ?? '',
        'company_email' => $_ENV['COMPANY_EMAIL'] ?? '',
        'company_ice' => $_ENV['COMPANY_ICE'] ?? '',
        'company_if' => $_ENV['COMPANY_IF'] ?? '',
        'company_rc' => $_ENV['COMPANY_RC'] ?? '',
        'company_patente' => $_ENV['COMPANY_PATENTE'] ?? '',
        'company_cnss' => $_ENV['COMPANY_CNSS'] ?? '',
        'company_capital' => $_ENV['COMPANY_CAPITAL'] ?? '',
        'company_bank' => $_ENV['COMPANY_BANK'] ?? '',
        'company_rib' => $_ENV['COMPANY_RIB'] ?? '',
        'logo_path' => $_ENV['COMPANY_LOGO'] ?? '',
    ];

    try {
        $repo = new StoreSettingsRepository();
        $row = $repo->getSettings();
        if (is_array($row) && $row) {
            $cache = array_merge($fallback, $row);
            return $cache;
        }
    } catch (Throwable $e) {
    }

    $cache = $fallback;
    return $cache;
}

function storeSetting(string $key, mixed $default = null): mixed
{
    $settings = storeSettings();
    return $settings[$key] ?? $default;
}

// ============================================================
// Session et Authentification
// ============================================================

function isConnected(): bool   { return Session::has('user'); }
function currentUser(): ?array { return Session::get('user'); }

function hasRole(string $role): bool
{
    $user = Session::get('user');
    return $user && $user['role'] === $role;
}

function hasAnyRole(array $roles): bool
{
    $user = Session::get('user');
    return $user && in_array($user['role'], $roles);
}

function requireAuth(): void
{
    if (!isConnected()) {
        Response::redirect('/login');
    }
}

function requireRole(string $role): void
{
    requireAuth();
    if (!hasRole($role)) {
        Logger::accessDenied($_SERVER['REQUEST_URI'] ?? '/');
        http_response_code(403);
        View::simple('errors/403');
        exit();
    }
}

function requireAnyRole(array $roles): void
{
    requireAuth();
    if (!hasAnyRole($roles)) {
        Logger::accessDenied($_SERVER['REQUEST_URI'] ?? '/');
        http_response_code(403);
        View::simple('errors/403');
        exit();
    }
}

// ============================================================
// CSRF
// ============================================================

function csrfToken(): string
{
    if (!Session::has('csrf_token')) {
        Session::set('csrf_token', bin2hex(random_bytes(32)));
    }
    return Session::get('csrf_token');
}

function verifyCsrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals(Session::get('csrf_token') ?? '', $token)) {
        Logger::csrfFailed();
        http_response_code(403);
        die('Token CSRF invalide.');
    }
}

// ============================================================
// Navigation
// ============================================================

function isActivePage(string $path): bool
{
    $current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $base = parse_url(BASE_URL, PHP_URL_PATH);
    if ($base && str_starts_with($current, $base)) {
        $current = substr($current, strlen($base));
    }
    $current = '/' . ltrim($current, '/');
    if ($path === '/') return $current === '/';
    return str_starts_with($current, $path);
}

// ============================================================
// Assets
// ============================================================

function asset(string $path): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

// ============================================================
// Logging (raccourcis retro-compatibles)
// ============================================================

function logInfo(string $message): void  { Logger::info('APP', $message); }
function logError(string $message): void { Logger::error('APP', $message); }
function logWarn(string $message): void  { Logger::warning('APP', $message); }


function storeName(): string
{
    return trim((string)(storeSetting('store_name', $_ENV['APP_NAME'] ?? 'Gestion Magasin'))) ?: 'Gestion Magasin';
}

function storeTagline(): string
{
    return trim((string)(storeSetting('store_tagline', $_ENV['STORE_TAGLINE'] ?? 'Workspace'))) ?: 'Workspace';
}

function storeLogoUrl(): string
{
    $path = trim((string)storeSetting('logo_path', $_ENV['COMPANY_LOGO'] ?? ''));
    return $path !== '' ? asset($path) : '';
}

function companyProfile(): array
{
    return [
        'name' => trim((string)storeSetting('company_name', $_ENV['COMPANY_NAME'] ?? storeName())) ?: storeName(),
        'legal_form' => trim((string)storeSetting('company_legal_form', $_ENV['COMPANY_LEGAL_FORM'] ?? '')),
        'address' => trim((string)storeSetting('company_address', $_ENV['COMPANY_ADDRESS'] ?? '')),
        'city' => trim((string)storeSetting('company_city', $_ENV['COMPANY_CITY'] ?? 'Maroc')) ?: 'Maroc',
        'phone' => trim((string)storeSetting('company_phone', $_ENV['COMPANY_PHONE'] ?? '')),
        'email' => trim((string)storeSetting('company_email', $_ENV['COMPANY_EMAIL'] ?? '')),
        'ice' => trim((string)storeSetting('company_ice', $_ENV['COMPANY_ICE'] ?? '')),
        'if' => trim((string)storeSetting('company_if', $_ENV['COMPANY_IF'] ?? '')),
        'rc' => trim((string)storeSetting('company_rc', $_ENV['COMPANY_RC'] ?? '')),
        'patente' => trim((string)storeSetting('company_patente', $_ENV['COMPANY_PATENTE'] ?? '')),
        'cnss' => trim((string)storeSetting('company_cnss', $_ENV['COMPANY_CNSS'] ?? '')),
        'capital' => trim((string)storeSetting('company_capital', $_ENV['COMPANY_CAPITAL'] ?? '')),
        'bank' => trim((string)storeSetting('company_bank', $_ENV['COMPANY_BANK'] ?? '')),
        'rib' => trim((string)storeSetting('company_rib', $_ENV['COMPANY_RIB'] ?? '')),
    ];
}
