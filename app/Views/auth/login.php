<?php $brand = storeSettings(); $brandName = trim((string)($brand['store_name'] ?? 'Gestion Magasin')) ?: 'Gestion Magasin'; $brandLogo = trim((string)($brand['logo_path'] ?? '')); ?>
<div class="login-v2">
  <div class="login-v2__glow login-v2__glow--one" aria-hidden="true"></div>
  <div class="login-v2__glow login-v2__glow--two" aria-hidden="true"></div>
  <div class="login-v2__grid" aria-hidden="true"></div>

  <div class="login-v2__card">
    <div class="login-v2__mark" aria-hidden="true">
      <?php if ($brandLogo !== ''): ?>
        <img src="<?= asset($brandLogo) ?>" alt="<?= htmlspecialchars($brandName) ?>" style="max-width:72px;max-height:72px;border-radius:18px;object-fit:contain;background:#fff;padding:8px;">
      <?php else: ?>
        <span></span>
        <span></span>
        <span></span>
        <span></span>
      <?php endif; ?>
    </div>

    <div style="text-align:center;margin-bottom:18px;">
      <strong style="font-size:22px;display:block;margin-bottom:6px;"><?= htmlspecialchars($brandName) ?></strong>
      <small style="color:rgba(255,255,255,.7);">Connexion a l'espace de gestion</small>
    </div>

    <?php $error = Session::getFlash('error'); if ($error): ?>
      <div class="alert alert-danger login-v2__alert"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="<?= BASE_URL ?>/login" class="login-v2__form">
      <?= Csrf::field() ?>

      <label class="login-v2__field">
        <span class="login-v2__icon"><i class="bi bi-person"></i></span>
        <input type="text" name="identifier" class="login-v2__input" placeholder="Email ou nom d'utilisateur" required autofocus autocomplete="username">
      </label>

      <label class="login-v2__field login-v2__field--password">
        <span class="login-v2__icon"><i class="bi bi-lock"></i></span>
        <input type="password" name="password" class="login-v2__input" placeholder="Mot de passe" required id="loginPassword">
        <button type="button" class="login-v2__toggle" data-password-toggle="loginPassword" aria-label="Afficher le mot de passe">
          <i class="bi bi-eye"></i>
        </button>
      </label>

      <button type="submit" class="login-v2__submit">Login</button>
    </form>

    <div style="text-align:center;margin-top:18px;">
      <a href="<?= BASE_URL ?>/forgot-password"
         style="color:rgba(255,255,255,.50);font-size:13px;text-decoration:none;transition:color .2s;"
         onmouseover="this.style.color='rgba(255,255,255,.85)'"
         onmouseout="this.style.color='rgba(255,255,255,.50)'">
        <i class="bi bi-question-circle" style="margin-right:4px;"></i>Mot de passe oublié ?
      </a>
    </div>
  </div>
</div>
