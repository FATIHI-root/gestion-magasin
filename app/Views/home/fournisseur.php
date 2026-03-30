<div class="topbar fade-in">
  <div>
    <div class="page-title">Dashboard Fournisseur</div>
    <div class="page-subtitle">Vue d'ensemble de vos produits et performances</div>
  </div>
</div>

<!-- STAT CARDS -->
<div class="stats-grid">
  <div class="stat-card emerald">
    <div class="stat-icon"><i class="bi bi-box-seam"></i></div>
    <div class="stat-label">Mes Produits</div>
    <div class="stat-value"><?= $totalProduits ?></div>
    <div class="stat-sub">References en catalogue</div>
  </div>
  <div class="stat-card blue">
    <div class="stat-icon"><i class="bi bi-stack"></i></div>
    <div class="stat-label">Stock Total</div>
    <div class="stat-value"><?= number_format($totalStock, 0, ',', ' ') ?></div>
    <div class="stat-sub">Unites en magasin</div>
  </div>
  <div class="stat-card <?= $enAlerte > 0 ? 'amber' : 'emerald' ?>">
    <div class="stat-icon"><i class="bi bi-exclamation-triangle"></i></div>
    <div class="stat-label">En Alerte</div>
    <div class="stat-value"><?= $enAlerte ?></div>
    <div class="stat-sub"><?= $enAlerte > 0 ? 'Stock bientot epuise' : 'Aucune alerte' ?></div>
  </div>
  <div class="stat-card <?= $enRupture > 0 ? 'red' : 'emerald' ?>">
    <div class="stat-icon"><i class="bi bi-x-octagon"></i></div>
    <div class="stat-label">En Rupture</div>
    <div class="stat-value"><?= $enRupture ?></div>
    <div class="stat-sub"><?= $enRupture > 0 ? 'Reapprovisionnement urgent' : 'Tout est OK' ?></div>
  </div>
</div>

<!-- CHARTS ROW -->
<div class="row mb-4">
  <!-- Chart 1: Niveaux de stock -->
  <div class="card fade-in" style="flex:1;min-width:320px">
    <div class="card-header"><i class="bi bi-bar-chart" style="color:var(--emerald)"></i> Niveaux de Stock</div>
    <div class="card-body" style="padding:20px">
      <canvas id="stockChart" height="260"></canvas>
    </div>
  </div>

  <!-- Chart 2: Produits les plus vendus -->
  <div class="card fade-in" style="flex:1;min-width:320px">
    <div class="card-header"><i class="bi bi-trophy" style="color:var(--amber)"></i> Produits les Plus Vendus</div>
    <div class="card-body" style="padding:20px">
      <?php if (!empty($topVendus) && array_sum(array_column($topVendus, 'total_vendu')) > 0): ?>
        <canvas id="salesChart" height="260"></canvas>
      <?php else: ?>
        <div class="empty-state" style="padding:40px 0"><i class="bi bi-graph-up"></i><p>Aucune vente enregistree</p></div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- TABLE: Detail stock -->
<div class="card fade-in">
  <div class="card-header"><i class="bi bi-table" style="color:var(--blue)"></i> Detail du Stock</div>
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr><th>#</th><th>Produit</th><th>Stock Actuel</th><th>Seuil Alerte</th><th>Statut</th></tr>
      </thead>
      <tbody>
        <?php foreach ($products as $p): ?>
        <tr>
          <td style="color:var(--text-muted);font-size:12px">#<?= $p->getId() ?></td>
          <td style="font-weight:600"><?= htmlspecialchars($p->getNom()) ?></td>
          <td><?= $p->getQuantiteStock() ?> unites</td>
          <td><?= $p->getSeuilAlerte() ?></td>
          <td>
            <?php if ($p->isEnRupture()): ?>
              <span class="badge badge-danger"><i class="bi bi-x-circle"></i> Rupture</span>
            <?php elseif ($p->isSousSeuilAlerte()): ?>
              <span class="badge badge-warning"><i class="bi bi-exclamation-triangle"></i> Alerte</span>
            <?php else: ?>
              <span class="badge badge-success"><i class="bi bi-check-circle"></i> OK</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($products)): ?>
        <tr><td colspan="5" class="empty-state"><i class="bi bi-inbox"></i><p>Aucun produit associe.</p></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- CHART.JS from CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
