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
        <i class="bi bi-shield-lock"></i> Mot de passe oublié
      </span>
    </div>

    <!-- Alertes -->
    <?php $error = Session::getFlash('error'); if ($error): ?>
      <div class="alert alert-danger login-v2__alert"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php $success = Session::getFlash('success'); if ($success): ?>
      <div class="alert login-v2__alert" style="background:rgba(16,185,129,.15);border:1px solid rgba(16,185,129,.35);color:#10b981;border-radius:10px;padding:12px 16px;font-size:14px;display:flex;align-items:flex-start;gap:8px;">
        <i class="bi bi-check-circle-fill" style="margin-top:2px;flex-shrink:0;"></i>
        <span><?= htmlspecialchars($success) ?></span>
      </div>
    <?php endif; ?>

    <?php if (!$success): ?>
    <p style="color:rgba(255,255,255,.65);font-size:13px;margin:0 0 20px;line-height:1.6;text-align:center;">
      Entrez votre adresse email et nous vous enverrons un lien pour réinitialiser votre mot de passe.
    </p>

    <form method="POST" action="<?= BASE_URL ?>/forgot-password" class="login-v2__form">
      <?= Csrf::field() ?>

      <label class="login-v2__field">
        <span class="login-v2__icon"><i class="bi bi-at"></i></span>
        <input type="email" name="email" class="login-v2__input"
               placeholder="Votre adresse email" required autofocus
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      </label>

      <button type="submit" class="login-v2__submit">
        <i class="bi bi-send" style="margin-right:6px;"></i>Envoyer le lien
      </button>
    </form>
    <?php endif; ?>

    <div style="text-align:center;margin-top:20px;">
      <a href="<?= BASE_URL ?>/login"
         style="color:rgba(255,255,255,.55);font-size:13px;text-decoration:none;display:inline-flex;align-items:center;gap:5px;">
        <i class="bi bi-arrow-left"></i> Retour à la connexion
      </a>
    </div>
  </div>
</div>
