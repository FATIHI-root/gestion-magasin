<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars(storeSetting('store_name', "Gestion Magasin")) ?></title>
  <script>
    (function () {
      try {
        var theme = localStorage.getItem('app-theme');
        if (!theme) {
          theme = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        document.documentElement.setAttribute('data-theme', theme);
      } catch (e) {}
    })();
  </script>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
  <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
</head>
<body class="app-shell-body">
<?php
  $user = currentUser() ?? [];
  $storeSettings = storeSettings();
  $storeLogo = trim((string)($storeSettings['logo_path'] ?? ''));
  $storeName = trim((string)($storeSettings['store_name'] ?? 'Gestion Magasin')) ?: 'Gestion Magasin';
  $stockNotificationItems = [];
  $stockNotificationCount = 0;
  $stockRuptureCount = 0;
  $stockAlerteCount = 0;

  try {
      $productRepo = new ProductRepository();
      $rawAlerts = $productRepo->findSousSeuilAlerte();

      foreach ($rawAlerts as $product) {
          $status = $product->isEnRupture() ? 'rupture' : 'alerte';
          if ($status === 'rupture') {
              $stockRuptureCount++;
          } else {
              $stockAlerteCount++;
          }

          $stockNotificationItems[] = [
              'id' => $product->getId(),
              'nom' => $product->getNom(),
              'stock' => $product->getQuantiteStock(),
              'seuil' => $product->getSeuilAlerte(),
              'status' => $status,
              'url' => BASE_URL . '/products/' . $product->getId(),
          ];
      }

      usort($stockNotificationItems, function ($a, $b) {
          if ($a['status'] === $b['status']) {
              return $a['stock'] <=> $b['stock'];
          }
          return $a['status'] === 'rupture' ? -1 : 1;
      });

      $stockNotificationCount = count($stockNotificationItems);
  } catch (Throwable $e) {
      $stockNotificationItems = [];
      $stockNotificationCount = 0;
      $stockRuptureCount = 0;
      $stockAlerteCount = 0;
  }
?>
<div class="app-shell">
  <header class="app-header">
    <div class="app-header-start">
      <button class="app-menu-toggle" type="button" id="appMenuToggle" aria-label="Ouvrir le menu">
        <i class="bi bi-list"></i>
      </button>

      <a href="<?= BASE_URL ?>/" class="app-brand">
        <?php if ($storeLogo !== ''): ?>
          <span class="app-brand-mark app-brand-mark--image"><img src="<?= asset($storeLogo) ?>" alt="<?= htmlspecialchars($storeName) ?>"></span>
        <?php else: ?>
          <span class="app-brand-mark"><?= htmlspecialchars(mb_strtoupper(mb_substr($storeName, 0, 1))) ?></span>
        <?php endif; ?>
        <span class="app-brand-copy">
          <strong><?= htmlspecialchars($storeName) ?></strong>
          <small>Workspace</small>
        </span>
      </a>
    </div>

    <nav class="app-nav">
      <a href="<?= BASE_URL ?>/" class="nav-link <?= isActivePage('/') && !isActivePage('/products') && !isActivePage('/sales') && !isActivePage('/categories') && !isActivePage('/suppliers') && !isActivePage('/users') && !isActivePage('/settings') && !isActivePage('/reports') ? 'active' : '' ?>">
        <i class="bi bi-grid-1x2"></i><span>Dashboard</span>
      </a>
      <a href="<?= BASE_URL ?>/products" class="nav-link <?= isActivePage('/products') ? 'active' : '' ?>">
        <i class="bi bi-box-seam"></i><span>Produits</span>
      </a>
      <?php if (hasAnyRole(['vendeur','admin'])): ?>
      <a href="<?= BASE_URL ?>/sales" class="nav-link <?= isActivePage('/sales') && !isActivePage('/quotes') ? 'active' : '' ?>">
        <i class="bi bi-receipt"></i><span>Ventes</span>
      </a>
      <a href="<?= BASE_URL ?>/quotes" class="nav-link <?= isActivePage('/quotes') ? 'active' : '' ?>">
        <i class="bi bi-file-earmark-text"></i><span>Devis</span>
      </a>
      <?php endif; ?>
      <?php if (hasRole('admin')): ?>
      <a href="<?= BASE_URL ?>/categories" class="nav-link <?= isActivePage('/categories') ? 'active' : '' ?>">
        <i class="bi bi-tags"></i><span>Categories</span>
      </a>
      <a href="<?= BASE_URL ?>/suppliers" class="nav-link <?= isActivePage('/suppliers') ? 'active' : '' ?>">
        <i class="bi bi-truck"></i><span>Fournisseurs</span>
      </a>
      <a href="<?= BASE_URL ?>/reports" class="nav-link <?= isActivePage('/reports') ? 'active' : '' ?>">
        <i class="bi bi-bar-chart-line"></i><span>Rapports</span>
      </a>
      <?php endif; ?>
    </nav>

    <div class="app-header-end">
      <?php if (hasRole('admin')): ?>
      <div class="nav-dropdown header-admin-dropdown <?= (isActivePage('/users') || isActivePage('/settings')) ? 'open' : '' ?>">
        <button type="button" class="nav-link nav-dropdown-toggle nav-link-admin <?= (isActivePage('/users') || isActivePage('/settings')) ? 'active' : '' ?>" aria-expanded="<?= (isActivePage('/users') || isActivePage('/settings')) ? 'true' : 'false' ?>">
          <i class="bi bi-shield-lock"></i><span>Admin</span>
          <i class="bi bi-chevron-down nav-dropdown-caret"></i>
        </button>
        <div class="nav-dropdown-menu nav-dropdown-menu-admin">
          <a href="<?= BASE_URL ?>/users" class="nav-link nav-dropdown-link <?= isActivePage('/users') ? 'active' : '' ?>">
            <i class="bi bi-people"></i><span>Utilisateurs</span>
          </a>
          <a href="<?= BASE_URL ?>/settings" class="nav-link nav-dropdown-link <?= isActivePage('/settings') ? 'active' : '' ?>">
            <i class="bi bi-shop"></i><span>Gestion magasin</span>
          </a>
        </div>
      </div>
      <?php endif; ?>
      <div class="notification-center" data-notification-center>
        <button type="button" class="notification-toggle" id="notificationToggle" aria-label="Ouvrir les notifications" aria-expanded="false">
          <i class="bi bi-bell"></i>
          <?php if ($stockNotificationCount > 0): ?>
            <span class="notification-badge"><?= $stockNotificationCount > 99 ? '99+' : $stockNotificationCount ?></span>
          <?php endif; ?>
        </button>

        <div class="notification-panel" id="notificationPanel" hidden aria-hidden="true">
          <div class="notification-panel-header">
            <div>
              <strong>Notifications</strong>
              <small><?= $stockNotificationCount > 0 ? $stockNotificationCount . ' alerte(s) stock' : 'Aucune alerte en cours' ?></small>
            </div>
            <div class="notification-panel-actions">
              <?php if ($stockNotificationCount > 0): ?>
                <a href="<?= BASE_URL ?>/reports/stock" class="notification-panel-link">Voir tout</a>
              <?php endif; ?>
              <button type="button" class="notification-panel-close" id="notificationPanelClose" aria-label="Fermer les notifications">
                <i class="bi bi-x-lg"></i>
              </button>
            </div>
          </div>

          <?php if ($stockNotificationCount > 0): ?>
            <div class="notification-summary-row">
              <div class="notification-summary-card danger">
                <span><?= $stockRuptureCount ?></span>
                <small>Rupture</small>
              </div>
              <div class="notification-summary-card warning">
                <span><?= $stockAlerteCount ?></span>
                <small>Sous seuil</small>
              </div>
            </div>

            <div class="notification-list">
              <?php foreach (array_slice($stockNotificationItems, 0, 6) as $item): ?>
                <a class="notification-item" href="<?= htmlspecialchars($item['url']) ?>">
                  <span class="notification-item-icon <?= $item['status'] === 'rupture' ? 'danger' : 'warning' ?>">
                    <i class="bi <?= $item['status'] === 'rupture' ? 'bi-x-octagon-fill' : 'bi-exclamation-triangle-fill' ?>"></i>
                  </span>
                  <span class="notification-item-content">
                    <strong><?= htmlspecialchars($item['nom']) ?></strong>
                    <small>
                      <?= $item['status'] === 'rupture' ? 'Rupture de stock' : 'Stock proche de la rupture' ?>
                      — stock <?= (int)$item['stock'] ?> / seuil <?= (int)$item['seuil'] ?>
                    </small>
                  </span>
                </a>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="notification-empty-state">
              <i class="bi bi-check2-circle"></i>
              <p>Aucun produit sous seuil actuellement.</p>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <button type="button" class="theme-toggle" data-theme-toggle aria-label="Activer le mode sombre">
        <i class="bi bi-moon-stars-fill theme-icon-dark"></i>
        <i class="bi bi-sun-fill theme-icon-light"></i>
      </button>
      <div class="user-chip">
        <span class="user-chip-avatar"><?= strtoupper(substr($user['prenom'] ?? 'U', 0, 1)) ?></span>
        <span class="user-chip-meta">
          <strong><?= htmlspecialchars(trim(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? ''))) ?></strong>
          <small><?= htmlspecialchars($user['role'] ?? '') ?></small>
        </span>
      </div>
      <a href="<?= BASE_URL ?>/logout" class="logout-link" title="Deconnexion">
        <i class="bi bi-box-arrow-right"></i>
      </a>
    </div>
  </header>

  <div class="mobile-nav" id="mobileNav">
    <div class="mobile-nav-header">
      <span>Navigation</span>
      <button type="button" class="mobile-nav-close" id="mobileNavClose" aria-label="Fermer le menu">
        <i class="bi bi-x-lg"></i>
      </button>
    </div>
    <div class="mobile-nav-links">
      <a href="<?= BASE_URL ?>/" class="nav-link <?= isActivePage('/') && !isActivePage('/products') && !isActivePage('/sales') && !isActivePage('/categories') && !isActivePage('/suppliers') && !isActivePage('/users') && !isActivePage('/settings') && !isActivePage('/reports') ? 'active' : '' ?>"><i class="bi bi-grid-1x2"></i><span>Dashboard</span></a>
      <a href="<?= BASE_URL ?>/products" class="nav-link <?= isActivePage('/products') ? 'active' : '' ?>"><i class="bi bi-box-seam"></i><span>Produits</span></a>
      <?php if (hasAnyRole(['vendeur','admin'])): ?><a href="<?= BASE_URL ?>/sales" class="nav-link <?= isActivePage('/sales') && !isActivePage('/quotes') ? 'active' : '' ?>"><i class="bi bi-receipt"></i><span>Ventes</span></a><a href="<?= BASE_URL ?>/quotes" class="nav-link <?= isActivePage('/quotes') ? 'active' : '' ?>"><i class="bi bi-file-earmark-text"></i><span>Devis</span></a><?php endif; ?>
      <?php if (hasRole('admin')): ?>
      <a href="<?= BASE_URL ?>/categories" class="nav-link <?= isActivePage('/categories') ? 'active' : '' ?>"><i class="bi bi-tags"></i><span>Categories</span></a>
      <a href="<?= BASE_URL ?>/suppliers" class="nav-link <?= isActivePage('/suppliers') ? 'active' : '' ?>"><i class="bi bi-truck"></i><span>Fournisseurs</span></a>
      <a href="<?= BASE_URL ?>/reports" class="nav-link <?= isActivePage('/reports') ? 'active' : '' ?>"><i class="bi bi-bar-chart-line"></i><span>Rapports</span></a>
      <div class="mobile-nav-group">
        <div class="mobile-nav-group-title"><i class="bi bi-shield-lock"></i><span>Admin</span></div>
        <a href="<?= BASE_URL ?>/users" class="nav-link nav-link-sub <?= isActivePage('/users') ? 'active' : '' ?>"><i class="bi bi-people"></i><span>Utilisateurs</span></a>
        <a href="<?= BASE_URL ?>/settings" class="nav-link nav-link-sub <?= isActivePage('/settings') ? 'active' : '' ?>"><i class="bi bi-shop"></i><span>Gestion magasin</span></a>
      </div>
      <?php endif; ?>
      <a href="<?= BASE_URL ?>/reports/stock" class="nav-link"><i class="bi bi-bell"></i><span>Notifications stock</span></a>
      <a href="<?= BASE_URL ?>/logout" class="nav-link"><i class="bi bi-box-arrow-right"></i><span>Deconnexion</span></a>
    </div>
  </div>
  <div class="mobile-nav-backdrop" id="mobileNavBackdrop"></div>

  <main class="main-content">
    <div class="content-shell">
      <?php include ROOT . '/app/Views/partials/alert.php'; ?>
      <?= $content ?? '' ?>
    </div>
  </main>
</div>

<script id="stockNotificationsData" type="application/json"><?= json_encode([
  'count' => $stockNotificationCount,
  'ruptures' => $stockRuptureCount,
  'alertes' => $stockAlerteCount,
  'items' => $stockNotificationItems,
  'reportUrl' => BASE_URL . '/reports/stock'
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script>
<script>
  document.addEventListener('click', function (event) {
    var toggles = document.querySelectorAll('.nav-dropdown-toggle');
    toggles.forEach(function (toggle) {
      var dropdown = toggle.closest('.nav-dropdown');
      if (!dropdown) return;
      if (toggle.contains(event.target)) {
        var isOpen = dropdown.classList.toggle('open');
        toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      } else if (!dropdown.contains(event.target)) {
        dropdown.classList.remove('open');
        toggle.setAttribute('aria-expanded', 'false');
      }
    });
  });
</script>
<script src="<?= asset('assets/js/app.js') ?>"></script>
</body>
</html>
