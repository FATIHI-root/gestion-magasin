<?php
$draftData  = $draftData ?? [];
$currentClientType = ($draftData['client_type'] ?? 'particulier') === 'entreprise' ? 'entreprise' : 'particulier';
?>

<div class="topbar fade-in">
  <div>
    <div class="page-title">Nouveau Devis</div>
    <div class="page-subtitle">Constituer le devis client</div>
  </div>
  <a href="<?= BASE_URL ?>/quotes" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
</div>

<div class="row fade-in" style="align-items:flex-start"
  data-entreprise-search-url="<?= BASE_URL ?>/api/entreprises/search">

  <div style="flex:2;min-width:300px">
    <div class="card mb-4">
      <div class="card-header"><i class="bi bi-box-seam" style="color:var(--emerald)"></i> Ajouter un produit</div>
      <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/quotes/panier" id="quoteAddForm">
          <?= Csrf::field() ?>
          <div style="margin-bottom:14px">
            <label class="form-label">Filtrer par categorie</label>
            <select id="categoryFilter" class="form-select">
              <option value="">Toutes les categories</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= $c->getId() ?>"><?= htmlspecialchars($c->getNom()) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
            <div style="flex:1;min-width:200px;position:relative;">
              <label class="form-label">Produit</label>
              <input type="text" id="productCombo" class="form-control" placeholder="Tapez le nom du produit..." autocomplete="off">
              <input type="hidden" name="product_id" id="productIdHidden">
              <select id="productSelect" style="display:none" aria-hidden="true" tabindex="-1">
                <option value="">-- Choisir --</option>
                <?php foreach ($products as $p): ?>
                  <option value="<?= $p->getId() ?>" data-category="<?= $p->getCategoryId() ?>">
                    <?= htmlspecialchars($p->getNom()) ?> — <?= formatPrix($p->getPrixVente()) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <div id="productDropdown" class="product-combo-dropdown" style="display:none;"></div>
            </div>
            <div style="width:100px">
              <label class="form-label">Quantite</label>
              <input type="number" name="quantite" class="form-control" min="1" value="1" required>
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Ajouter</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div style="flex:1;min-width:320px">
    <div class="card mb-4">
      <div class="card-header"><i class="bi bi-cart3" style="color:var(--amber)"></i> Panier Devis</div>
      <div class="card-body">
        <?php if (empty($panier)): ?>
          <div class="empty-state" style="padding:30px 0"><i class="bi bi-cart"></i><p>Panier vide</p></div>
        <?php else: ?>
          <table class="table">
            <thead><tr><th>Produit</th><th>Qte</th><th>Total</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($panier as $item): ?>
              <tr>
                <td style="font-size:13px;font-weight:500"><?= htmlspecialchars($item['nom']) ?></td>
                <td><?= $item['quantite'] ?></td>
                <td style="color:var(--amber);font-weight:600"><?= number_format($item['prix_unitaire'] * $item['quantite'], 2, ',', ' ') ?></td>
                <td>
                  <form method="POST" action="<?= BASE_URL ?>/quotes/panier/retirer" style="display:inline">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                    <button class="btn btn-sm btn-danger"><i class="bi bi-x"></i></button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <div style="display:flex;justify-content:space-between;align-items:center;border-top:1px solid var(--border);padding-top:14px;margin-top:4px">
            <span style="color:var(--text-secondary);font-weight:600">Total TTC</span>
            <span style="font-size:24px;font-weight:800;color:var(--amber)"><?= number_format($total, 2, ',', ' ') ?> MAD</span>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!empty($panier)): ?>
    <div class="card">
      <div class="card-header"><i class="bi bi-person" style="color:var(--blue)"></i> Informations Client</div>
      <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/quotes/valider" id="quoteValidateForm">
          <?= Csrf::field() ?>

          <div class="form-field">
            <label class="form-label">Type de client *</label>
            <select name="client_type" id="clientTypeSelect" class="form-select">
              <option value="particulier" <?= $currentClientType === 'particulier' ? 'selected' : '' ?>>Particulier</option>
              <option value="entreprise" <?= $currentClientType === 'entreprise' ? 'selected' : '' ?>>Entreprise</option>
            </select>
          </div>

          <div class="form-field" style="position:relative">
            <label class="form-label" id="clientNomLabel"><?= $currentClientType === 'entreprise' ? 'Raison sociale *' : 'Nom du client *' ?></label>
            <input type="text" name="client_nom" id="clientNomInput" class="form-control" placeholder="Nom complet" value="<?= htmlspecialchars($draftData['client_nom'] ?? '') ?>" required autocomplete="off">
            <div id="entrepriseDropdown" class="product-combo-dropdown" style="display:none;"></div>
          </div>

          <div class="form-field">
            <label class="form-label">Telephone</label>
            <input type="text" name="client_telephone" class="form-control" placeholder="06 XX XX XX XX" value="<?= htmlspecialchars($draftData['client_telephone'] ?? '') ?>">
          </div>

          <div id="entrepriseFields" style="display:<?= $currentClientType === 'entreprise' ? 'block' : 'none' ?>">
            <div class="form-field">
              <label class="form-label">ICE *</label>
              <input type="text" name="client_ice" class="form-control" placeholder="Identifiant Commun de l'Entreprise" value="<?= htmlspecialchars($draftData['client_ice'] ?? '') ?>">
            </div>
            <div class="form-field">
              <label class="form-label">Adresse *</label>
              <textarea name="client_adresse" class="form-control" rows="2" placeholder="Adresse de l'entreprise"><?= htmlspecialchars($draftData['client_adresse'] ?? '') ?></textarea>
            </div>
          </div>

          <button type="submit" class="btn btn-success w-100" style="margin-top:8px"><i class="bi bi-file-earmark-check"></i> Valider le devis</button>
        </form>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<script>
