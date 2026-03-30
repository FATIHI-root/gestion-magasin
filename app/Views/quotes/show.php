<?php
$totalHt  = 0.0;
$totalTva = 0.0;
foreach ($items as $calcItem) {
  $itemRate = (float)($calcItem['tva_rate'] ?? 20);
  $itemTtc  = (float)($calcItem['sous_total'] ?? 0);
  $itemHt   = $itemRate > 0 ? round($itemTtc / (1 + ($itemRate / 100)), 2) : $itemTtc;
  $totalHt  += $itemHt;
  $totalTva += round($itemTtc - $itemHt, 2);
}
?>

<div class="topbar fade-in">
  <div>
    <div class="page-title">Devis <?= htmlspecialchars($quote['quote_ref'] ?? '#' . $quote['id']) ?></div>
    <div class="page-subtitle">Detail du devis</div>
  </div>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <?php if (($quote['statut'] ?? '') === 'validee'): ?>
      <a href="<?= BASE_URL ?>/quotes/<?= $quote['id'] ?>/pdf" class="btn btn-secondary" target="_blank"><i class="bi bi-printer"></i> Imprimer</a>
      <a href="<?= BASE_URL ?>/quotes/<?= $quote['id'] ?>/pdf?pdf=1" class="btn btn-secondary"><i class="bi bi-file-earmark-pdf"></i> Telecharger PDF</a>
      <form method="POST" action="<?= BASE_URL ?>/quotes/<?= $quote['id'] ?>/convert" style="display:inline"
            onsubmit="return confirm('Convertir ce devis en vente ? Le panier sera pre-charge avec les articles du devis.')">
        <?= Csrf::field() ?>
        <button class="btn btn-primary"><i class="bi bi-arrow-right-circle"></i> Convertir en Vente</button>
      </form>
    <?php endif; ?>
    <?php if (($quote['statut'] ?? '') !== 'annulee'): ?>
      <form method="POST" action="<?= BASE_URL ?>/quotes/<?= $quote['id'] ?>/cancel" style="display:inline"
            onsubmit="return confirm('Confirmer l\'annulation de ce devis ?')">
        <?= Csrf::field() ?>
        <button class="btn btn-danger"><i class="bi bi-x-circle"></i> Annuler</button>
      </form>
    <?php endif; ?>
    <a href="<?= BASE_URL ?>/quotes" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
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
          <td style="font-size:18px;font-weight:800;color:var(--amber)"><?= formatPrix($quote['total_ttc']) ?></td></tr>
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
            <tr><td style="color:var(--text-secondary);width:110px">Type</td><td><span class="badge <?= ($quote['client_type'] ?? '') === 'entreprise' ? 'badge-info' : 'badge-muted' ?>"><?= ($quote['client_type'] ?? 'particulier') === 'entreprise' ? 'Entreprise' : 'Particulier' ?></span></td></tr>
            <tr><td style="color:var(--text-secondary)"><?= ($quote['client_type'] ?? '') === 'entreprise' ? 'Raison sociale' : 'Nom' ?></td><td style="font-weight:600"><?= htmlspecialchars($quote['client_nom'] ?? '—') ?></td></tr>
            <?php if (!empty($quote['client_telephone'])): ?>
            <tr><td style="color:var(--text-secondary)">Telephone</td><td><?= htmlspecialchars($quote['client_telephone']) ?></td></tr>
            <?php endif; ?>
            <?php if (($quote['client_type'] ?? '') === 'entreprise'): ?>
              <?php if (!empty($quote['client_ice'])): ?>
              <tr><td style="color:var(--text-secondary)">ICE</td><td style="font-family:monospace"><?= htmlspecialchars($quote['client_ice']) ?></td></tr>
              <?php endif; ?>
              <?php if (!empty($quote['client_adresse'])): ?>
              <tr><td style="color:var(--text-secondary)">Adresse</td><td><?= htmlspecialchars($quote['client_adresse']) ?></td></tr>
              <?php endif; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><i class="bi bi-info-circle" style="color:var(--emerald)"></i> Devis</div>
      <div class="card-body">
        <table class="table">
          <tbody>
            <tr><td style="color:var(--text-secondary)">Reference</td><td style="font-family:monospace;font-weight:700"><?= htmlspecialchars($quote['quote_ref'] ?? '—') ?></td></tr>
            <tr><td style="color:var(--text-secondary)">Date</td><td><?= formatDate($quote['date_devis'] ?? $quote['created_at']) ?></td></tr>
            <tr><td style="color:var(--text-secondary)">Validite</td><td><?= (int)($quote['validite_jours'] ?? 30) ?> jours</td></tr>
            <tr><td style="color:var(--text-secondary)">Vendeur</td><td><?= htmlspecialchars($quote['vendeur_nom'] ?? '—') ?></td></tr>
            <tr><td style="color:var(--text-secondary)">Statut</td><td>
              <?php if (($quote['statut'] ?? '') === 'validee'): ?>
                <span class="badge badge-success">Valide</span>
              <?php elseif (($quote['statut'] ?? '') === 'en_cours'): ?>
                <span class="badge badge-warning">En cours</span>
              <?php else: ?>
                <span class="badge badge-danger">Annule</span>
              <?php endif; ?>
            </td></tr>
            <?php if (!empty($quote['sale_id'])): ?>
            <tr><td style="color:var(--text-secondary)">Vente</td><td><a href="<?= BASE_URL ?>/sales/<?= (int)$quote['sale_id'] ?>">Vente #<?= (int)$quote['sale_id'] ?></a></td></tr>
            <?php endif; ?>
            <tr><td style="color:var(--text-secondary)">Total TTC</td><td style="color:var(--amber);font-weight:700"><?= formatPrix($quote['total_ttc']) ?></td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
