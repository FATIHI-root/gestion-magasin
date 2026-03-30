<?php
$paymentLabels = [
  'cash' => 'Cash',
  'carte_bancaire' => 'Carte bancaire',
  'cheque' => 'Cheque',
  'virement' => 'Virement',
];
$modePaiement = $sale['mode_paiement'] ?? 'cash';
$modePaiementLabel = $paymentLabels[$modePaiement] ?? ucfirst(str_replace('_', ' ', $modePaiement));

$modePaiement2 = $sale['mode_paiement_2'] ?? '';
$modePaiementLabel2 = $modePaiement2 ? ($paymentLabels[$modePaiement2] ?? ucfirst(str_replace('_', ' ', $modePaiement2))) : '';
$paymentSummary = $modePaiementLabel . ($modePaiementLabel2 ? ' + ' . $modePaiementLabel2 : '');
$totalHt = 0.0;
$totalTva = 0.0;
foreach ($items as $calcItem) {
  $itemRate = (float)($calcItem['tva_rate'] ?? 20);
  $itemTtc = (float)($calcItem['sous_total'] ?? 0);
  $itemHt = $itemRate > 0 ? round($itemTtc / (1 + ($itemRate / 100)), 2) : $itemTtc;
  $totalHt += $itemHt;
  $totalTva += round($itemTtc - $itemHt, 2);
}
?>

<div class="topbar fade-in">
  <div><div class="page-title">Vente #<?= $sale['id'] ?></div><div class="page-subtitle">Detail de la transaction</div></div>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <?php if (($sale['statut'] ?? '') === 'validee'): ?>
    <a href="<?= BASE_URL ?>/sales/<?= $sale['id'] ?>/invoice" class="btn btn-secondary" target="_blank"><i class="bi bi-printer"></i> Imprimer</a>
    <a href="<?= BASE_URL ?>/sales/<?= $sale['id'] ?>/delivery-note" class="btn btn-secondary" target="_blank"><i class="bi bi-truck"></i> Bon de Livraison</a>
    <?php else: ?>
    <button class="btn btn-secondary" type="button" disabled title="Facture disponible uniquement pour une vente validee"><i class="bi bi-printer"></i> Imprimer</button>
    <?php endif; ?>
    <?php if (($sale['statut'] ?? '') === 'en_cours'): ?>
    <form method="POST" action="<?= BASE_URL ?>/sales/<?= $sale['id'] ?>/cancel" style="display:inline" onsubmit="this.querySelector('[name=motif]').value = prompt('Motif d\'annulation (optionnel) :') ?? ''">
      <?= Csrf::field() ?>
      <input type="hidden" name="motif" value="">
      <button class="btn btn-danger"><i class="bi bi-x-circle"></i> Annuler</button>
    </form>
    <?php endif; ?>
    <?php if (hasRole('admin') && ($sale['statut'] ?? '') === 'validee'): ?>
    <form method="POST" action="<?= BASE_URL ?>/sales/<?= $sale['id'] ?>/refund" style="display:inline" onsubmit="this.querySelector('[name=motif]').value = prompt('Motif du remboursement (optionnel) :') ?? ''; return confirm('Confirmer le remboursement et l\'annulation de cette vente ?')">
      <?= Csrf::field() ?>
      <input type="hidden" name="motif" value="">
      <button class="btn btn-danger"><i class="bi bi-arrow-return-left"></i> Rembourser</button>
    </form>
    <?php endif; ?>
    <a href="<?= BASE_URL ?>/sales" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
  </div>
