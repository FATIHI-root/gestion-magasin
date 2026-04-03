<div class="topbar fade-in">
  <div><div class="page-title">Nouvel Utilisateur</div><div class="page-subtitle">Creer un compte</div></div>
  <a href="<?= BASE_URL ?>/users" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
</div>
<div class="card fade-in" style="max-width:600px">
  <div class="card-header"><i class="bi bi-person-plus" style="color:var(--emerald)"></i> Creer un compte</div>
  <div class="card-body">
    <form method="POST" action="<?= BASE_URL ?>/users/store">
      <?= Csrf::field() ?>
      <div class="form-row">
        <div class="form-field"><label class="form-label">Nom *</label><input type="text" name="nom" class="form-control" required></div>
        <div class="form-field"><label class="form-label">Prenom *</label><input type="text" name="prenom" class="form-control" required></div>
      </div>
      <div class="form-row">
        <div class="form-field"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" required></div>
        <div class="form-field"><label class="form-label">Nom d'utilisateur</label><input type="text" name="username" class="form-control" placeholder="ex: yasser.fatihi (optionnel)" pattern="[a-zA-Z0-9._-]{3,30}"></div>
      </div>
      <div class="form-row">
        <div class="form-field"><label class="form-label">Mot de passe *</label><input type="password" name="password" class="form-control" required></div>
      </div>
      <div class="form-row">
        <div class="form-field">
          <label class="form-label">Role *</label>
          <select name="role" id="roleSelect" class="form-select">
            <option value="vendeur">Vendeur</option>
            <option value="admin">Admin</option>
            <option value="fournisseur">Fournisseur</option>
          </select>
        </div>
        <div class="form-field" id="supplierField" style="display:none">
          <label class="form-label">Fournisseur associe *</label>
          <select name="supplier_id" class="form-select">
            <option value="">-- Choisir un fournisseur --</option>
            <?php foreach ($suppliers as $s): ?>
              <option value="<?= $s->getId() ?>"><?= htmlspecialchars($s->getNom()) ?> (<?= htmlspecialchars($s->getEmail()) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div style="display:flex;gap:10px;margin-top:8px">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Creer</button>
        <a href="<?= BASE_URL ?>/users" class="btn btn-secondary">Annuler</a>
      </div>
    </form>
  </div>
</div>
