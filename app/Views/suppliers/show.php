<div class="topbar fade-in"><div><div class="page-title"><?= htmlspecialchars($supplier->getNom()) ?></div><div class="page-subtitle">Fiche fournisseur</div></div><div style="display:flex;gap:8px"><?php if (hasRole('admin')): ?><a href="<?= BASE_URL ?>/suppliers/<?= $supplier->getId() ?>/edit" class="btn btn-warning"><i class="bi bi-pencil"></i> Modifier</a><?php endif; ?><a href="<?= hasRole('admin') ? BASE_URL . '/suppliers' : BASE_URL . '/' ?>" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Retour</a></div></div>
<div class="card fade-in" style="max-width:600px">
  <div class="card-header"><i class="bi bi-info-circle" style="color:var(--blue)"></i> Details</div>
  <div class="card-body">
    <table class="table"><tbody>
      <tr><td style="color:var(--text-secondary);width:140px">Email</td><td><?= htmlspecialchars($supplier->getEmail()) ?></td></tr>
      <tr><td style="color:var(--text-secondary)">Telephone</td><td><?= htmlspecialchars($supplier->getTelephone()) ?: '—' ?></td></tr>
      <tr><td style="color:var(--text-secondary)">Adresse</td><td><?= htmlspecialchars($supplier->getAdresse()) ?: '—' ?></td></tr>
    </tbody></table>
  </div>
</div>
