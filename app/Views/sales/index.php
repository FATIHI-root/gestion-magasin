<div class="topbar fade-in">
  <div><div class="page-title">Ventes</div><div class="page-subtitle">Suivi et filtrage des transactions</div></div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <button
      type="button"
      class="btn btn-secondary"
      data-export-table="#salesTable"
      data-export-title="Ventes"
      data-export-filters="#salesFilterForm"
      data-export-empty="Aucune vente a exporter avec les filtres actuels.">
      <i class="bi bi-file-earmark-pdf"></i> Export PDF
    </button>
    <?php if (hasAnyRole(['vendeur','admin'])): ?>
      <a href="<?= BASE_URL ?>/quotes/create?fresh=1" class="btn btn-success"><i class="bi bi-file-earmark-text"></i> Demande Devis</a>
      <a href="<?= BASE_URL ?>/sales/create?fresh=1" class="btn btn-primary"><i class="bi bi-cart-plus"></i> Nouvelle vente</a>
    <?php endif; ?>
  </div>
</div>

<?php
$today = date('Y-m-d');
$paymentLabels = [
  'cash' => 'Cash',
  'carte_bancaire' => 'Carte bancaire',
  'cheque' => 'Cheque',
  'virement' => 'Virement',
];
?>

<div class="card mb-4 fade-in">
  <div class="card-body" style="padding:14px 24px">
    <form id="salesFilterForm" onsubmit="return false;" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
      <div style="min-width:240px;flex:1">
        <label class="form-label">Nom / Recherche</label>
        <input type="text" id="salesSearchInput" class="form-control" placeholder="Client, vendeur, paiement ou #vente" data-export-label="Recherche">
      </div>
      <div style="min-width:180px">
        <label class="form-label">Date du</label>
        <input type="date" id="salesDateFrom" class="form-control" value="<?= $today ?>" data-export-label="Date du">
      </div>
      <div style="min-width:180px">
        <label class="form-label">Date au</label>
        <input type="date" id="salesDateTo" class="form-control" value="<?= $today ?>" data-export-label="Date au">
      </div>
      <div style="min-width:200px">
        <label class="form-label">Type client</label>
        <select id="salesClientTypeFilter" class="form-select" data-export-label="Type client">
          <option value="">Tous les types</option>
          <option value="particulier">Particulier</option>
          <option value="entreprise">Entreprise</option>
        </select>
      </div>
      <div style="min-width:200px">
        <label class="form-label">Statut</label>
        <select id="salesStatusFilter" class="form-select" data-export-label="Statut">
          <option value="">Tous les statuts</option>
          <option value="validee" <?= ($statut ?? '') === 'validee' ? 'selected' : '' ?>>Validee</option>
          <option value="en_cours" <?= ($statut ?? '') === 'en_cours' ? 'selected' : '' ?>>En cours</option>
          <option value="annulee" <?= ($statut ?? '') === 'annulee' ? 'selected' : '' ?>>Annulee</option>
        </select>
      </div>
      <button type="button" class="btn btn-secondary" id="salesResetFilter"><i class="bi bi-arrow-counterclockwise"></i> Reset</button>
    </form>
  </div>
</div>

