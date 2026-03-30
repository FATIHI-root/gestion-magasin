<div class="topbar fade-in">
  <div><div class="page-title">Nouveau Produit</div><div class="page-subtitle">Ajouter au catalogue</div></div>
  <a href="<?= BASE_URL ?>/products" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
</div>
<div class="card fade-in" style="max-width:700px">
  <div class="card-header"><i class="bi bi-box-seam" style="color:var(--emerald)"></i> Informations du produit</div>
  <div class="card-body">
    <form method="POST" action="<?= BASE_URL ?>/products/store">
      <?= Csrf::field() ?>
      <div class="form-field"><label class="form-label">Nom *</label><input type="text" name="nom" class="form-control" required></div>
      <div class="form-field"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"></textarea></div>
      <div class="form-row">
        <div class="form-field"><label class="form-label">Prix Achat (MAD)</label><input type="number" step="0.01" name="prix_achat" class="form-control" value="0"></div>
        <div class="form-field"><label class="form-label">Prix Vente (MAD) *</label><input type="number" step="0.01" name="prix_vente" class="form-control" required><div style="margin-top:6px;font-size:12px;color:var(--text-muted)">Le prix de vente est saisi en TTC.</div></div>
      </div>
      <div class="form-row">
        <div class="form-field"><label class="form-label">Quantite Stock</label><input type="number" name="quantite_stock" class="form-control" value="0"></div>
        <div class="form-field"><label class="form-label">Seuil Alerte</label><input type="number" name="seuil_alerte" class="form-control" value="5"></div>
      </div>
      <div class="form-row">
        <div class="form-field"><label class="form-label">TVA (%) *</label><input type="number" step="0.01" min="0" max="100" name="tva_rate" class="form-control" value="20" required></div>
      </div>
      <div class="form-row">
        <div class="form-field"><label class="form-label">Categorie *</label>
          <select name="category_id" class="form-select" required>
            <option value="">-- Choisir --</option>
            <?php foreach ($categories as $c): ?><option value="<?= $c->getId() ?>"><?= htmlspecialchars($c->getNom()) ?></option><?php endforeach; ?>
          </select></div>
        <div class="form-field"><label class="form-label">Fournisseur *</label>
          <select name="supplier_id" class="form-select" required>
            <option value="">-- Choisir --</option>
            <?php foreach ($suppliers as $s): ?><option value="<?= $s->getId() ?>"><?= htmlspecialchars($s->getNom()) ?></option><?php endforeach; ?>
          </select></div>
      </div>
      <div style="display:flex;gap:10px;margin-top:8px">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Enregistrer</button>
        <a href="<?= BASE_URL ?>/products" class="btn btn-secondary">Annuler</a>
      </div>
    </form>
  </div>
</div>
