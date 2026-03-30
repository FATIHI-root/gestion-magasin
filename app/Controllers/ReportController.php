<?php

class ReportController
{
    private ReportService $reportService;

    public function __construct()
    {
        requireAuth();
        requireRole('admin');
        $this->reportService = new ReportService();
    }

    public function index()
    {
        $data = $this->reportService->getDashboard();
        View::make('reports/index', $data);
    }

    public function stockAlerts()
    {
        $alertes = $this->reportService->getAlerteStock();
        View::make('reports/stock_alerts', ['alertes' => $alertes]);
    }

    public function salesHistory()
    {
        $debut  = clean($_GET['debut'] ?? date('Y-m-01'));
        $fin    = clean($_GET['fin']   ?? date('Y-m-d'));
        $ventes = $this->reportService->getVentesParPeriode($debut, $fin);
        View::make('reports/sales_history', ['ventes' => $ventes, 'debut' => $debut, 'fin' => $fin]);
    }
}
