<?php
// ============================================================
//  config/roles.php
//  Permissions par rôle
// ============================================================

return [
    'admin' => [
        'users.index', 'users.create', 'users.edit', 'users.delete',
        'products.index', 'products.create', 'products.edit', 'products.delete',
        'categories.index', 'categories.create', 'categories.delete',
        'suppliers.index', 'suppliers.create', 'suppliers.edit', 'suppliers.delete',
        'sales.index', 'sales.show',
        'reports.index', 'reports.stock', 'reports.history',
    ],
    'vendeur' => [
        'sales.index', 'sales.create', 'sales.show', 'sales.invoice',
        'products.index', 'products.show',
    ],
    'fournisseur' => [
        'products.index', 'products.show',
        'suppliers.show',
    ],
];
