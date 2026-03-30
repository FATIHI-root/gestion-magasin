<div class="topbar fade-in"><div><div class="page-title">Modifier Fournisseur</div><div class="page-subtitle"><?= htmlspecialchars($supplier->getNom()) ?></div></div><a href="<?= BASE_URL ?>/suppliers" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Retour</a></div>
<div class="card fade-in" style="max-width:600px">
  <div class="card-header"><i class="bi bi-pencil" style="color:var(--amber)"></i> Modifier</div>
  <div class="card-body">
    <form method="POST" action="<?= BASE_URL ?>/suppliers/<?= $supplier->getId() ?>/update">
      <?= Csrf::field() ?>
      <div class="form-row"><div class="form-field"><label class="form-label">Nom *</label><input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($supplier->getNom()) ?>" required></div><div class="form-field"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" value="<?= htmlspecialchars($supplier->getEmail()) ?>" required></div></div>
      <div class="form-row"><div class="form-field"><label class="form-label">Telephone</label><input type="text" name="telephone" class="form-control" value="<?= htmlspecialchars($supplier->getTelephone()) ?>"></div><div class="form-field"><label class="form-label">Adresse</label><input type="text" name="adresse" class="form-control" value="<?= htmlspecialchars($supplier->getAdresse()) ?>"></div></div>
      <div style="display:flex;gap:10px"><button type="submit" class="btn btn-warning"><i class="bi bi-check-lg"></i> Modifier</button><a href="<?= BASE_URL ?>/suppliers" class="btn btn-secondary">Annuler</a></div>
    </form>
  </div>
</div>
