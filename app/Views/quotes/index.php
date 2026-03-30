<div class="topbar fade-in">
  <div><div class="page-title">Devis</div><div class="page-subtitle">Gestion des demandes de devis</div></div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <?php if (hasAnyRole(['vendeur','admin'])): ?>
      <a href="<?= BASE_URL ?>/quotes/create?fresh=1" class="btn btn-success"><i class="bi bi-file-earmark-plus"></i> Nouveau Devis</a>
    <?php endif; ?>
  </div>
</div>

<div class="card mb-4 fade-in">
  <div class="card-body" style="padding:14px 24px">
    <form id="quotesFilterForm" onsubmit="return false;" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
      <div style="min-width:240px;flex:1">
        <label class="form-label">Nom / Recherche</label>
        <input type="text" id="quotesSearchInput" class="form-control" placeholder="Client, vendeur ou #devis">
      </div>
      <div style="min-width:180px">
        <label class="form-label">Date du</label>
        <input type="date" id="quotesDateFrom" class="form-control" value="<?= date('Y-m-d') ?>">
      </div>
      <div style="min-width:180px">
        <label class="form-label">Date au</label>
        <input type="date" id="quotesDateTo" class="form-control" value="<?= date('Y-m-d') ?>">
      </div>
      <div style="min-width:200px">
        <label class="form-label">Statut</label>
        <select id="quotesStatusFilter" class="form-select">
          <option value="">Tous les statuts</option>
          <option value="validee" <?= ($statut ?? '') === 'validee' ? 'selected' : '' ?>>Valide</option>
          <option value="en_cours" <?= ($statut ?? '') === 'en_cours' ? 'selected' : '' ?>>En cours</option>
          <option value="annulee" <?= ($statut ?? '') === 'annulee' ? 'selected' : '' ?>>Annule</option>
        </select>
      </div>
      <button type="button" class="btn btn-secondary" id="quotesResetFilter"><i class="bi bi-arrow-counterclockwise"></i> Reset</button>
    </form>
  </div>
</div>

<div class="card fade-in">
  <div class="table-responsive">
    <table class="table" id="quotesTable" data-admin-view="<?= hasRole('admin') ? '1' : '0' ?>">
      <thead>
        <tr>
          <th>#</th><th>Reference</th><th>Date</th><th>Client</th>
          <?php if(hasRole('admin')): ?><th>Vendeur</th><?php endif; ?>
          <th>Total TTC</th><th>Statut</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($quotes as $q): ?>
        <?php
          $clientType = (($q['client_type'] ?? '') === 'entreprise') ? 'entreprise' : 'particulier';
          $rowDateSource = (($q['statut'] ?? '') === 'en_cours')
            ? ($q['updated_at'] ?? $q['date_devis'] ?? '')
            : ($q['date_devis'] ?? '');
          $rowDateValue = substr((string)$rowDateSource, 0, 10);
          $rowDateLabel = $rowDateSource ? formatDate($rowDateSource) : '—';
          $filterText = trim(($q['client_nom'] ?? '') . ' ' . ($q['vendeur_nom'] ?? '') . ' ' . ($q['statut'] ?? '') . ' ' . $clientType . ' ' . ($q['quote_ref'] ?? '') . ' #' . ($q['id'] ?? ''));
        ?>
        <tr
          data-date="<?= htmlspecialchars($rowDateValue) ?>"
          data-status="<?= htmlspecialchars($q['statut'] ?? '') ?>"
          data-filter-text="<?= htmlspecialchars($filterText) ?>">
          <td style="color:var(--text-muted);font-size:12px">#<?= $q['id'] ?></td>
          <td style="font-family:monospace;font-weight:600"><?= htmlspecialchars($q['quote_ref'] ?? '—') ?></td>
          <td>
            <?= $rowDateLabel ?>
            <?php if (($q['statut'] ?? '') === 'en_cours'): ?>
              <div style="font-size:11px;color:var(--text-muted)">Brouillon</div>
            <?php endif; ?>
          </td>
          <td>
            <div style="font-weight:500"><?= htmlspecialchars($q['client_nom'] ?? '—') ?></div>
            <div style="font-size:11px;color:var(--text-muted)"><?= $clientType === 'entreprise' ? 'Entreprise' : 'Particulier' ?></div>
          </td>
          <?php if(hasRole('admin')): ?><td style="color:var(--text-secondary)"><?= htmlspecialchars($q['vendeur_nom'] ?? '—') ?></td><?php endif; ?>
          <td style="color:var(--amber);font-weight:700"><?= number_format($q['total_ttc'], 2, ',', ' ') ?> MAD</td>
          <td>
            <?php if ($q['statut'] === 'validee'): ?><span class="badge badge-success">Valide</span>
            <?php elseif ($q['statut'] === 'en_cours'): ?><span class="badge badge-warning">En cours</span>
            <?php else: ?><span class="badge badge-danger">Annule</span><?php endif; ?>
          </td>
          <td>
            <div style="display:flex;gap:6px;flex-wrap:wrap">
              <a href="<?= BASE_URL ?>/quotes/<?= $q['id'] ?>" class="btn btn-sm btn-info" title="Voir le devis"><i class="bi bi-eye"></i></a>
              <?php if (($q['statut'] ?? '') === 'validee'): ?>
                <a href="<?= BASE_URL ?>/quotes/<?= $q['id'] ?>/pdf" class="btn btn-sm btn-secondary" target="_blank" title="Voir le PDF"><i class="bi bi-printer"></i></a>
              <?php endif; ?>
              <?php if (($q['statut'] ?? '') !== 'annulee'): ?>
                <form method="POST" action="<?= BASE_URL ?>/quotes/<?= $q['id'] ?>/cancel" style="display:inline" onsubmit="return confirm('Confirmer l\'annulation du devis ?')">
                  <?= Csrf::field() ?>
                  <button class="btn btn-sm btn-danger" title="Annuler"><i class="bi bi-x-circle"></i></button>
                </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($quotes)): ?>
        <tr><td colspan="<?= hasRole('admin') ? 8 : 7 ?>" class="empty-state"><i class="bi bi-file-earmark-text"></i><p>Aucun devis disponible.</p></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (($totalPages ?? 1) > 1): ?>
