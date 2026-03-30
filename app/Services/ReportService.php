<?php

/**
 * Generation des rapports : chiffre d'affaires, stocks, historique.
 */
class ReportService
{
    private SaleRepository    $saleRepo;
    private ProductRepository $productRepo;
    private UserRepository    $userRepo;

    public function __construct()
    {
        $this->saleRepo    = new SaleRepository();
        $this->productRepo = new ProductRepository();
        $this->userRepo    = new UserRepository();
    }

    public function getChiffreAffairesTotal()
    {
        return $this->saleRepo->getChiffreAffaires();
    }

    public function getVentesParPeriode(string $debut, string $fin)
    {
        return $this->saleRepo->findByPeriode($debut, $fin);
    }

    public function getVentesParVendeur(int $userId)
    {
        return $this->saleRepo->findByUser($userId);
    }

    public function getAlerteStock()
    {
        return $this->productRepo->findSousSeuilAlerte();
    }

    public function getHistoriqueVentes()
    {
        return $this->saleRepo->findAll();
    }

    /** Resume global pour le dashboard admin. */
    public function getDashboard(?string $dateFrom = null, ?string $dateTo = null)
    {
        return [
            'ca_total'      => $this->saleRepo->getChiffreAffairesBetween($dateFrom, $dateTo),
            'nb_ventes'     => $this->saleRepo->countByPeriod($dateFrom, $dateTo),
            'nb_alertes'    => count($this->productRepo->findSousSeuilAlerte()),
            'nb_produits'   => count($this->productRepo->findAll()),
            'monthlySales'  => $this->saleRepo->getMonthlySales(),
            'topProducts'   => $this->saleRepo->getTopProducts(),
            'dashboard_date_from' => $dateFrom,
            'dashboard_date_to'   => $dateTo,
        ];
    }
}
