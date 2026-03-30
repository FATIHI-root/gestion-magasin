<?php
$draftSnapshot = [
    'items' => array_values($panier ?? []),
    'total' => (float) ($total ?? 0),
    'updated_at' => date('c'),
];

$draftData = $draftData ?? [];
$currentDraftId = (int)($draftSale['id'] ?? 0);
$currentClientType = ($draftData['client_type'] ?? 'particulier') === 'entreprise' ? 'entreprise' : 'particulier';
$currentPaymentMode = $draftData['mode_paiement'] ?? (($draftSale['mode_paiement'] ?? 'cash') ?: 'cash');
$currentChequeNumber = $draftData['numero_cheque'] ?? ($draftSale['numero_cheque'] ?? '');
$currentPaymentMode2 = $draftData['mode_paiement_2'] ?? ($draftSale['mode_paiement_2'] ?? '');
$currentChequeNumber2 = $draftData['numero_cheque_2'] ?? ($draftSale['numero_cheque_2'] ?? '');
$currentSecondAmount = (float)($draftData['montant_paiement_2'] ?? ($draftSale['montant_paiement_2'] ?? 0));
$currentIsSplitPayment = !empty($currentPaymentMode2) && $currentSecondAmount > 0;
$currentFirstAmount = max((float)$total - $currentSecondAmount, 0);
?>

<div class="topbar fade-in">
  <div>
    <div class="page-title">Nouvelle Vente</div>
    <div class="page-subtitle">Constituer le panier client</div>
  </div>
  <a href="<?= BASE_URL ?>/sales" class="btn btn-secondary" data-sales-exit><i class="bi bi-arrow-left"></i> Retour</a>
</div>

