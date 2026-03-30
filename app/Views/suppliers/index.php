<div class="topbar fade-in">
  <div>
    <div class="page-title">Fournisseurs</div>
    <div class="page-subtitle">Gestion des fournisseurs</div>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <button
      type="button"
      class="btn btn-secondary"
      data-export-table="#suppliersTable"
      data-export-title="Liste des fournisseurs"
      data-export-filters="#suppliersFilterForm"
      data-export-empty="Aucun fournisseur a exporter avec les filtres actuels.">
      <i class="bi bi-file-earmark-pdf"></i> Export PDF
    </button>
    <a href="<?= BASE_URL ?>/suppliers/create" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Ajouter</a>
  </div>
</div>

<div class="card mb-4 fade-in">
  <div class="card-body" style="padding:16px 24px">
    <form id="suppliersFilterForm" onsubmit="return false;" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
      <div style="flex:1;min-width:220px">
        <label class="form-label">Recherche</label>
        <input type="text" class="form-control" id="supplierSearchInput" placeholder="Nom, email ou telephone...">
      </div>
      <button type="button" class="btn btn-secondary" id="supplierResetFilter"><i class="bi bi-arrow-counterclockwise"></i> Reset</button>
    </form>
  </div>
</div>

<div class="card fade-in">
  <div class="table-responsive">
    <table class="table" id="suppliersTable">
      <thead><tr><th>#</th><th>Nom</th><th>Email</th><th>Telephone</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($suppliers as $s): ?>
        <tr data-filter-text="<?= htmlspecialchars(strtolower($s->getNom() . ' ' . $s->getEmail() . ' ' . $s->getTelephone()), ENT_QUOTES, 'UTF-8') ?>">
          <td style="color:var(--text-muted);font-size:12px">#<?= $s->getId() ?></td>
          <td style="font-weight:600"><?= htmlspecialchars($s->getNom()) ?></td>
          <td style="color:var(--text-secondary)"><?= htmlspecialchars($s->getEmail()) ?></td>
          <td style="color:var(--text-secondary)"><?= htmlspecialchars($s->getTelephone()) ?: '—' ?></td>
          <td>
            <div style="display:flex;gap:6px">
              <a href="<?= BASE_URL ?>/suppliers/<?= $s->getId() ?>" class="btn btn-sm btn-info"><i class="bi bi-eye"></i></a>
              <a href="<?= BASE_URL ?>/suppliers/<?= $s->getId() ?>/edit" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
              <form method="POST" action="<?= BASE_URL ?>/suppliers/<?= $s->getId() ?>/delete" style="display:inline">
                <?= Csrf::field() ?>
                <button class="btn btn-sm btn-danger" data-confirm="Supprimer ce fournisseur ?"><i class="bi bi-trash"></i></button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($suppliers)): ?>
        <tr><td colspan="5" class="empty-state"><i class="bi bi-truck"></i><p>Aucun fournisseur.</p></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
