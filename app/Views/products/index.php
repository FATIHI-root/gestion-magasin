<div class="topbar fade-in">
  <div>
    <div class="page-title">Produits</div>
    <div class="page-subtitle">Catalogue complet — <?= count($products) ?> produit(s)</div>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <button
      type="button"
      class="btn btn-secondary"
      data-export-table="#productsTable"
      data-export-title="Catalogue produits"
      data-export-filters="#productsFilterForm"
      data-export-empty="Aucun produit a exporter avec les filtres actuels.">
      <i class="bi bi-file-earmark-pdf"></i> Export PDF
    </button>
    <?php if (hasRole('admin')): ?>
      <a href="<?= BASE_URL ?>/products/create" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Ajouter</a>
    <?php endif; ?>
  </div>
</div>

<div class="card mb-4 fade-in">
  <div class="card-body" style="padding:16px 24px">
    <form id="productsFilterForm" method="GET" onsubmit="return false;" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
      <div style="flex:1;min-width:180px">
        <label class="form-label">Recherche</label>
        <input type="text" name="search" id="productsSearchInput" class="form-control" placeholder="Nom du produit..." value="<?= htmlspecialchars($search ?? '') ?>">
      </div>
      <div style="min-width:160px">
        <label class="form-label">Categorie</label>
        <select name="category_id" id="productsCategoryFilter" class="form-select">
          <option value="0">Toutes</option>
          <?php foreach ($categories ?? [] as $c): ?>
            <option value="<?= $c->getId() ?>" <?= ($category_id ?? 0) == $c->getId() ? 'selected' : '' ?>><?= htmlspecialchars($c->getNom()) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="min-width:160px">
        <label class="form-label">Fournisseur</label>
        <select name="supplier_id" id="productsSupplierFilter" class="form-select">
          <option value="0">Tous</option>
          <?php foreach ($suppliers ?? [] as $s): ?>
            <option value="<?= $s->getId() ?>" <?= ($supplier_id ?? 0) == $s->getId() ? 'selected' : '' ?>><?= htmlspecialchars($s->getNom()) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="min-width:140px">
        <label class="form-label">Statut stock</label>
        <select name="stock_status" id="productsStockFilter" class="form-select">
          <option value="">Tous</option>
          <option value="ok" <?= ($stock_status ?? '') === 'ok' ? 'selected' : '' ?>>En stock</option>
          <option value="alerte" <?= ($stock_status ?? '') === 'alerte' ? 'selected' : '' ?>>Alerte</option>
          <option value="rupture" <?= ($stock_status ?? '') === 'rupture' ? 'selected' : '' ?>>Rupture</option>
        </select>
      </div>
      <button class="btn btn-primary" type="button"><i class="bi bi-search"></i> Filtrer</button>
      <button class="btn btn-secondary" type="button" id="productsResetFilter">Reset</button>
    </form>
  </div>
</div>

<div class="card fade-in">
  <div class="table-responsive">
    <table class="table" id="productsTable">
      <thead>
        <tr><th>#</th><th>Nom</th><th>Prix Vente</th><th>TVA</th><th>Stock</th><th>Statut</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($products as $p): ?>
        <tr data-category-id="<?= (int) $p->getCategoryId() ?>" data-supplier-id="<?= (int) $p->getSupplierId() ?>" data-stock-status="<?= $p->isEnRupture() ? 'rupture' : ($p->isSousSeuilAlerte() ? 'alerte' : 'ok') ?>" data-filter-text="<?= htmlspecialchars(strtolower($p->getNom() . ' #' . $p->getId()), ENT_QUOTES, 'UTF-8') ?>">
          <td style="color:var(--text-muted);font-size:12px">#<?= $p->getId() ?></td>
          <td style="font-weight:600"><?= htmlspecialchars($p->getNom()) ?></td>
          <td style="color:var(--amber);font-weight:600"><?= formatPrix($p->getPrixVente()) ?></td>
          <td><?= number_format($p->getTvaRate(), 2, ',', ' ') ?> %</td>
          <td><?= $p->getQuantiteStock() ?> unites</td>
          <td>
            <?php if ($p->isEnRupture()): ?>
              <span class="badge badge-danger"><i class="bi bi-x-circle"></i> Rupture</span>
            <?php elseif ($p->isSousSeuilAlerte()): ?>
              <span class="badge badge-warning"><i class="bi bi-exclamation-triangle"></i> Alerte</span>
            <?php else: ?>
              <span class="badge badge-success"><i class="bi bi-check-circle"></i> OK</span>
            <?php endif; ?>
          </td>
          <td>
            <div style="display:flex;gap:6px">
              <a href="<?= BASE_URL ?>/products/<?= $p->getId() ?>" class="btn btn-sm btn-info"><i class="bi bi-eye"></i></a>
              <?php if (hasRole('admin')): ?>
              <a href="<?= BASE_URL ?>/products/<?= $p->getId() ?>/edit" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
              <form method="POST" action="<?= BASE_URL ?>/products/<?= $p->getId() ?>/delete" style="display:inline">
                <?= Csrf::field() ?>
                <button class="btn btn-sm btn-danger" data-confirm="Supprimer ce produit ?"><i class="bi bi-trash"></i></button>
              </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($products)): ?>
        <tr><td colspan="7" class="empty-state"><i class="bi bi-inbox"></i><p>Aucun produit trouve.</p></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
