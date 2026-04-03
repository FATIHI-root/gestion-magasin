<div class="topbar fade-in">
  <div><div class="page-title">Modifier Utilisateur</div><div class="page-subtitle"><?= htmlspecialchars($user->getPrenom().' '.$user->getNom()) ?></div></div>
  <a href="<?= BASE_URL ?>/users" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
</div>
<div class="card fade-in" style="max-width:600px">
  <div class="card-header"><i class="bi bi-pencil" style="color:var(--amber)"></i> Modifier</div>
  <div class="card-body">
    <form method="POST" action="<?= BASE_URL ?>/users/<?= $user->getId() ?>/update">
      <?= Csrf::field() ?>
      <div class="form-row">
        <div class="form-field"><label class="form-label">Nom *</label><input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($user->getNom()) ?>" required></div>
        <div class="form-field"><label class="form-label">Prenom *</label><input type="text" name="prenom" class="form-control" value="<?= htmlspecialchars($user->getPrenom()) ?>" required></div>
      </div>
      <div class="form-row">
        <div class="form-field"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user->getEmail()) ?>" required></div>
        <div class="form-field"><label class="form-label">Nom d'utilisateur</label><input type="text" name="username" class="form-control" value="<?= htmlspecialchars($user->getUsername() ?? '') ?>" placeholder="ex: yasser.fatihi (optionnel)" pattern="[a-zA-Z0-9._-]{3,30}"></div>
      </div>
      <div class="form-row">
        <div class="form-field">
          <label class="form-label">Nouveau mot de passe</label>
          <input type="password" name="password" class="form-control" placeholder="Laisser vide pour ne pas changer">
        </div>
      </div>
      <div class="form-row">
        <div class="form-field">
          <label class="form-label">Role</label>
          <select name="role" id="roleSelect" class="form-select">
            <option value="vendeur" <?= $user->getRole()==='vendeur'?'selected':'' ?>>Vendeur</option>
            <option value="admin" <?= $user->getRole()==='admin'?'selected':'' ?>>Admin</option>
            <option value="fournisseur" <?= $user->getRole()==='fournisseur'?'selected':'' ?>>Fournisseur</option>
          </select>
        </div>
        <div class="form-field">
          <label class="form-label">Statut</label>
          <select name="is_active" class="form-select">
            <option value="1" <?= $user->getIsActive()?'selected':'' ?>>Actif</option>
            <option value="0" <?= !$user->getIsActive()?'selected':'' ?>>Inactif</option>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-field" id="supplierField" style="display:none">
          <label class="form-label">Fournisseur associe</label>
          <select name="supplier_id" class="form-select">
            <option value="">-- Choisir un fournisseur --</option>
            <?php foreach ($suppliers as $s): ?>
              <option value="<?= $s->getId() ?>" <?= $user->getSupplierId() == $s->getId() ? 'selected' : '' ?>><?= htmlspecialchars($s->getNom()) ?> (<?= htmlspecialchars($s->getEmail()) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div style="display:flex;gap:10px;margin-top:8px">
        <button type="submit" class="btn btn-warning"><i class="bi bi-check-lg"></i> Modifier</button>
        <a href="<?= BASE_URL ?>/users" class="btn btn-secondary">Annuler</a>
      </div>
    </form>
  </div>
</div>
