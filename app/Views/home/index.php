<div class="topbar fade-in">
  <div>
    <div class="page-title">Dashboard</div>
    <div class="page-subtitle">Bienvenue, <?= htmlspecialchars(currentUser()['prenom'] ?? '') ?></div>
  </div>
  <?php if (hasAnyRole(['vendeur','admin'])): ?>
    <a href="<?= BASE_URL ?>/sales/create?fresh=1" class="btn btn-primary"><i class="bi bi-cart-plus"></i> Nouvelle vente</a>
  <?php endif; ?>
</div>


<?php
$dashboardDateFrom = $dashboard_date_from ?? '';
$dashboardDateTo = $dashboard_date_to ?? '';
$dashboardPeriodLabel = 'Toutes periodes';
if (!empty($dashboardDateFrom) || !empty($dashboardDateTo)) {
  $dashboardPeriodLabel = trim((!empty($dashboardDateFrom) ? date('d/m/Y', strtotime($dashboardDateFrom)) : '...') . ' → ' . (!empty($dashboardDateTo) ? date('d/m/Y', strtotime($dashboardDateTo)) : '...'));
}
?>

<div class="card mb-4 fade-in">
  <div class="card-body" style="padding:16px 24px">
    <form method="GET" action="<?= BASE_URL ?>/home" class="dashboard-filter-form" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
      <div style="min-width:180px">
        <label class="form-label">Date du</label>
        <input type="date" name="date_from" class="form-control" value="<?= htmlspecialchars($dashboardDateFrom) ?>">
      </div>
      <div style="min-width:180px">
        <label class="form-label">Date au</label>
        <input type="date" name="date_to" class="form-control" value="<?= htmlspecialchars($dashboardDateTo) ?>">
      </div>
      <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Filtrer</button>
      <a href="<?= BASE_URL ?>/home" class="btn btn-secondary">Reset</a>
      <div style="margin-left:auto;color:var(--text-secondary);font-size:13px;min-width:220px">
        Ce filtre touche seulement le chiffre d'affaires et le total ventes.
      </div>
    </form>
  </div>
</div>

<!-- STAT CARDS -->
<div class="stats-grid">
  <div class="stat-card amber">
    <div class="stat-icon"><i class="bi bi-currency-dollar"></i></div>
    <div class="stat-label">Chiffre d'Affaires</div>
    <div class="stat-value"><?= number_format($ca_total ?? 0, 0, ',', ' ') ?></div>
    <div class="stat-sub">MAD — <?= htmlspecialchars($dashboardPeriodLabel) ?></div>
  </div>
  <div class="stat-card blue">
    <div class="stat-icon"><i class="bi bi-receipt"></i></div>
    <div class="stat-label">Total Ventes</div>
    <div class="stat-value"><?= $nb_ventes ?? 0 ?></div>
    <div class="stat-sub"><?= htmlspecialchars($dashboardPeriodLabel) ?></div>
  </div>
  <div class="stat-card emerald">
    <div class="stat-icon"><i class="bi bi-box-seam"></i></div>
    <div class="stat-label">Produits</div>
    <div class="stat-value"><?= $nb_produits ?? 0 ?></div>
    <div class="stat-sub">En catalogue</div>
  </div>
  <div class="stat-card <?= ($nb_alertes ?? 0) > 0 ? 'red' : 'emerald' ?>">
    <div class="stat-icon"><i class="bi bi-exclamation-triangle"></i></div>
    <div class="stat-label">Alertes Stock</div>
    <div class="stat-value"><?= $nb_alertes ?? 0 ?></div>
    <div class="stat-sub"><?= ($nb_alertes ?? 0) > 0 ? 'Produits sous seuil' : 'Tout est OK' ?></div>
  </div>
</div>

<?php if (hasRole('admin')): ?>
<!-- CHARTS ROW -->
<div class="row mb-4">
  <!-- Chart 1: CA Mensuel -->
  <div class="card fade-in" style="flex:2;min-width:400px">
    <div class="card-header"><i class="bi bi-graph-up" style="color:var(--emerald)"></i> Chiffre d'Affaires Mensuel</div>
    <div class="card-body" style="padding:20px">
      <?php if (!empty($monthlySales)): ?>
        <canvas id="caChart" height="240"></canvas>
      <?php else: ?>
        <div class="empty-state" style="padding:40px 0"><i class="bi bi-graph-up"></i><p>Aucune donnee disponible</p></div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Chart 2: Top Produits -->
  <div class="card fade-in" style="flex:1;min-width:300px">
    <div class="card-header"><i class="bi bi-trophy" style="color:var(--amber)"></i> Top Produits Vendus</div>
    <div class="card-body" style="padding:20px">
      <?php if (!empty($topProducts)): ?>
        <canvas id="topChart" height="240"></canvas>
      <?php else: ?>
        <div class="empty-state" style="padding:40px 0"><i class="bi bi-bar-chart"></i><p>Aucune vente enregistree</p></div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- ACTIONS RAPIDES -->
