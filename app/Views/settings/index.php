<?php
$settings = $settings ?? [];
$profile = companyProfile();
$old = Session::getFlash('old') ?? [];
$formErrors = Session::getFlash('form_errors') ?? [];

$get = static function (string $key, string $fallback = '') use ($settings, $old): string {
    $value = $old[$key] ?? ($settings[$key] ?? $fallback);
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};

$fieldError = static function (string $key) use ($formErrors): string {
    return isset($formErrors[$key]) ? htmlspecialchars((string)$formErrors[$key], ENT_QUOTES, 'UTF-8') : '';
};

$hasError = static function (string $key) use ($formErrors): bool {
    return isset($formErrors[$key]);
};

$logoPath = $settings['logo_path'] ?? '';
$logoUrl = $logoPath ? asset($logoPath) : '';
$capitalCurrency = $old['company_capital_currency'] ?? ($settings['company_capital_currency'] ?? 'MAD');
?>

<div class="topbar fade-in">
  <div>
    <div class="page-title">Gestion magasin</div>
    <div class="page-subtitle">Parametres du site, informations societe et logo</div>
  </div>
  <a href="<?= BASE_URL ?>/" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
</div>

<div class="card fade-in">
  <div class="card-header">
    <i class="bi bi-shop-window" style="color:var(--primary)"></i>
    Identite du magasin
  </div>

  <div class="card-body">
    <form method="POST" action="<?= BASE_URL ?>/settings/update" enctype="multipart/form-data">
      <?= Csrf::field() ?>

      <div class="form-row">
        <div class="form-field">
          <label class="form-label">Nom du magasin *</label>
          <input type="text" name="store_name" class="form-control <?= $hasError('store_name') ? 'is-invalid' : '' ?>" value="<?= $get('store_name', storeName()) ?>" required>
          <?php if ($hasError('store_name')): ?><small class="text-danger"><?= $fieldError('store_name') ?></small><?php endif; ?>
        </div>

        <div class="form-field">
          <label class="form-label">Slogan / sous-titre *</label>
          <input type="text" name="store_tagline" class="form-control <?= $hasError('store_tagline') ? 'is-invalid' : '' ?>" value="<?= $get('store_tagline', storeTagline()) ?>" required>
          <?php if ($hasError('store_tagline')): ?><small class="text-danger"><?= $fieldError('store_tagline') ?></small><?php endif; ?>
        </div>
      </div>

      <div class="form-row">
        <div class="form-field">
          <label class="form-label">Raison sociale *</label>
          <input type="text" name="company_name" class="form-control <?= $hasError('company_name') ? 'is-invalid' : '' ?>" value="<?= $get('company_name', $profile['name'] ?? '') ?>" required>
          <?php if ($hasError('company_name')): ?><small class="text-danger"><?= $fieldError('company_name') ?></small><?php endif; ?>
        </div>

        <div class="form-field">
          <label class="form-label">Forme juridique *</label>
          <input type="text" name="company_legal_form" class="form-control <?= $hasError('company_legal_form') ? 'is-invalid' : '' ?>" value="<?= $get('company_legal_form', $profile['legal_form'] ?? '') ?>" required>
          <?php if ($hasError('company_legal_form')): ?><small class="text-danger"><?= $fieldError('company_legal_form') ?></small><?php endif; ?>
        </div>
      </div>

      <div class="form-row">
        <div class="form-field">
          <label class="form-label">Adresse *</label>
          <textarea name="company_address" class="form-control <?= $hasError('company_address') ? 'is-invalid' : '' ?>" rows="3" required><?= $get('company_address', $profile['address'] ?? '') ?></textarea>
          <?php if ($hasError('company_address')): ?><small class="text-danger"><?= $fieldError('company_address') ?></small><?php endif; ?>
        </div>

        <div class="form-field">
          <label class="form-label">Ville *</label>
          <input type="text" name="company_city" class="form-control <?= $hasError('company_city') ? 'is-invalid' : '' ?>" value="<?= $get('company_city', $profile['city'] ?? '') ?>" required>
          <?php if ($hasError('company_city')): ?><small class="text-danger"><?= $fieldError('company_city') ?></small><?php endif; ?>
        </div>
      </div>

      <div class="form-row">
        <div class="form-field">
          <label class="form-label">Telephone *</label>
          <input type="text" name="company_phone" class="form-control <?= $hasError('company_phone') ? 'is-invalid' : '' ?>" value="<?= $get('company_phone', $profile['phone'] ?? '') ?>" required>
          <?php if ($hasError('company_phone')): ?><small class="text-danger"><?= $fieldError('company_phone') ?></small><?php endif; ?>
        </div>

        <div class="form-field">
          <label class="form-label">Email *</label>
          <input type="email" name="company_email" class="form-control <?= $hasError('company_email') ? 'is-invalid' : '' ?>" value="<?= $get('company_email', $profile['email'] ?? '') ?>" required>
          <?php if ($hasError('company_email')): ?><small class="text-danger"><?= $fieldError('company_email') ?></small><?php endif; ?>
        </div>
      </div>

      <div class="form-row">
        <div class="form-field">
          <label class="form-label">ICE *</label>
          <input type="text" name="company_ice" class="form-control <?= $hasError('company_ice') ? 'is-invalid' : '' ?>" value="<?= $get('company_ice', $profile['ice'] ?? '') ?>" required>
          <?php if ($hasError('company_ice')): ?><small class="text-danger"><?= $fieldError('company_ice') ?></small><?php endif; ?>
        </div>

        <div class="form-field">
          <label class="form-label">IF *</label>
          <input type="text" name="company_if" class="form-control <?= $hasError('company_if') ? 'is-invalid' : '' ?>" value="<?= $get('company_if', $profile['if'] ?? '') ?>" required>
          <?php if ($hasError('company_if')): ?><small class="text-danger"><?= $fieldError('company_if') ?></small><?php endif; ?>
        </div>
      </div>

      <div class="form-row">
        <div class="form-field">
          <label class="form-label">RC *</label>
          <input type="text" name="company_rc" class="form-control <?= $hasError('company_rc') ? 'is-invalid' : '' ?>" value="<?= $get('company_rc', $profile['rc'] ?? '') ?>" required>
          <?php if ($hasError('company_rc')): ?><small class="text-danger"><?= $fieldError('company_rc') ?></small><?php endif; ?>
        </div>

        <div class="form-field">
          <label class="form-label">Patente / TP *</label>
          <input type="text" name="company_patente" class="form-control <?= $hasError('company_patente') ? 'is-invalid' : '' ?>" value="<?= $get('company_patente', $profile['patente'] ?? '') ?>" required>
          <?php if ($hasError('company_patente')): ?><small class="text-danger"><?= $fieldError('company_patente') ?></small><?php endif; ?>
        </div>
      </div>

      <div class="form-row">
        <div class="form-field">
          <label class="form-label">CNSS *</label>
          <input type="text" name="company_cnss" class="form-control <?= $hasError('company_cnss') ? 'is-invalid' : '' ?>" value="<?= $get('company_cnss', $profile['cnss'] ?? '') ?>" required>
          <?php if ($hasError('company_cnss')): ?><small class="text-danger"><?= $fieldError('company_cnss') ?></small><?php endif; ?>
        </div>

        <div class="form-field">
          <label class="form-label">Capital *</label>
          <div style="display:flex; gap:10px; align-items:flex-start; flex-wrap:wrap;">
            <input type="number" step="0.01" min="0" name="company_capital" class="form-control <?= $hasError('company_capital') ? 'is-invalid' : '' ?>" value="<?= $get('company_capital', $profile['capital'] ?? '') ?>" required style="flex:1; min-width:220px;">
            <select name="company_capital_currency" class="form-control <?= $hasError('company_capital_currency') ? 'is-invalid' : '' ?>" required style="width:140px;">
              <option value="">Devise</option>
              <option value="MAD" <?= $capitalCurrency === 'MAD' ? 'selected' : '' ?>>MAD</option>
              <option value="EUR" <?= $capitalCurrency === 'EUR' ? 'selected' : '' ?>>EUR</option>
              <option value="USD" <?= $capitalCurrency === 'USD' ? 'selected' : '' ?>>USD</option>
              <option value="GBP" <?= $capitalCurrency === 'GBP' ? 'selected' : '' ?>>GBP</option>
            </select>
          </div>
          <?php if ($hasError('company_capital')): ?><small class="text-danger"><?= $fieldError('company_capital') ?></small><?php endif; ?>
          <?php if ($hasError('company_capital_currency')): ?><small class="text-danger"><?= $fieldError('company_capital_currency') ?></small><?php endif; ?>
        </div>
      </div>

      <div class="form-row">
        <div class="form-field">
          <label class="form-label">Banque *</label>
          <input type="text" name="company_bank" class="form-control <?= $hasError('company_bank') ? 'is-invalid' : '' ?>" value="<?= $get('company_bank', $profile['bank'] ?? '') ?>" required>
          <?php if ($hasError('company_bank')): ?><small class="text-danger"><?= $fieldError('company_bank') ?></small><?php endif; ?>
        </div>

        <div class="form-field">
          <label class="form-label">RIB *</label>
          <input type="text" name="company_rib" class="form-control <?= $hasError('company_rib') ? 'is-invalid' : '' ?>" value="<?= $get('company_rib', $profile['rib'] ?? '') ?>" required>
          <?php if ($hasError('company_rib')): ?><small class="text-danger"><?= $fieldError('company_rib') ?></small><?php endif; ?>
        </div>
      </div>

      <div class="form-row settings-logo-row">
        <div class="form-field">
          <label class="form-label">Logo du magasin</label>
          <input type="file" name="company_logo" class="form-control <?= $hasError('company_logo') ? 'is-invalid' : '' ?>" accept="image/png,image/jpeg,image/webp,image/svg+xml">
          <small class="form-help">PNG, JPG, WEBP ou SVG — max 6 Mo.</small>
          <?php if ($hasError('company_logo')): ?><small class="text-danger"><?= $fieldError('company_logo') ?></small><?php endif; ?>

          <?php if ($logoUrl): ?>
            <label style="margin-top:10px;display:inline-flex;align-items:center;gap:8px;">
              <input type="checkbox" name="remove_logo" value="1"> Supprimer le logo actuel
            </label>
          <?php endif; ?>
        </div>

        <div class="form-field">
          <label class="form-label">Aperçu</label>
          <div class="settings-logo-preview">
            <?php if ($logoUrl): ?>
              <img src="<?= htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Logo du magasin">
            <?php else: ?>
              <div class="settings-logo-placeholder">
                <i class="bi bi-image"></i>
                <span>Aucun logo configuré</span>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div style="display:flex;gap:10px;flex-wrap:wrap">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Enregistrer</button>
        <a href="<?= BASE_URL ?>/" class="btn btn-secondary">Annuler</a>
      </div>
    </form>
  </div>
</div>