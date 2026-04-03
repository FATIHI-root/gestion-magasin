<?php

define('ROOT', dirname(__DIR__));


$vendorAutoload = ROOT . '/vendor/autoload.php';
if (file_exists($vendorAutoload)) {
    require_once $vendorAutoload;
}

// Helpers charges en premier pour lire .env avant de figer l'URL de base.
require_once ROOT . '/app/Core/Helpers.php';
loadEnv(ROOT . '/.env');

$baseUrl = rtrim($_ENV['APP_URL'] ?? '', '/');
if ($baseUrl === '') {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $scriptDir = rtrim($scriptDir, '/');
    $baseUrl = $scheme . '://' . $host . ($scriptDir ?: '');
}
define('BASE_URL', $baseUrl);

// ── En-têtes de sécurité HTTP ────────────────────────────────────────────
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

// ── Session ──────────────────────────────────────────────────────────────
session_start();

// Expiration de session après 30 minutes d'inactivité
$sessionLifetime = 1800;
if (isset($_SESSION['_last_activity']) && (time() - (int)$_SESSION['_last_activity']) > $sessionLifetime) {
    session_unset();
    session_destroy();
    session_start();
    // Régénérer un nouvel ID propre après destruction
    session_regenerate_id(true);
}
$_SESSION['_last_activity'] = time();

