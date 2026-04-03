<div class="topbar fade-in"><div><div class="page-title">Utilisateurs</div><div class="page-subtitle">Gestion des comptes</div></div><a href="<?= BASE_URL ?>/users/create" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Ajouter</a></div>
<div class="card mb-4 fade-in">
  <div class="card-body" style="padding:16px 24px">
    <form id="usersFilterForm" onsubmit="return false;" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
      <div style="flex:1;min-width:220px">
        <label class="form-label">Recherche</label>
        <input type="text" class="form-control" id="usersSearchInput" placeholder="Nom, email ou #utilisateur...">
      </div>
      <div style="min-width:180px">
        <label class="form-label">Role</label>
        <select id="usersRoleFilter" class="form-select">
          <option value="">Tous les roles</option>
          <option value="admin">Admin</option>
          <option value="vendeur">Vendeur</option>
          <option value="fournisseur">Fournisseur</option>
        </select>
      </div>
      <div style="min-width:180px">
        <label class="form-label">Statut</label>
        <select id="usersStatusFilter" class="form-select">
          <option value="">Tous les statuts</option>
          <option value="actif">Actif</option>
          <option value="inactif">Inactif</option>
        </select>
      </div>
      <button type="button" class="btn btn-secondary" id="usersResetFilter"><i class="bi bi-arrow-counterclockwise"></i> Reset</button>
    </form>
  </div>
</div>
<div class="card fade-in">
  <div class="table-responsive">
    <table class="table" id="usersTable">
      <thead><tr><th>#</th><th>Nom</th><th>Username</th><th>Email</th><th>Role</th><th>Derniere connexion</th><th>Statut</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($users as $u): ?>
        <tr data-role="<?= htmlspecialchars(strtolower($u->getRole()), ENT_QUOTES, 'UTF-8') ?>" data-status="<?= $u->getIsActive() ? 'actif' : 'inactif' ?>" data-filter-text="<?= htmlspecialchars(strtolower($u->getPrenom().' '.$u->getNom().' '.$u->getEmail().' #'.$u->getId()), ENT_QUOTES, 'UTF-8') ?>">
          <td style="color:var(--text-muted);font-size:12px">#<?= $u->getId() ?></td>
          <td style="font-weight:600"><?= htmlspecialchars($u->getPrenom().' '.$u->getNom()) ?></td>
          <td style="color:var(--text-secondary);font-size:13px"><?= $u->getUsername() ? htmlspecialchars($u->getUsername()) : '<span style="color:var(--text-muted)">—</span>' ?></td>
          <td style="color:var(--text-secondary)"><?= htmlspecialchars($u->getEmail()) ?></td>
          <td><span class="badge badge-muted"><?= $u->getRole() ?></span></td>
          <td style="color:var(--text-secondary)"><?= $u->getLastLoginAt() ? htmlspecialchars($u->getLastLoginAt()) : 'Jamais' ?></td>
          <td><?= $u->getIsActive() ? '<span class="badge badge-success">Actif</span>' : '<span class="badge badge-danger">Inactif</span>' ?></td>
          <td>
            <div style="display:flex;gap:6px">
              <a href="<?= BASE_URL ?>/users/<?= $u->getId() ?>/edit" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
              <form method="POST" action="<?= BASE_URL ?>/users/<?= $u->getId() ?>/toggle" style="display:inline"><?= Csrf::field() ?><button class="btn btn-sm <?= $u->getIsActive() ? 'btn-secondary' : 'btn-success' ?>" title="<?= $u->getIsActive() ? 'Désactiver' : 'Activer' ?>"><i class="bi bi-<?= $u->getIsActive() ? 'pause-circle' : 'play-circle' ?>"></i></button></form>
              <form method="POST" action="<?= BASE_URL ?>/users/<?= $u->getId() ?>/delete" style="display:inline"><?= Csrf::field() ?><button class="btn btn-sm btn-danger" data-confirm="Supprimer cet utilisateur ?"><i class="bi bi-trash"></i></button></form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($users)): ?>
        <tr><td colspan="8" class="empty-state"><i class="bi bi-people"></i><p>Aucun utilisateur.</p></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