(function () {
  var clientTypeSelect = document.getElementById('clientTypeSelect');
  var entrepriseFields = document.getElementById('entrepriseFields');
  var clientNomLabel   = document.getElementById('clientNomLabel');

  if (clientTypeSelect) {
    clientTypeSelect.addEventListener('change', function () {
      var isEntreprise = this.value === 'entreprise';
      if (entrepriseFields) entrepriseFields.style.display = isEntreprise ? 'block' : 'none';
      if (clientNomLabel) clientNomLabel.textContent = isEntreprise ? 'Raison sociale *' : 'Nom du client *';
    });
  }

  // Autocomplete produit (réutilise le même mécanisme que sales/create)
  var productCombo    = document.getElementById('productCombo');
  var productIdHidden = document.getElementById('productIdHidden');
  var productSelect   = document.getElementById('productSelect');
  var productDropdown = document.getElementById('productDropdown');
  var categoryFilter  = document.getElementById('categoryFilter');

  if (!productCombo || !productSelect || !productDropdown) return;

  function getOptions() {
    var cat = categoryFilter ? categoryFilter.value : '';
    var options = Array.from(productSelect.options).filter(function (o) {
      if (!o.value) return false;
      if (cat && o.dataset.category !== cat) return false;
      return true;
    });
    return options;
  }

  function showDropdown(query) {
    var options = getOptions().filter(function (o) {
      return !query || o.text.toLowerCase().indexOf(query.toLowerCase()) !== -1;
    });
    if (options.length === 0) { productDropdown.style.display = 'none'; return; }
    productDropdown.innerHTML = '';
    options.slice(0, 10).forEach(function (o) {
      var div = document.createElement('div');
      div.className = 'product-combo-item';
      div.textContent = o.text;
      div.dataset.value = o.value;
      div.addEventListener('mousedown', function (e) {
        e.preventDefault();
        productCombo.value = o.text;
        productIdHidden.value = o.value;
        productDropdown.style.display = 'none';
      });
      productDropdown.appendChild(div);
    });
    productDropdown.style.display = 'block';
  }

  productCombo.addEventListener('input', function () {
    productIdHidden.value = '';
    showDropdown(this.value);
  });
  productCombo.addEventListener('focus', function () { showDropdown(this.value); });
  productCombo.addEventListener('blur', function () {
    setTimeout(function () { productDropdown.style.display = 'none'; }, 150);
  });
  if (categoryFilter) {
    categoryFilter.addEventListener('change', function () {
      productCombo.value = '';
      productIdHidden.value = '';
      showDropdown('');
    });
  }
})();
</script>
