<div class="topbar fade-in"><div><div class="page-title">Nouveau Fournisseur</div></div><a href="<?= BASE_URL ?>/suppliers" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Retour</a></div>
<div class="card fade-in" style="max-width:600px">
  <div class="card-header"><i class="bi bi-truck" style="color:var(--emerald)"></i> Informations</div>
  <div class="card-body">
    <form method="POST" action="<?= BASE_URL ?>/suppliers/store">
      <?= Csrf::field() ?>
      <div class="form-row"><div class="form-field"><label class="form-label">Nom *</label><input type="text" name="nom" class="form-control" required></div><div class="form-field"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" required></div></div>
      <div class="form-row"><div class="form-field"><label class="form-label">Telephone</label><input type="text" name="telephone" class="form-control"></div><div class="form-field"><label class="form-label">Adresse</label><input type="text" name="adresse" class="form-control"></div></div>
      <div style="display:flex;gap:10px"><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Creer</button><a href="<?= BASE_URL ?>/suppliers" class="btn btn-secondary">Annuler</a></div>
    </form>
  </div>
</div>