(function() {
  var stockLabels  = <?= json_encode(array_map(fn($p) => $p->getNom(), $products)) ?>;
  var stockValues  = <?= json_encode(array_map(fn($p) => $p->getQuantiteStock(), $products)) ?>;
  var seuilValues  = <?= json_encode(array_map(fn($p) => $p->getSeuilAlerte(), $products)) ?>;
  var topLabels    = <?= json_encode(array_column($topVendus, 'nom')) ?>;
  var topValues    = <?= json_encode(array_map('intval', array_column($topVendus, 'total_vendu'))) ?>;

  var emerald    = '#10b981';
  var emeraldBg  = 'rgba(16,185,129,0.15)';
  var amber      = '#f59e0b';
  var amberBg    = 'rgba(245,158,11,0.15)';
  var blue       = '#3b82f6';
  var red        = '#ef4444';
  var redBg      = 'rgba(239,68,68,0.15)';
  var doughnutColors = [emerald, blue, amber, '#a855f7', '#ec4899', '#14b8a6', '#f97316', '#6366f1'];
  var stockChartInstance = null;
  var salesChartInstance = null;

  function cssVar(name, fallback) {
    var value = getComputedStyle(document.documentElement).getPropertyValue(name);
    return value ? value.trim() : fallback;
  }

  function chartTheme() {
    return {
      textMuted: cssVar('--canvas-text', '#64748b'),
      gridColor: cssVar('--canvas-grid', 'rgba(148,163,184,0.14)'),
      surface: cssVar('--canvas-surface', '#ffffff')
    };
  }

  function renderCharts() {
    var theme = chartTheme();
    Chart.defaults.color = theme.textMuted;
    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.font.size = 12;

    var barColors = stockValues.map(function(val, i) {
      if (val <= 0) return red;
      if (val <= seuilValues[i]) return amber;
      return emerald;
    });
    var barBgColors = stockValues.map(function(val, i) {
      if (val <= 0) return redBg;
      if (val <= seuilValues[i]) return amberBg;
      return emeraldBg;
    });

    var ctx1 = document.getElementById('stockChart');
    if (ctx1) {
      if (stockChartInstance) stockChartInstance.destroy();
      stockChartInstance = new Chart(ctx1, {
        type: 'bar',
        data: {
          labels: stockLabels,
          datasets: [
            {
              label: 'Stock actuel',
              data: stockValues,
              backgroundColor: barBgColors,
              borderColor: barColors,
              borderWidth: 2,
              borderRadius: 6,
              borderSkipped: false
            },
            {
              label: 'Seuil alerte',
              data: seuilValues,
              type: 'line',
              borderColor: amber,
              borderWidth: 2,
              borderDash: [6, 4],
              pointBackgroundColor: amber,
              pointRadius: 4,
              fill: false
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              position: 'top',
              labels: { usePointStyle: true, pointStyle: 'rectRounded', padding: 16, color: theme.textMuted }
            }
          },
          scales: {
            x: {
              grid: { color: theme.gridColor },
              ticks: { color: theme.textMuted, maxRotation: 45, minRotation: 0 }
            },
            y: {
              beginAtZero: true,
              grid: { color: theme.gridColor },
              ticks: { color: theme.textMuted, stepSize: 5 }
            }
          }
        }
      });
    }

    var ctx2 = document.getElementById('salesChart');
    if (ctx2) {
      if (salesChartInstance) salesChartInstance.destroy();
      salesChartInstance = new Chart(ctx2, {
        type: 'doughnut',
        data: {
          labels: topLabels,
          datasets: [{
            data: topValues,
            backgroundColor: doughnutColors.slice(0, topLabels.length),
            borderColor: theme.surface,
            borderWidth: 3,
            hoverOffset: 8
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: '60%',
          plugins: {
            legend: {
              position: 'bottom',
              labels: { usePointStyle: true, pointStyle: 'circle', padding: 14, font: { size: 11 }, color: theme.textMuted }
            }
          }
        }
      });
    }
  }

  renderCharts();
  window.addEventListener('theme:change', renderCharts);
})();
</script>