<div style="display:flex;justify-content:center;align-items:center;gap:8px;margin-top:16px">
  <?php if (($page ?? 1) > 1): ?>
    <a href="?page=<?= ($page - 1) ?><?= ($statut ?? '') ? '&statut=' . htmlspecialchars($statut) : '' ?>" class="btn btn-sm btn-secondary">&larr; Précédent</a>
  <?php endif; ?>
  <span style="padding:6px 14px;background:#fff;border:1px solid #ddd;border-radius:4px;font-size:13px">
    Page <?= $page ?? 1 ?> / <?= $totalPages ?? 1 ?> &nbsp;&mdash;&nbsp; <?= $total ?? 0 ?> devis
  </span>
  <?php if (($page ?? 1) < ($totalPages ?? 1)): ?>
    <a href="?page=<?= ($page + 1) ?><?= ($statut ?? '') ? '&statut=' . htmlspecialchars($statut) : '' ?>" class="btn btn-sm btn-secondary">Suivant &rarr;</a>
  <?php endif; ?>
</div>
<?php endif; ?>

<script>
(function () {
  var searchInput  = document.getElementById('quotesSearchInput');
  var dateFrom     = document.getElementById('quotesDateFrom');
  var dateTo       = document.getElementById('quotesDateTo');
  var statusFilter = document.getElementById('quotesStatusFilter');
  var resetBtn     = document.getElementById('quotesResetFilter');
  var tbody        = document.querySelector('#quotesTable tbody');

  function filterTable() {
    var search = (searchInput.value || '').toLowerCase();
    var from   = dateFrom.value;
    var to     = dateTo.value;
    var status = statusFilter.value;
    var rows   = tbody.querySelectorAll('tr[data-date]');
    rows.forEach(function (row) {
      var text   = (row.dataset.filterText || '').toLowerCase();
      var date   = row.dataset.date || '';
      var rowStatus = row.dataset.status || '';
      var ok = true;
      if (search && text.indexOf(search) === -1) ok = false;
      if (from && date < from) ok = false;
      if (to && date > to) ok = false;
      if (status && rowStatus !== status) ok = false;
      row.style.display = ok ? '' : 'none';
    });
  }

  [searchInput, dateFrom, dateTo, statusFilter].forEach(function (el) {
    el.addEventListener('input', filterTable);
    el.addEventListener('change', filterTable);
  });

  resetBtn.addEventListener('click', function () {
    searchInput.value = '';
    statusFilter.value = '';
    dateFrom.value = '<?= date('Y-m-d') ?>';
    dateTo.value   = '<?= date('Y-m-d') ?>';
    filterTable();
  });
})();
</script>
