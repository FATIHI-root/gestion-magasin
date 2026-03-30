<div class="topbar fade-in">
  <div>
    <div class="page-title">Alertes Stock</div>
    <div class="page-subtitle">Produits sous le seuil d'alerte</div>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <button
      type="button"
      class="btn btn-secondary"
      data-export-table="#stockAlertsTable"
      data-export-title="Alertes stock"
      data-export-filters="#stockAlertsFilterForm"
      data-export-empty="Aucune alerte a exporter avec les filtres actuels.">
      <i class="bi bi-file-earmark-pdf"></i> Export PDF
    </button>
    <a href="<?= BASE_URL ?>/reports" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
  </div>
</div>

<div class="card mb-4 fade-in">
  <div class="card-body" style="padding:16px 24px">
    <form id="stockAlertsFilterForm" onsubmit="return false;" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
      <div style="flex:1;min-width:220px">
        <label class="form-label">Recherche</label>
        <input type="text" class="form-control" id="stockAlertSearchInput" placeholder="Nom du produit...">
      </div>
      <div style="min-width:200px">
        <label class="form-label">Statut</label>
        <select class="form-select" id="stockAlertStatusFilter">
          <option value="">Tous</option>
          <option value="alerte">Alerte</option>
          <option value="rupture">Rupture</option>
        </select>
      </div>
      <button type="button" class="btn btn-secondary" id="stockAlertResetFilter"><i class="bi bi-arrow-counterclockwise"></i> Reset</button>
    </form>
  </div>
</div>

<div class="card fade-in">
  <div class="table-responsive">
    <table class="table" id="stockAlertsTable">
      <thead><tr><th>#</th><th>Produit</th><th>Stock actuel</th><th>Seuil</th><th>Statut</th></tr></thead>
      <tbody>
        <?php foreach ($alertes as $p): ?>
        <?php $status = $p->isEnRupture() ? 'rupture' : 'alerte'; ?>
        <tr data-status="<?= $status ?>" data-filter-text="<?= htmlspecialchars(strtolower($p->getNom()), ENT_QUOTES, 'UTF-8') ?>">
          <td style="color:var(--text-muted);font-size:12px">#<?= $p->getId() ?></td>
          <td style="font-weight:600"><?= htmlspecialchars($p->getNom()) ?></td>
          <td style="font-weight:700;<?= $p->isEnRupture() ? 'color:var(--red)' : 'color:var(--amber)' ?>"><?= $p->getQuantiteStock() ?></td>
          <td><?= $p->getSeuilAlerte() ?></td>
          <td><?= $p->isEnRupture() ? '<span class="badge badge-danger">Rupture</span>' : '<span class="badge badge-warning">Alerte</span>' ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($alertes)): ?>
        <tr><td colspan="5" class="empty-state" style="color:var(--emerald)"><i class="bi bi-check-circle"></i><p>Aucune alerte — tout est OK !</p></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
