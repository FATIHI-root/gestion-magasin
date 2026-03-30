<div class="topbar fade-in">
  <div><div class="page-title">Historique Ventes</div><div class="page-subtitle">Filtrer par periode</div></div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <button
      type="button"
      class="btn btn-secondary"
      data-export-table="#salesHistoryTable"
      data-export-title="Historique des ventes"
      data-export-filters="#salesHistoryFilterForm"
      data-export-empty="Aucune vente a exporter avec les filtres actuels.">
      <i class="bi bi-file-earmark-pdf"></i> Export PDF
    </button>
    <a href="<?= BASE_URL ?>/reports" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
  </div>
</div>

<div class="card mb-4 fade-in">
  <div class="card-body" style="padding:16px 24px">
    <form id="salesHistoryFilterForm" method="GET" onsubmit="return false;" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
      <div style="flex:1;min-width:220px"><label class="form-label">Recherche</label><input type="text" id="salesHistorySearchInput" class="form-control" placeholder="Client, vendeur ou #vente..."></div>
      <div><label class="form-label">Du</label><input type="date" name="debut" id="salesHistoryDateFrom" class="form-control" value="<?= htmlspecialchars($debut) ?>"></div>
      <div><label class="form-label">Au</label><input type="date" name="fin" id="salesHistoryDateTo" class="form-control" value="<?= htmlspecialchars($fin) ?>"></div>
      <button type="button" class="btn btn-secondary" id="salesHistoryResetFilter"><i class="bi bi-arrow-counterclockwise"></i> Reset</button>
    </form>
  </div>
</div>

<div class="card fade-in">
  <div class="table-responsive">
    <table class="table" id="salesHistoryTable">
      <thead><tr><th>#</th><th>Date</th><th>Client</th><th>Vendeur</th><th>Total TTC</th><th>Statut</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($ventes as $v): ?>
        <tr data-date="<?= htmlspecialchars(substr((string)($v['date_vente'] ?? ''), 0, 10)) ?>" data-filter-text="<?= htmlspecialchars(strtolower(($v['client_nom'] ?? '') . ' ' . ($v['vendeur_nom'] ?? '') . ' #' . ($v['id'] ?? '')), ENT_QUOTES, 'UTF-8') ?>">
          <td style="color:var(--text-muted);font-size:12px">#<?= $v['id'] ?></td>
          <td><?= formatDate($v['date_vente']) ?></td>
          <td>
            <div style="font-weight:500"><?= htmlspecialchars($v['client_nom'] ?? '—') ?></div>
            <div style="font-size:11px;color:var(--text-muted)"><?= ($v['client_type'] ?? '') === 'entreprise' ? 'Entreprise' : 'Particulier' ?></div>
          </td>
          <td style="color:var(--text-secondary)"><?= htmlspecialchars($v['vendeur_nom'] ?? '—') ?></td>
          <td style="color:var(--amber);font-weight:700"><?= number_format($v['total_ttc'], 2, ',', ' ') ?> MAD</td>
          <td><span class="badge badge-success"><?= $v['statut'] ?></span></td>
          <td><a href="<?= BASE_URL ?>/sales/<?= $v['id'] ?>" class="btn btn-sm btn-info"><i class="bi bi-eye"></i></a></td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($ventes)): ?>
        <tr><td colspan="7" class="empty-state"><i class="bi bi-calendar-x"></i><p>Aucune vente validee pour cette periode.</p></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