<div class="card fade-in">
  <div class="card-header"><i class="bi bi-lightning-charge" style="color:var(--amber)"></i> Actions rapides</div>
  <div class="card-body">
    <div class="actions-grid">
      <?php if (hasAnyRole(['vendeur','admin'])): ?>
        <a href="<?= BASE_URL ?>/sales/create?fresh=1" class="btn btn-success"><i class="bi bi-cart-plus"></i> Nouvelle vente</a>
      <?php endif; ?>
      <?php if (hasRole('admin')): ?>
        <a href="<?= BASE_URL ?>/products/create" class="btn btn-primary"><i class="bi bi-plus"></i> Ajouter produit</a>
        <a href="<?= BASE_URL ?>/reports/stock" class="btn btn-warning"><i class="bi bi-exclamation-triangle"></i> Alertes</a>
        <a href="<?= BASE_URL ?>/sales" class="btn btn-info"><i class="bi bi-receipt"></i> Ventes</a>
      <?php endif; ?>
      <a href="<?= BASE_URL ?>/products" class="btn btn-secondary"><i class="bi bi-box-seam"></i> Catalogue</a>
    </div>
  </div>
</div>

<?php if (hasRole('admin') && (!empty($monthlySales) || !empty($topProducts))): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
(function() {
  function cssVar(name, fallback) {
    var value = getComputedStyle(document.documentElement).getPropertyValue(name);
    return value ? value.trim() : fallback;
  }

  function themeConfig() {
    return {
      textMuted: cssVar('--canvas-text', '#64748b'),
      gridColor: cssVar('--canvas-grid', 'rgba(148,163,184,0.14)')
    };
  }

  <?php if (!empty($monthlySales)): ?>
  var months = <?= json_encode(array_map(function($r) {
      $d = DateTime::createFromFormat('Y-m', $r['mois']);
      return $d ? $d->format('M Y') : $r['mois'];
  }, $monthlySales)) ?>;
  var caData = <?= json_encode(array_map('floatval', array_column($monthlySales, 'ca'))) ?>;
  var ventesData = <?= json_encode(array_map('intval', array_column($monthlySales, 'nb_ventes'))) ?>;
  <?php endif; ?>

  <?php if (!empty($topProducts)): ?>
  var topLabels = <?= json_encode(array_column($topProducts, 'nom')) ?>;
  var topValues = <?= json_encode(array_map('intval', array_column($topProducts, 'total_vendu'))) ?>;
  var palette = ['#10b981', '#3b82f6', '#f59e0b', '#a855f7', '#ec4899'];
  <?php endif; ?>

  var caChartInstance = null;
  var topChartInstance = null;

  function renderCharts() {
    var theme = themeConfig();
    Chart.defaults.color = theme.textMuted;
    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.font.size = 12;

    <?php if (!empty($monthlySales)): ?>
    var ctx1 = document.getElementById('caChart');
    if (ctx1) {
      if (caChartInstance) caChartInstance.destroy();
      caChartInstance = new Chart(ctx1, {
        type: 'line',
        data: {
          labels: months,
          datasets: [
            {
              label: 'CA (MAD)',
              data: caData,
              borderColor: '#10b981',
              backgroundColor: 'rgba(16,185,129,0.10)',
              borderWidth: 3,
              fill: true,
              tension: 0.4,
              pointBackgroundColor: '#10b981',
              pointRadius: 5,
              pointHoverRadius: 8,
              yAxisID: 'y'
            },
            {
              label: 'Nb ventes',
              data: ventesData,
              borderColor: '#3b82f6',
              backgroundColor: 'rgba(59,130,246,0.10)',
              borderWidth: 2,
              borderDash: [5, 5],
              fill: false,
              tension: 0.4,
              pointBackgroundColor: '#3b82f6',
              pointRadius: 4,
              yAxisID: 'y1'
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          interaction: { mode: 'index', intersect: false },
          plugins: {
            legend: { position: 'top', labels: { usePointStyle: true, padding: 16, color: theme.textMuted } }
          },
          scales: {
            x: { grid: { color: theme.gridColor }, ticks: { color: theme.textMuted } },
            y: {
              position: 'left',
              beginAtZero: true,
              grid: { color: theme.gridColor },
              ticks: { color: theme.textMuted, callback: function(v) { return v.toLocaleString() + ' MAD'; } }
            },
            y1: {
              position: 'right',
              beginAtZero: true,
              grid: { display: false },
              ticks: { color: theme.textMuted, stepSize: 1 }
            }
          }
        }
      });
    }
    <?php endif; ?>

    <?php if (!empty($topProducts)): ?>
    var ctx2 = document.getElementById('topChart');
    if (ctx2) {
      if (topChartInstance) topChartInstance.destroy();
      topChartInstance = new Chart(ctx2, {
        type: 'bar',
        data: {
          labels: topLabels,
          datasets: [{
            label: 'Unites vendues',
            data: topValues,
            backgroundColor: palette.map(function(c) { return c + '25'; }),
            borderColor: palette,
            borderWidth: 2,
            borderRadius: 6,
            borderSkipped: false
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          indexAxis: 'y',
          plugins: { legend: { display: false } },
          scales: {
            x: { beginAtZero: true, grid: { color: theme.gridColor }, ticks: { color: theme.textMuted, stepSize: 1 } },
            y: { grid: { display: false }, ticks: { color: theme.textMuted } }
          }
        }
      });
    }
    <?php endif; ?>
  }

  renderCharts();
  window.addEventListener('theme:change', renderCharts);
})();
</script>
<?php endif; ?>
