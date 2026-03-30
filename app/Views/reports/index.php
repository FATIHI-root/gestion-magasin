<div class="topbar fade-in"><div><div class="page-title">Rapports</div><div class="page-subtitle">Vue generale de l'activite</div></div></div>
<div class="stats-grid">
  <div class="stat-card amber"><div class="stat-icon"><i class="bi bi-currency-dollar"></i></div><div class="stat-label">Chiffre d'Affaires</div><div class="stat-value"><?= number_format($ca_total ?? 0, 0, ',', ' ') ?></div><div class="stat-sub">MAD</div></div>
  <div class="stat-card blue"><div class="stat-icon"><i class="bi bi-receipt"></i></div><div class="stat-label">Total Ventes</div><div class="stat-value"><?= $nb_ventes ?? 0 ?></div></div>
  <div class="stat-card <?= ($nb_alertes ?? 0) > 0 ? 'red' : 'emerald' ?>"><div class="stat-icon"><i class="bi bi-exclamation-triangle"></i></div><div class="stat-label">Alertes Stock</div><div class="stat-value"><?= $nb_alertes ?? 0 ?></div></div>
</div>
<div class="actions-grid fade-in"><a href="<?= BASE_URL ?>/reports/stock" class="btn btn-warning"><i class="bi bi-exclamation-triangle"></i> Alertes stock</a><a href="<?= BASE_URL ?>/sales" class="btn btn-info"><i class="bi bi-receipt"></i> Ventes</a></div>
