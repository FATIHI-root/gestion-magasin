<?php

class HomeController
{
    private ReportService $reportService;

    public function __construct()
    {
        requireAuth();
        $this->reportService = new ReportService();
    }

    public function index()
    {
        $user = currentUser();

        // Dashboard specifique pour le fournisseur
        if ($user['role'] === 'fournisseur') {
            $userRepo    = new UserRepository();
            $userObj     = $userRepo->findById($user['id']);
            $supplierId  = $userObj ? $userObj->getSupplierId() : 0;
            $productRepo = new ProductRepository();

            $products    = $supplierId ? $productRepo->findBySupplier($supplierId) : [];
            $topVendus   = $supplierId ? $productRepo->getTopVendusBySupplier($supplierId) : [];

            // Stats pour le fournisseur
            $totalProduits = count($products);
            $totalStock    = 0;
            $enAlerte      = 0;
            $enRupture     = 0;
            foreach ($products as $p) {
                $totalStock += $p->getQuantiteStock();
                if ($p->isEnRupture()) $enRupture++;
                elseif ($p->isSousSeuilAlerte()) $enAlerte++;
            }

            View::make('home/fournisseur', [
                'products'       => $products,
                'topVendus'      => $topVendus,
                'totalProduits'  => $totalProduits,
                'totalStock'     => $totalStock,
                'enAlerte'       => $enAlerte,
                'enRupture'      => $enRupture,
            ]);
            return;
        }

        $today = date('Y-m-d');
        $dateFrom = clean($_GET['date_from'] ?? $today);
        $dateTo = clean($_GET['date_to'] ?? $today);

        if ($dateFrom === '') {
            $dateFrom = $today;
        }
        if ($dateTo === '') {
            $dateTo = $today;
        }

        $data = $this->reportService->getDashboard($dateFrom, $dateTo);
        View::make('home/index', $data);
    }
}
