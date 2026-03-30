<?php
// ============================================================
//  config/app.php
//  Configuration generale de l'application
// ============================================================

return [
    'name'     => $_ENV['APP_NAME'] ?? 'Gestion Magasin',
    'url'      => rtrim($_ENV['APP_URL'] ?? 'https://mag.fatihi.site', '/'),
    'env'      => $_ENV['APP_ENV'] ?? 'production',
    'debug'    => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'timezone' => 'Africa/Casablanca',
];
