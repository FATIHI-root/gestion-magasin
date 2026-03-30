<div class="topbar fade-in">
  <div><div class="page-title">Categories</div><div class="page-subtitle">Gestion des categories produits</div></div>
  <a href="<?= BASE_URL ?>/categories/create" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Ajouter</a>
</div>
<div class="card mb-4 fade-in">
  <div class="card-body" style="padding:16px 24px">
    <form id="categoriesFilterForm" onsubmit="return false;" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
      <div style="flex:1;min-width:220px">
        <label class="form-label">Recherche</label>
        <input type="text" class="form-control" id="categoriesSearchInput" placeholder="Nom, description ou #categorie...">
      </div>
      <button type="button" class="btn btn-secondary" id="categoriesResetFilter"><i class="bi bi-arrow-counterclockwise"></i> Reset</button>
    </form>
  </div>
</div>
<div class="card fade-in">
  <div class="table-responsive">
    <table class="table" id="categoriesTable">
      <thead><tr><th>#</th><th>Nom</th><th>Description</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($categories as $c): ?>
        <tr data-filter-text="<?= htmlspecialchars(strtolower($c->getNom() . ' ' . $c->getDescription() . ' #' . $c->getId()), ENT_QUOTES, 'UTF-8') ?>">
          <td style="color:var(--text-muted);font-size:12px">#<?= $c->getId() ?></td>
          <td style="font-weight:600"><?= htmlspecialchars($c->getNom()) ?></td>
          <td style="color:var(--text-secondary)"><?= htmlspecialchars(truncate($c->getDescription(), 80)) ?></td>
          <td>
            <form method="POST" action="<?= BASE_URL ?>/categories/<?= $c->getId() ?>/delete" style="display:inline">
              <?= Csrf::field() ?>
              <button class="btn btn-sm btn-danger" data-confirm="Supprimer cette categorie ?"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($categories)): ?>
        <tr><td colspan="4" class="empty-state"><i class="bi bi-tags"></i><p>Aucune categorie.</p></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