<div class="card fade-in">
  <div class="table-responsive">
    <table class="table" id="salesTable" data-admin-view="<?= hasRole('admin') ? '1' : '0' ?>">
      <thead>
        <tr>
          <th>#</th><th>Date</th><th>Client</th>
          <?php if(hasRole('admin')): ?><th>Vendeur</th><?php endif; ?>
          <th>Paiement</th><th>Total TTC</th><th>Statut</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($sales as $s): ?>
        <?php
          $clientType = (($s['client_type'] ?? '') === 'entreprise') ? 'entreprise' : 'particulier';
          $modePaiement = $s['mode_paiement'] ?? 'cash';
          $modePaiement2 = $s['mode_paiement_2'] ?? '';
          $modePaiementLabel = $paymentLabels[$modePaiement] ?? ucfirst(str_replace('_', ' ', $modePaiement));
          $modePaiementLabel2 = $modePaiement2 ? ($paymentLabels[$modePaiement2] ?? ucfirst(str_replace('_', ' ', $modePaiement2))) : '';
          $paymentSummary = $modePaiementLabel;
          if ($modePaiementLabel2) {
            $paymentSummary .= ' + ' . $modePaiementLabel2;
          }
          $rowDateSource = (($s['statut'] ?? '') === 'en_cours')
            ? ($s['updated_at'] ?? $s['date_vente'] ?? '')
            : ($s['date_vente'] ?? '');
          $rowDateValue = substr((string)$rowDateSource, 0, 10);
          $rowDateLabel = $rowDateSource ? formatDate($rowDateSource) : '—';
          $filterText = trim(($s['client_nom'] ?? '') . ' ' . ($s['vendeur_nom'] ?? '') . ' ' . ($s['statut'] ?? '') . ' ' . $clientType . ' ' . $paymentSummary . ' ' . ($s['numero_cheque'] ?? '') . ' ' . ($s['numero_cheque_2'] ?? '') . ' #' . ($s['id'] ?? ''));
        ?>
        <tr
          data-date="<?= htmlspecialchars($rowDateValue) ?>"
          data-client-type="<?= $clientType ?>"
          data-status="<?= htmlspecialchars($s['statut'] ?? '') ?>"
          data-filter-text="<?= htmlspecialchars($filterText) ?>">
          <td style="color:var(--text-muted);font-size:12px">#<?= $s['id'] ?></td>
          <td>
            <?= $rowDateLabel ?>
            <?php if (($s['statut'] ?? '') === 'en_cours'): ?>
              <div style="font-size:11px;color:var(--text-muted)">Derniere mise a jour du brouillon</div>
            <?php endif; ?>
          </td>
          <td>
            <div style="font-weight:500"><?= htmlspecialchars($s['client_nom'] ?? '—') ?></div>
            <div style="font-size:11px;color:var(--text-muted)"><?= $clientType === 'entreprise' ? 'Entreprise' : 'Particulier' ?></div>
          </td>
          <?php if(hasRole('admin')): ?><td style="color:var(--text-secondary)"><?= htmlspecialchars($s['vendeur_nom'] ?? '—') ?></td><?php endif; ?>
          <td>
            <div style="font-weight:600"><?= htmlspecialchars($paymentSummary) ?></div>
            <div style="font-size:11px;color:var(--text-muted)">
              <?= formatPrix($s['montant_paiement_1'] ?? $s['total_ttc']) ?>
              <?php if (!empty($modePaiementLabel2)): ?>
                + <?= formatPrix($s['montant_paiement_2'] ?? 0) ?>
              <?php endif; ?>
            </div>
            <?php if (($modePaiement ?? '') === 'cheque' && !empty($s['numero_cheque'])): ?>
              <div style="font-size:11px;color:var(--text-muted)">Chq 1 : <?= htmlspecialchars($s['numero_cheque']) ?></div>
            <?php endif; ?>
            <?php if (($modePaiement2 ?? '') === 'cheque' && !empty($s['numero_cheque_2'])): ?>
              <div style="font-size:11px;color:var(--text-muted)">Chq 2 : <?= htmlspecialchars($s['numero_cheque_2']) ?></div>
            <?php endif; ?>
          </td>
          <td style="color:var(--amber);font-weight:700"><?= number_format($s['total_ttc'], 2, ',', ' ') ?> MAD</td>
          <td>
            <?php if ($s['statut'] === 'validee'): ?><span class="badge badge-success">Validee</span>
            <?php elseif ($s['statut'] === 'en_cours'): ?><span class="badge badge-warning">En cours</span>
            <?php else: ?><span class="badge badge-danger">Annulee</span><?php endif; ?>
          </td>
          <td>
            <div style="display:flex;gap:6px;flex-wrap:wrap">
              <a href="<?= BASE_URL ?>/sales/<?= $s['id'] ?>" class="btn btn-sm btn-info"><i class="bi bi-eye"></i></a>
              <?php if (($s['statut'] ?? '') === 'validee'): ?>
              <a href="<?= BASE_URL ?>/sales/<?= $s['id'] ?>/invoice" class="btn btn-sm btn-secondary" target="_blank" title="Imprimer la facture"><i class="bi bi-printer"></i></a>
              <a href="<?= BASE_URL ?>/sales/<?= $s['id'] ?>/delivery-note" class="btn btn-sm btn-secondary" target="_blank" title="Bon de Livraison"><i class="bi bi-truck"></i></a>
              <?php else: ?>
              <button class="btn btn-sm btn-secondary" type="button" disabled title="Facture disponible uniquement pour une vente validee"><i class="bi bi-printer"></i></button>
              <?php endif; ?>
              <?php if (($s['statut'] ?? '') === 'en_cours'): ?>
                <a href="<?= BASE_URL ?>/sales/create?resume=<?= $s['id'] ?>" class="btn btn-sm btn-primary"><i class="bi bi-arrow-repeat"></i> Reprendre</a>
                <form method="POST" action="<?= BASE_URL ?>/sales/<?= $s['id'] ?>/cancel" style="display:inline" onsubmit="this.querySelector('[name=motif]').value = prompt('Motif (optionnel) :') ?? ''">
                  <?= Csrf::field() ?>
                  <input type="hidden" name="motif" value="">
                  <button class="btn btn-sm btn-danger" title="Annuler la vente en cours"><i class="bi bi-x-circle"></i> Annuler</button>
                </form>
              <?php endif; ?>
              <?php if (hasRole('admin') && ($s['statut'] ?? '') === 'validee'): ?>
                <form method="POST" action="<?= BASE_URL ?>/sales/<?= $s['id'] ?>/refund" style="display:inline" onsubmit="this.querySelector('[name=motif]').value = prompt('Motif remboursement (optionnel) :') ?? ''; return confirm('Confirmer le remboursement ?')">
                  <?= Csrf::field() ?>
                  <input type="hidden" name="motif" value="">
                  <button class="btn btn-sm btn-danger" title="Rembourser et annuler cette vente"><i class="bi bi-arrow-return-left"></i></button>
                </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($sales)): ?>
        <tr><td colspan="<?= hasRole('admin') ? 8 : 7 ?>" class="empty-state"><i class="bi bi-receipt"></i><p>Aucune vente disponible.</p></td></tr>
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
    Page <?= $page ?? 1 ?> / <?= $totalPages ?? 1 ?> &nbsp;&mdash;&nbsp; <?= $total ?? 0 ?> ventes
  </span>
  <?php if (($page ?? 1) < ($totalPages ?? 1)): ?>
    <a href="?page=<?= ($page + 1) ?><?= ($statut ?? '') ? '&statut=' . htmlspecialchars($statut) : '' ?>" class="btn btn-sm btn-secondary">Suivant &rarr;</a>
  <?php endif; ?>
</div>
<?php endif; ?>
