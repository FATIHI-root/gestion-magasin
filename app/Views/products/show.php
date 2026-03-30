<div class="topbar fade-in">
  <div><div class="page-title"><?= htmlspecialchars($product->getNom()) ?></div><div class="page-subtitle">Fiche produit #<?= $product->getId() ?></div></div>
  <div style="display:flex;gap:8px">
    <?php if (hasRole('admin')): ?><a href="<?= BASE_URL ?>/products/<?= $product->getId() ?>/edit" class="btn btn-warning"><i class="bi bi-pencil"></i> Modifier</a><?php endif; ?>
    <a href="<?= BASE_URL ?>/products" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
  </div>
</div>
<div class="row fade-in" style="align-items:flex-start">
  <div class="card" style="flex:1;min-width:300px">
    <div class="card-header"><i class="bi bi-info-circle" style="color:var(--blue)"></i> Details</div>
    <div class="card-body">
      <table class="table">
        <tbody>
          <tr><td style="color:var(--text-secondary);width:160px">Description</td><td><?= htmlspecialchars($product->getDescription()) ?: '—' ?></td></tr>
          <tr><td style="color:var(--text-secondary)">Prix Achat</td><td><?= formatPrix($product->getPrixAchat()) ?></td></tr>
          <tr><td style="color:var(--text-secondary)">Prix Vente</td><td style="color:var(--amber);font-weight:700"><?= formatPrix($product->getPrixVente()) ?></td></tr>
          <tr><td style="color:var(--text-secondary)">TVA</td><td><?= number_format($product->getTvaRate(), 2, ',', ' ') ?> %</td></tr>
          <tr><td style="color:var(--text-secondary)">Stock</td><td><?= $product->getQuantiteStock() ?> unites</td></tr>
          <tr><td style="color:var(--text-secondary)">Seuil Alerte</td><td><?= $product->getSeuilAlerte() ?></td></tr>
          <tr><td style="color:var(--text-secondary)">Categorie</td><td><?= $category ? htmlspecialchars($category->getNom()) : '—' ?></td></tr>
          <tr><td style="color:var(--text-secondary)">Fournisseur</td><td><?= $supplier ? htmlspecialchars($supplier->getNom()) : '—' ?></td></tr>
          <tr><td style="color:var(--text-secondary)">Statut</td><td>
            <?php if ($product->isEnRupture()): ?><span class="badge badge-danger">Rupture</span>
            <?php elseif ($product->isSousSeuilAlerte()): ?><span class="badge badge-warning">Alerte</span>
            <?php else: ?><span class="badge badge-success">En stock</span><?php endif; ?>
          </td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>