// ============================================================
//  Autoloader PSR-4 simplifie
// ============================================================
spl_autoload_register(function (string $class) {
    $dirs = [
        ROOT . '/app/Core/',
        ROOT . '/app/Models/',
        ROOT . '/app/Controllers/',
        ROOT . '/app/Services/',
        ROOT . '/app/Repositories/',
        ROOT . '/app/Middleware/',
        ROOT . '/app/Exceptions/',
    ];
    foreach ($dirs as $dir) {
        $file = $dir . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// ============================================================
//  Handlers globaux — toutes les erreurs → storage/logs
// ============================================================

// 1. Exceptions non catchées
set_exception_handler(function (Throwable $e): void {
    Logger::exception($e);
    http_response_code(500);
    if (class_exists('View') && file_exists(ROOT . '/app/Views/errors/500.php')) {
        View::simple('errors/500');
    } else {
        echo 'Une erreur interne est survenue.';
    }
    exit();
});

// 2. Erreurs PHP (warnings, notices, etc.)
set_error_handler(function (int $errno, string $errstr, string $errfile, int $errline): bool {
    if (!($errno & error_reporting())) {
        return false; // Respecter le @ (suppression d'erreur)
    }
    $levelMap = [
        E_WARNING           => 'WARN',
        E_NOTICE            => 'INFO',
        E_USER_ERROR        => 'ERROR',
        E_USER_WARNING      => 'WARN',
        E_USER_NOTICE       => 'INFO',
        E_DEPRECATED        => 'INFO',
        E_USER_DEPRECATED   => 'INFO',
    ];
    $level  = $levelMap[$errno] ?? 'ERROR';
    $method = 'error';
    if ($level === 'WARN')  $method = 'warning';
    if ($level === 'INFO')  $method = 'info';
    Logger::$method('PHP_ERROR', $errstr, ['file' => $errfile, 'line' => $errline, 'code' => $errno]);
    return false; // Laisser PHP gérer aussi (error_log natif)
});

// 3. Erreurs fatales (Fatal error, Parse error) — détectées à l'arrêt du script
register_shutdown_function(function (): void {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        Logger::error('PHP_FATAL', $err['message'], ['file' => $err['file'], 'line' => $err['line']]);
    }
});

// ============================================================
//  Demarrage
// ============================================================
$app    = new App();
$router = $app->getRouter();

// Auth
$router->get('/login',  'AuthController', 'showLogin');
$router->post('/login', 'AuthController', 'login');
$router->get('/logout', 'AuthController', 'logout');

// Mot de passe oublié
$router->get('/forgot-password',          'PasswordResetController', 'showForgotForm');
$router->post('/forgot-password',         'PasswordResetController', 'sendResetLink');
$router->get('/reset-password/:token',    'PasswordResetController', 'showResetForm');
$router->post('/reset-password',          'PasswordResetController', 'updatePassword');

// Dashboard
$router->get('/',     'HomeController', 'index');
$router->get('/home', 'HomeController', 'index');

// Produits
$router->get('/products',              'ProductController', 'index');
$router->get('/products/create',       'ProductController', 'create');
$router->post('/products/store',       'ProductController', 'store');
$router->get('/products/:id',          'ProductController', 'show');
$router->get('/products/:id/edit',     'ProductController', 'edit');
$router->post('/products/:id/update',  'ProductController', 'update');
$router->post('/products/:id/delete',  'ProductController', 'delete');

// Categories
$router->get('/categories',              'CategoryController', 'index');
$router->get('/categories/create',       'CategoryController', 'create');
$router->post('/categories/store',       'CategoryController', 'store');
$router->post('/categories/:id/delete',  'CategoryController', 'delete');

// Fournisseurs
$router->get('/suppliers',              'SupplierController', 'index');
$router->get('/suppliers/create',       'SupplierController', 'create');
$router->post('/suppliers/store',       'SupplierController', 'store');
$router->get('/suppliers/:id',          'SupplierController', 'show');
$router->get('/suppliers/:id/edit',     'SupplierController', 'edit');
$router->post('/suppliers/:id/update',  'SupplierController', 'update');
$router->post('/suppliers/:id/delete',  'SupplierController', 'delete');

// API
$router->get('/api/entreprises/search', 'SaleController', 'searchEntreprises');

// Ventes
$router->get('/sales',                  'SaleController', 'index');
$router->get('/sales/create',           'SaleController', 'create');
$router->post('/sales/panier',          'SaleController', 'ajouterPanier');
$router->post('/sales/panier/retirer',  'SaleController', 'retirerPanier');
$router->post('/sales/panier/vider',    'SaleController', 'viderPanier');
$router->post('/sales/draft/client',    'SaleController', 'saveDraftClient');
$router->post('/sales/valider',         'SaleController', 'valider');
$router->get('/sales/:id',              'SaleController', 'show');
$router->get('/sales/:id/invoice',        'SaleController', 'invoice');
$router->get('/sales/:id/delivery-note',          'SaleController', 'deliveryNote');
$router->post('/sales/:id/bon-commande/upload',   'SaleController', 'uploadBonCommande');
$router->get('/sales/:id/bon-commande/download',  'SaleController', 'downloadBonCommande');
$router->post('/sales/:id/bon-commande/delete',   'SaleController', 'deleteBonCommande');
$router->post('/sales/:id/cancel',                'SaleController', 'cancel');
$router->post('/sales/:id/refund',      'SaleController', 'refund');

// Devis
$router->get('/quotes',                   'QuoteController', 'index');
$router->get('/quotes/create',            'QuoteController', 'create');
$router->post('/quotes/panier',           'QuoteController', 'ajouterPanier');
$router->post('/quotes/panier/retirer',   'QuoteController', 'retirerPanier');
$router->post('/quotes/panier/vider',     'QuoteController', 'viderPanier');
$router->post('/quotes/valider',          'QuoteController', 'valider');
$router->get('/quotes/:id',              'QuoteController', 'show');
$router->get('/quotes/:id/pdf',          'QuoteController', 'pdf');
$router->post('/quotes/:id/cancel',      'QuoteController', 'cancel');
$router->post('/quotes/:id/convert',     'QuoteController', 'convertToSale');

// Utilisateurs
$router->get('/users',              'UserController', 'index');
$router->get('/users/create',       'UserController', 'create');
$router->post('/users/store',       'UserController', 'store');
$router->get('/users/:id/edit',     'UserController', 'edit');
$router->post('/users/:id/update',  'UserController', 'update');
$router->post('/users/:id/toggle',  'UserController', 'toggle');
$router->post('/users/:id/delete',  'UserController', 'delete');

// Parametres magasin
$router->get('/settings', 'SettingsController', 'index');
$router->post('/settings/update', 'SettingsController', 'update');


// Rapports
$router->get('/reports',         'ReportController', 'index');
$router->get('/reports/stock',   'ReportController', 'stockAlerts');
$router->get('/reports/history', 'ReportController', 'salesHistory');

$app->run();