<div
  class="row fade-in"
  style="align-items:flex-start"
  data-sales-create-page
  data-add-url="<?= BASE_URL ?>/sales/panier"
  data-remove-url="<?= BASE_URL ?>/sales/panier/retirer"
  data-clear-url="<?= BASE_URL ?>/sales/panier/vider"
  data-save-draft-url="<?= BASE_URL ?>/sales/draft/client"
  data-sales-index-url="<?= BASE_URL ?>/sales"
  data-csrf-token="<?= htmlspecialchars(Session::get('csrf_token') ?? '') ?>"
  data-entreprise-search-url="<?= BASE_URL ?>/api/entreprises/search">

  <script id="salesDraftSnapshot" type="application/json"><?= json_encode($draftSnapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script>

  <div style="flex:2;min-width:300px">
    <?php if ($currentDraftId > 0): ?>
      <div class="card mb-4">
        <div class="card-body" style="padding:14px 18px;display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap">
          <div>
            <div style="font-weight:700">Brouillon BDD #<?= $currentDraftId ?></div>
            <div style="font-size:12px;color:var(--text-muted)">Cette vente en cours est sauvegardee en base et peut etre reprise depuis le tableau.</div>
          </div>
          <div>
            <span class="badge badge-warning">En cours</span>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <div class="card mb-4">
      <div class="card-header"><i class="bi bi-box-seam" style="color:var(--emerald)"></i> Ajouter un produit</div>
      <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/sales/panier" id="saleAddForm">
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
              <!-- Source de données cachée (non soumise) -->
              <select id="productSelect" style="display:none" aria-hidden="true" tabindex="-1">
                <option value="">-- Choisir --</option>
                <?php foreach ($products as $p): ?>
                  <?php if (!$p->isEnRupture()): ?>
                  <option value="<?= $p->getId() ?>" data-category="<?= $p->getCategoryId() ?>">
                    <?= htmlspecialchars($p->getNom()) ?> — <?= formatPrix($p->getPrixVente()) ?> (Stock: <?= $p->getQuantiteStock() ?>)
                  </option>
                  <?php endif; ?>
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
      <div class="card-header"><i class="bi bi-cart3" style="color:var(--amber)"></i> Panier</div>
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
                  <form method="POST" action="<?= BASE_URL ?>/sales/panier/retirer" style="display:inline" class="sale-remove-form">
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
            <span id="saleTotalValue" data-total="<?= htmlspecialchars((string)$total) ?>" style="font-size:24px;font-weight:800;color:var(--amber)"><?= number_format($total, 2, ',', ' ') ?> MAD</span>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!empty($panier)): ?>
    <div class="card">
      <div class="card-header"><i class="bi bi-person" style="color:var(--blue)"></i> Informations Client</div>
      <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/sales/valider" id="saleValidateForm" data-sale-total="<?= htmlspecialchars((string)$total) ?>">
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

          <div class="form-field">
            <label class="form-label">Mode de paiement principal *</label>
            <select name="mode_paiement" id="paymentModeSelect" class="form-select">
              <option value="cash" <?= $currentPaymentMode === 'cash' ? 'selected' : '' ?>>Cash</option>
              <option value="carte_bancaire" <?= $currentPaymentMode === 'carte_bancaire' ? 'selected' : '' ?>>Carte bancaire</option>
              <option value="cheque" <?= $currentPaymentMode === 'cheque' ? 'selected' : '' ?>>Cheque</option>
              <option value="virement" <?= $currentPaymentMode === 'virement' ? 'selected' : '' ?>>Virement</option>
            </select>
            <div id="cashRestrictionHelp" style="display:none;font-size:12px;color:var(--danger);margin-top:6px">
              Pour une entreprise au-dela de 5000 MAD, le paiement cash est interdit.
            </div>
          </div>

          <div id="chequeFields" style="display:<?= $currentPaymentMode === 'cheque' ? 'block' : 'none' ?>">
            <div class="form-field">
              <label class="form-label">Numero de cheque *</label>
              <input type="text" name="numero_cheque" id="chequeNumberInput" class="form-control" placeholder="Numero de cheque" value="<?= htmlspecialchars($currentChequeNumber) ?>">
            </div>
          </div>

          <div class="form-field" style="margin-top:12px">
            <label style="display:flex;gap:10px;align-items:center;font-weight:600;cursor:pointer">
              <input type="checkbox" name="paiement_fractionne" id="splitPaymentToggle" value="1" <?= $currentIsSplitPayment ? 'checked' : '' ?>>
              Paiement partiel / mixte
            </label>
            <div style="font-size:12px;color:var(--text-muted);margin-top:6px">Exemple : une partie en cash et le reste par carte bancaire.</div>
          </div>

          <div id="splitPaymentFields" style="display:<?= $currentIsSplitPayment ? 'block' : 'none' ?>">
            <div class="form-row">
              <div class="form-field">
                <label class="form-label">Montant mode principal</label>
                <input type="text" id="primaryAmountPreview" class="form-control" value="<?= number_format($currentFirstAmount, 2, ',', ' ') ?> MAD" readonly>
                <input type="hidden" name="montant_paiement_1" id="primaryAmountHidden" value="<?= htmlspecialchars(number_format($currentFirstAmount, 2, '.', '')) ?>">
              </div>
              <div class="form-field">
                <label class="form-label">Deuxieme mode *</label>
                <select name="mode_paiement_2" id="paymentModeSelect2" class="form-select">
                  <option value="">-- Choisir --</option>
                  <option value="cash" <?= $currentPaymentMode2 === 'cash' ? 'selected' : '' ?>>Cash</option>
                  <option value="carte_bancaire" <?= $currentPaymentMode2 === 'carte_bancaire' ? 'selected' : '' ?>>Carte bancaire</option>
                  <option value="cheque" <?= $currentPaymentMode2 === 'cheque' ? 'selected' : '' ?>>Cheque</option>
                  <option value="virement" <?= $currentPaymentMode2 === 'virement' ? 'selected' : '' ?>>Virement</option>
                </select>
              </div>
            </div>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label">Montant deuxieme mode *</label>
                <input type="number" step="0.01" min="0.01" name="montant_paiement_2" id="secondaryAmountInput" class="form-control" value="<?= $currentSecondAmount > 0 ? htmlspecialchars(number_format($currentSecondAmount, 2, '.', '')) : '' ?>" placeholder="Montant du second paiement">
              </div>
              <div class="form-field" id="chequeFields2" style="display:<?= $currentPaymentMode2 === 'cheque' ? 'block' : 'none' ?>">
                <label class="form-label">Numero de cheque 2 *</label>
                <input type="text" name="numero_cheque_2" id="chequeNumberInput2" class="form-control" placeholder="Numero du deuxieme cheque" value="<?= htmlspecialchars($currentChequeNumber2) ?>">
              </div>
            </div>
            <div style="font-size:12px;color:var(--text-muted);margin-top:6px">
              Le deuxieme montant doit etre inferieur au total. Le reste sera affecte automatiquement au mode principal.
            </div>
          </div>

          <button type="submit" class="btn btn-primary w-100" style="margin-top:8px"><i class="bi bi-check-circle"></i> Valider la vente</button>
        </form>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>