</div>
<div class="row fade-in" style="align-items:flex-start">
  <div class="card" style="flex:2">
    <div class="card-header"><i class="bi bi-list-check" style="color:var(--blue)"></i> Articles</div>
    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>Produit</th><th>Categorie</th><th>Qte</th><th>TVA</th><th>Prix Unit.</th><th>Sous-total</th></tr></thead>
        <tbody>
          <?php foreach ($items as $item): ?>
          <tr>
            <td style="font-weight:500"><?= htmlspecialchars($item['product_nom'] ?? '—') ?></td>
            <td><span class="badge badge-muted"><?= htmlspecialchars($item['categorie_nom'] ?? '—') ?></span></td>
            <td><?= $item['quantite'] ?></td>
            <td><?= number_format((float)($item['tva_rate'] ?? 20), 2, ',', ' ') ?> %</td>
            <td><?= formatPrix($item['prix_unitaire']) ?></td>
            <td style="color:var(--amber);font-weight:600"><?= formatPrix($item['sous_total']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr><td colspan="5" style="color:var(--text-secondary);font-weight:700">Total TTC</td>
          <td style="font-size:18px;font-weight:800;color:var(--amber)"><?= formatPrix($sale['total_ttc']) ?></td></tr>
          <tr><td colspan="5" style="color:var(--text-secondary);font-weight:700">Total HT</td>
          <td style="font-weight:700"><?= formatPrix($totalHt) ?></td></tr>
          <tr><td colspan="5" style="color:var(--text-secondary);font-weight:700">TVA totale</td>
          <td style="font-weight:700"><?= formatPrix($totalTva) ?></td></tr>
        </tfoot>
      </table>
    </div>
  </div>

  <div style="flex:1;min-width:280px;display:flex;flex-direction:column;gap:16px">
    <div class="card">
      <div class="card-header"><i class="bi bi-person" style="color:var(--blue)"></i> Client</div>
      <div class="card-body">
        <table class="table">
          <tbody>
            <tr><td style="color:var(--text-secondary);width:110px">Type</td><td><span class="badge <?= ($sale['client_type'] ?? '') === 'entreprise' ? 'badge-info' : 'badge-muted' ?>"><?= ($sale['client_type'] ?? 'particulier') === 'entreprise' ? 'Entreprise' : 'Particulier' ?></span></td></tr>
            <tr><td style="color:var(--text-secondary)"><?= ($sale['client_type'] ?? '') === 'entreprise' ? 'Raison sociale' : 'Nom' ?></td><td style="font-weight:600"><?= htmlspecialchars($sale['client_nom'] ?? '—') ?></td></tr>
            <?php if (!empty($sale['client_telephone'])): ?>
            <tr><td style="color:var(--text-secondary)">Telephone</td><td><?= htmlspecialchars($sale['client_telephone']) ?></td></tr>
            <?php endif; ?>
            <?php if (($sale['client_type'] ?? '') === 'entreprise'): ?>
              <?php if (!empty($sale['client_ice'])): ?>
              <tr><td style="color:var(--text-secondary)">ICE</td><td style="font-family:monospace"><?= htmlspecialchars($sale['client_ice']) ?></td></tr>
              <?php endif; ?>
              <?php if (!empty($sale['client_adresse'])): ?>
              <tr><td style="color:var(--text-secondary)">Adresse</td><td><?= htmlspecialchars($sale['client_adresse']) ?></td></tr>
              <?php endif; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <div class="card">
      <div class="card-header"><i class="bi bi-info-circle" style="color:var(--emerald)"></i> Vente</div>
      <div class="card-body">
        <table class="table">
          <tbody>
            <tr><td style="color:var(--text-secondary)">Date</td><td><?= formatDate($sale['date_vente']) ?></td></tr>
            <tr><td style="color:var(--text-secondary)">Vendeur</td><td><?= htmlspecialchars($sale['vendeur_nom'] ?? '—') ?></td></tr>
            <tr><td style="color:var(--text-secondary)">Paiement</td><td><?= htmlspecialchars($paymentSummary) ?></td></tr>
            <tr><td style="color:var(--text-secondary)">Montants</td><td><?= formatPrix($sale['montant_paiement_1'] ?? $sale['total_ttc']) ?><?php if (!empty($modePaiementLabel2)): ?> + <?= formatPrix($sale['montant_paiement_2'] ?? 0) ?><?php endif; ?></td></tr>
            <?php if (($modePaiement ?? '') === 'cheque' && !empty($sale['numero_cheque'])): ?>
            <tr><td style="color:var(--text-secondary)">Numero cheque 1</td><td style="font-family:monospace"><?= htmlspecialchars($sale['numero_cheque']) ?></td></tr>
            <?php endif; ?>
            <?php if (($modePaiement2 ?? '') === 'cheque' && !empty($sale['numero_cheque_2'])): ?>
            <tr><td style="color:var(--text-secondary)">Numero cheque 2</td><td style="font-family:monospace"><?= htmlspecialchars($sale['numero_cheque_2']) ?></td></tr>
            <?php endif; ?>
            <tr><td style="color:var(--text-secondary)">Statut</td><td>
              <?php if (($sale['statut'] ?? '') === 'validee'): ?>
                <span class="badge badge-success">Validee</span>
              <?php elseif (($sale['statut'] ?? '') === 'en_cours'): ?>
                <span class="badge badge-warning">En cours</span>
              <?php else: ?>
                <span class="badge badge-danger">Annulee</span>
              <?php endif; ?>
            </td></tr>
            <tr><td style="color:var(--text-secondary)">Total</td><td style="color:var(--amber);font-weight:700"><?= formatPrix($sale['total_ttc']) ?></td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php
$bonCommande = $sale['bon_commande_path'] ?? '';
?>
<div class="card fade-in" style="margin-top:16px">
  <div class="card-header"><i class="bi bi-paperclip" style="color:var(--blue)"></i> Bon de Commande</div>
  <div class="card-body">
    <?php if ($bonCommande !== ''): ?>
    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
      <div style="display:flex;align-items:center;gap:8px;flex:1;min-width:200px">
        <i class="bi bi-file-earmark-pdf" style="color:var(--danger);font-size:22px"></i>
        <div>
          <div style="font-weight:600;font-size:13px">Bon de commande joint</div>
          <div style="font-size:11px;color:var(--text-secondary)"><?= htmlspecialchars(basename($bonCommande)) ?></div>
        </div>
      </div>
      <div style="display:flex;gap:8px">
        <a href="<?= BASE_URL ?>/sales/<?= $sale['id'] ?>/bon-commande/download" class="btn btn-secondary" target="_blank"><i class="bi bi-eye"></i> Consulter</a>
        <form method="POST" action="<?= BASE_URL ?>/sales/<?= $sale['id'] ?>/bon-commande/delete" style="display:inline" onsubmit="return confirm('Supprimer le bon de commande joint ?')">
          <?= Csrf::field() ?>
          <button class="btn btn-danger"><i class="bi bi-trash"></i> Supprimer</button>
        </form>
      </div>
    </div>
    <hr style="margin:14px 0">
    <div style="font-size:12px;color:var(--text-secondary);margin-bottom:8px">Remplacer par un nouveau fichier :</div>
    <?php else: ?>
    <div style="color:var(--text-secondary);font-size:13px;margin-bottom:12px">Aucun bon de commande joint. Joindre un fichier PDF (max 10 Mo) :</div>
    <?php endif; ?>

    <form method="POST" action="<?= BASE_URL ?>/sales/<?= $sale['id'] ?>/bon-commande/upload" enctype="multipart/form-data" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
      <?= Csrf::field() ?>
      <input type="file" name="bon_commande" accept="application/pdf,.pdf" class="form-control" style="flex:1;min-width:200px" required>
      <button class="btn btn-primary"><i class="bi bi-upload"></i> Joindre</button>
    </form>
  </div>
</div>

<?php if (!empty($audit)): ?>
<?php
$actionLabels = ['validated' => 'Validée', 'cancelled' => 'Annulée', 'refunded' => 'Remboursée'];
$actionBadges = ['validated' => 'badge-success', 'cancelled' => 'badge-danger', 'refunded' => 'badge-warning'];
?>
<div class="card fade-in" style="margin-top:16px">
  <div class="card-header"><i class="bi bi-clock-history" style="color:var(--blue)"></i> Historique</div>
  <div class="table-responsive">
    <table class="table">
      <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Motif</th></tr></thead>
      <tbody>
        <?php foreach ($audit as $entry): ?>
        <tr>
          <td style="color:var(--text-secondary);font-size:12px"><?= htmlspecialchars(formatDate($entry['created_at'] ?? '')) ?></td>
          <td><?= htmlspecialchars($entry['user_nom'] ?? '—') ?></td>
          <td><span class="badge <?= $actionBadges[$entry['action']] ?? 'badge-muted' ?>"><?= $actionLabels[$entry['action']] ?? htmlspecialchars($entry['action']) ?></span></td>
          <td style="color:var(--text-secondary)"><?= $entry['motif'] ? htmlspecialchars($entry['motif']) : '<span style="color:var(--text-muted)">—</span>' ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
