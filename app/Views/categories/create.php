<div class="topbar fade-in">
  <div><div class="page-title">Nouvelle Categorie</div><div class="page-subtitle">Ajouter une categorie</div></div>
  <a href="<?= BASE_URL ?>/categories" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
</div>
<div class="card fade-in" style="max-width:550px">
  <div class="card-header"><i class="bi bi-tags" style="color:var(--emerald)"></i> Informations</div>
  <div class="card-body">
    <form method="POST" action="<?= BASE_URL ?>/categories/store">
      <?= Csrf::field() ?>
      <div class="form-field"><label class="form-label">Nom *</label><input type="text" name="nom" class="form-control" required></div>
      <div class="form-field"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="3"></textarea></div>
      <div style="display:flex;gap:10px"><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Creer</button><a href="<?= BASE_URL ?>/categories" class="btn btn-secondary">Annuler</a></div>
    </form>
  </div>
</div>
