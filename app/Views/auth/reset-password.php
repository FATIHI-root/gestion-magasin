<?php $brand = storeSettings(); $brandName = trim((string)($brand['store_name'] ?? 'Gestion Magasin')) ?: 'Gestion Magasin'; $brandLogo = trim((string)($brand['logo_path'] ?? '')); ?>
<div class="login-v2">
  <div class="login-v2__glow login-v2__glow--one" aria-hidden="true"></div>
  <div class="login-v2__glow login-v2__glow--two" aria-hidden="true"></div>
  <div class="login-v2__grid" aria-hidden="true"></div>

  <div class="login-v2__card">
    <!-- Logo / marque -->
    <div class="login-v2__mark" aria-hidden="true">
      <?php if ($brandLogo !== ''): ?>
        <img src="<?= asset($brandLogo) ?>" alt="<?= htmlspecialchars($brandName) ?>"
             style="max-width:72px;max-height:72px;border-radius:18px;object-fit:contain;background:#fff;padding:8px;">
      <?php else: ?>
        <span></span><span></span><span></span><span></span>
      <?php endif; ?>
    </div>

    <div style="text-align:center;margin-bottom:24px;">
      <strong style="font-size:20px;display:block;margin-bottom:6px;"><?= htmlspecialchars($brandName) ?></strong>
      <span style="display:inline-flex;align-items:center;gap:7px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.15);border-radius:30px;padding:5px 14px;font-size:12px;color:rgba(255,255,255,.8);">
        <i class="bi bi-key"></i> Nouveau mot de passe
      </span>
    </div>

    <!-- Alertes -->
    <?php $error = Session::getFlash('error'); if ($error): ?>
      <div class="alert alert-danger login-v2__alert"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <p style="color:rgba(255,255,255,.65);font-size:13px;margin:0 0 20px;line-height:1.6;text-align:center;">
      Choisissez un nouveau mot de passe sécurisé d'au moins 8 caractères.
    </p>

    <form method="POST" action="<?= BASE_URL ?>/reset-password" class="login-v2__form" id="resetForm">
      <?= Csrf::field() ?>
      <input type="hidden" name="token" value="<?= htmlspecialchars($token ?? '') ?>">

      <!-- Nouveau mot de passe -->
      <label class="login-v2__field login-v2__field--password">
        <span class="login-v2__icon"><i class="bi bi-lock"></i></span>
        <input type="password" name="password" class="login-v2__input"
               placeholder="Nouveau mot de passe" required id="newPassword"
               minlength="8" autocomplete="new-password">
        <button type="button" class="login-v2__toggle" data-password-toggle="newPassword" aria-label="Afficher">
          <i class="bi bi-eye"></i>
        </button>
      </label>

      <!-- Confirmation -->
      <label class="login-v2__field login-v2__field--password">
        <span class="login-v2__icon"><i class="bi bi-lock-fill"></i></span>
        <input type="password" name="password_confirm" class="login-v2__input"
               placeholder="Confirmer le mot de passe" required id="confirmPassword"
               minlength="8" autocomplete="new-password">
        <button type="button" class="login-v2__toggle" data-password-toggle="confirmPassword" aria-label="Afficher">
          <i class="bi bi-eye"></i>
        </button>
      </label>

      <!-- Indicateur de force -->
      <div id="pwStrength" style="margin:-8px 0 14px;height:4px;border-radius:4px;background:rgba(255,255,255,.12);overflow:hidden;">
        <div id="pwStrengthBar" style="height:100%;width:0;border-radius:4px;transition:width .3s,background .3s;"></div>
      </div>
      <div id="pwStrengthLabel" style="font-size:11px;color:rgba(255,255,255,.45);margin:-8px 0 14px;text-align:right;min-height:14px;"></div>

      <button type="submit" class="login-v2__submit">
        <i class="bi bi-check-circle" style="margin-right:6px;"></i>Enregistrer le mot de passe
      </button>
    </form>

    <div style="text-align:center;margin-top:20px;">
      <a href="<?= BASE_URL ?>/login"
         style="color:rgba(255,255,255,.55);font-size:13px;text-decoration:none;display:inline-flex;align-items:center;gap:5px;">
        <i class="bi bi-arrow-left"></i> Retour à la connexion
      </a>
    </div>
  </div>
</div>

<script>
(function () {
  var pw    = document.getElementById('newPassword');
  var bar   = document.getElementById('pwStrengthBar');
  var label = document.getElementById('pwStrengthLabel');

  function strength(v) {
    var score = 0;
    if (v.length >= 8)  score++;
    if (v.length >= 12) score++;
    if (/[A-Z]/.test(v)) score++;
    if (/[0-9]/.test(v)) score++;
    if (/[^A-Za-z0-9]/.test(v)) score++;
    return score;
  }

  if (pw) {
    pw.addEventListener('input', function () {
      var s = strength(this.value);
      var pct   = ['0%','25%','45%','65%','85%','100%'][s];
      var color = ['#ef4444','#f97316','#eab308','#22c55e','#10b981'][Math.max(0,s-1)] || 'transparent';
      var text  = ['','Trop court','Faible','Moyen','Fort','Très fort'][s];
      bar.style.width      = pct;
      bar.style.background = color;
      label.textContent    = this.value ? text : '';
      label.style.color    = color;
    });
  }

  // Vérification concordance à la soumission
  var form = document.getElementById('resetForm');
  var conf = document.getElementById('confirmPassword');
  if (form && pw && conf) {
    form.addEventListener('submit', function (e) {
      if (pw.value !== conf.value) {
        e.preventDefault();
        conf.setCustomValidity('Les mots de passe ne correspondent pas.');
        conf.reportValidity();
      } else {
        conf.setCustomValidity('');
      }
    });
    conf.addEventListener('input', function () {
      this.setCustomValidity('');
    });
  }
})();
</script>
