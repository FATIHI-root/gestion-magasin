<?php

class QuoteController
{
    private QuoteRepository   $quoteRepo;
    private ProductRepository $productRepo;
    private CategoryRepository $categoryRepo;

    public function __construct()
    {
        requireAuth();
        $this->quoteRepo    = new QuoteRepository();
        $this->productRepo  = new ProductRepository();
        $this->categoryRepo = new CategoryRepository();
    }

    public function index()
    {
        requireAnyRole(['admin', 'vendeur']);

        $user    = currentUser();
        $statut  = clean($_GET['statut'] ?? '');
        $perPage = 20;
        $page    = max(1, (int)($_GET['page'] ?? 1));

        if (hasRole('admin')) {
            if ($statut) {
                $total  = $this->quoteRepo->countByStatut($statut);
                $quotes = $this->quoteRepo->findByStatutPaginated($statut, $page, $perPage);
            } else {
                $total  = $this->quoteRepo->countAll();
                $quotes = $this->quoteRepo->findAllPaginated($page, $perPage);
            }
        } else {
            if ($statut) {
                $total  = $this->quoteRepo->countByUserAndStatut((int)$user['id'], $statut);
                $quotes = $this->quoteRepo->findByUserAndStatutPaginated((int)$user['id'], $statut, $page, $perPage);
            } else {
                $total  = $this->quoteRepo->countByUser((int)$user['id']);
                $quotes = $this->quoteRepo->findByUserPaginated((int)$user['id'], $page, $perPage);
            }
        }

        $totalPages = max(1, (int)ceil($total / $perPage));
        $page       = min($page, $totalPages);

        View::make('quotes/index', [
            'quotes'     => $quotes,
            'statut'     => $statut,
            'page'       => $page,
            'totalPages' => $totalPages,
            'total'      => $total,
        ]);
    }

    public function create()
    {
        requireAnyRole(['vendeur', 'admin']);

        $fresh = (int)($_GET['fresh'] ?? 0) === 1;

        if ($fresh) {
            $this->clearPanierDevis();
            unset($_SESSION['devis_draft_id'], $_SESSION['devis_client_data']);
        }

        $products   = $this->productRepo->findAll();
        $categories = $this->categoryRepo->findAll();
        $panier     = $this->getPanierDevis();
        $total      = $this->calculerTotalDevis($panier);
        $draftData  = $_SESSION['devis_client_data'] ?? [];

        View::make('quotes/create', [
            'products'   => $products,
            'categories' => $categories,
            'panier'     => $panier,
            'total'      => $total,
            'draftData'  => $draftData,
        ]);
    }

    public function ajouterPanier()
    {
        requireAnyRole(['vendeur', 'admin']);
        verifyCsrf();

        $productId = (int)($_POST['product_id'] ?? 0);
        $quantite  = (int)($_POST['quantite'] ?? 1);

        if ($quantite < 1) {
            Session::flash('error', 'La quantite doit etre au moins 1.');
            Response::redirect('/quotes/create');
            return;
        }

        $product = $this->productRepo->findById($productId);
        if (!$product) {
            Session::flash('error', 'Produit introuvable.');
            Response::redirect('/quotes/create');
            return;
        }

        $panier = $this->getPanierDevis();

        if (isset($panier[$productId])) {
            $panier[$productId]['quantite'] += $quantite;
        } else {
            $panier[$productId] = [
                'product_id'   => $product->getId(),
                'nom'          => $product->getNom(),
                'prix_unitaire' => $product->getPrixVente(),
                'tva_rate'     => $product->getTvaRate(),
                'quantite'     => $quantite,
            ];
        }

        $_SESSION['panier_devis'] = $panier;
        Logger::info('QUOTE_CART_ADD', "Produit #{$productId} x{$quantite} ajoute au panier devis");

        Response::redirect('/quotes/create');
    }

    public function retirerPanier()
    {
        requireAnyRole(['vendeur', 'admin']);
        verifyCsrf();

        $productId = (int)($_POST['product_id'] ?? 0);
        $panier = $this->getPanierDevis();
        unset($panier[$productId]);
        $_SESSION['panier_devis'] = $panier;

        Response::redirect('/quotes/create');
    }

    public function viderPanier()
    {
        requireAnyRole(['vendeur', 'admin']);
        verifyCsrf();

        $this->clearPanierDevis();
        Response::json(['ok' => true]);
    }

    public function valider()
    {
        requireAnyRole(['vendeur', 'admin']);
        verifyCsrf();

        $user       = currentUser();
        $panier     = $this->getPanierDevis();
        $clientData = $this->readClientDataFromPost();

        if (empty($panier)) {
            Session::flash('error', 'Le panier est vide.');
            Response::redirect('/quotes/create');
            return;
        }

        if (empty($clientData['client_nom'])) {
            Session::flash('error', 'Le nom du client est obligatoire.');
            Response::redirect('/quotes/create');
            return;
        }

        if ($clientData['client_type'] === 'entreprise') {
            if (empty($clientData['client_ice']) || empty($clientData['client_adresse'])) {
                Session::flash('error', "Pour une entreprise, l'ICE et l'adresse sont obligatoires.");
                Response::redirect('/quotes/create');
                return;
            }

            if (!empty($clientData['client_ice']) && !preg_match('/^\d{15}$/', $clientData['client_ice'])) {
                Session::flash('error', "L'ICE doit contenir exactement 15 chiffres.");
                Response::redirect('/quotes/create');
                return;
            }
        }

        if (!empty($clientData['client_telephone'])) {
            $tel = preg_replace('/[\s\-\.]/', '', $clientData['client_telephone']);
            if (!preg_match('/^\+?[0-9]{8,15}$/', $tel)) {
                Session::flash('error', 'Le numero de telephone est invalide (8 a 15 chiffres).');
                Response::redirect('/quotes/create');
                return;
            }
        }

        // Calculer les totaux
        $totalTtc = 0.0;
        $totalHt  = 0.0;
        $totalTva = 0.0;
        foreach ($panier as $item) {
            $ttc = round((float)$item['prix_unitaire'] * (int)$item['quantite'], 2);
            $rate = (float)($item['tva_rate'] ?? 20);
            $ht  = $rate > 0 ? round($ttc / (1 + $rate / 100), 2) : $ttc;
            $tva = round($ttc - $ht, 2);
            $totalTtc += $ttc;
            $totalHt  += $ht;
            $totalTva += $tva;
        }

        $db = Database::getInstance();
        $pdo = $db->getConnection();
        $pdo->beginTransaction();

        try {
            $quoteData = array_merge($clientData, [
                'total_ht'  => round($totalHt, 2),
                'total_tva' => round($totalTva, 2),
                'total_ttc' => round($totalTtc, 2),
            ]);

            $draftId = $_SESSION['devis_draft_id'] ?? 0;

            if ($draftId > 0) {
                $existing = $this->quoteRepo->findById((int)$draftId);
                if (!$existing || $existing['statut'] !== 'en_cours' || (int)$existing['user_id'] !== (int)$user['id']) {
                    $draftId = 0;
                }
            }

            if ($draftId > 0) {
                $this->quoteRepo->updateDraft((int)$draftId, $quoteData);
                $quoteId = (int)$draftId;
            } else {
                $quoteId = $this->quoteRepo->createDraft((int)$user['id'], $quoteData);
            }

            // Enregistrer les items avec tva_rate
            $items = [];
            foreach ($panier as $item) {
                $items[] = [
                    'product_id'   => (int)$item['product_id'],
                    'quantite'     => (int)$item['quantite'],
                    'prix_unitaire' => (float)$item['prix_unitaire'],
                    'tva_rate'     => (float)($item['tva_rate'] ?? 20),
                ];
            }
            $this->quoteRepo->replaceItems($quoteId, $items);
            $this->quoteRepo->finalizeQuote($quoteId, $quoteData);

            $pdo->commit();

            $this->clearPanierDevis();
            unset($_SESSION['devis_draft_id'], $_SESSION['devis_client_data']);

            $savedQuote = $this->quoteRepo->findById($quoteId);
            Logger::info('QUOTE_CREATED', 'Devis cree : ' . ($savedQuote['quote_ref'] ?? '#' . $quoteId), [
                'quote_id' => $quoteId,
                'client'   => $clientData['client_nom'] ?? '—',
                'total'    => round($totalTtc, 2),
            ]);

            Session::flash('success', 'Devis cree avec succes.');
            Response::redirect('/quotes/' . $quoteId);

        } catch (Throwable $e) {
            $pdo->rollBack();
            Logger::error('QUOTE_VALIDER_ERROR', $e->getMessage(), ['file' => $e->getFile(), 'line' => $e->getLine()]);
            Session::flash('error', 'Erreur lors de la creation du devis.');
            Response::redirect('/quotes/create');
        }
    }

    public function show(int $id)
    {
        requireAnyRole(['admin', 'vendeur']);

        $quote = $this->quoteRepo->findById($id);
        if (!$quote) {
            Response::redirect('/quotes');
        }

        if (!$this->canAccessQuote($quote)) {
            http_response_code(403);
            View::simple('errors/403');
            exit();
        }

        $items = $this->quoteRepo->getItemsByQuote($id);

        View::make('quotes/show', [
            'quote' => $quote,
            'items' => $items,
        ]);
    }

    public function pdf(int $id)
    {
        requireAnyRole(['admin', 'vendeur']);

        $quote = $this->quoteRepo->findById($id);
        if (!$quote) {
            Response::redirect('/quotes');
        }

        if (!$this->canAccessQuote($quote)) {
            http_response_code(403);
            View::simple('errors/403');
            exit();
        }

        if (($quote['statut'] ?? '') !== 'validee') {
            Session::flash('error', 'Le PDF est disponible uniquement pour un devis valide.');
            Response::redirect('/quotes/' . $id);
            return;
        }

        $items    = $this->quoteRepo->getItemsByQuote($id);
        $quoteRef = $quote['quote_ref'] ?? ('DEV-' . date('Y', strtotime((string)($quote['date_devis'] ?? 'now'))) . '-00000');

        if ((int)($_GET['pdf'] ?? 0) === 1) {
            Logger::info('QUOTE_PDF', "Generation PDF devis #{$id}", ['quote_ref' => $quoteRef]);
            $this->streamQuotePdf($quote, $items, $quoteRef);
            return;
        }

        View::simple('quotes/pdf', [
            'quote'    => $quote,
            'items'    => $items,
            'quoteRef' => $quoteRef,
            'pdfMode'  => false,
        ]);
    }

    public function cancel(int $id)
    {
        requireAnyRole(['admin', 'vendeur']);
        verifyCsrf();

        $quote = $this->quoteRepo->findById($id);
        if (!$quote) {
            Session::flash('error', 'Devis introuvable.');
            Response::redirect('/quotes');
            return;
        }

        if (!$this->canAccessQuote($quote)) {
            http_response_code(403);
            View::simple('errors/403');
            exit();
        }

        if (($quote['statut'] ?? '') === 'annulee') {
            Session::flash('error', 'Ce devis est deja annule.');
            Response::redirect('/quotes/' . $id);
            return;
        }

        if ($this->quoteRepo->cancelQuote($id)) {
            Logger::info('QUOTE_CANCELLED', "Devis #{$id} annule", ['quote_ref' => $quote['quote_ref'] ?? null]);
            Session::flash('success', 'Devis annule.');
        } else {
            Session::flash('error', "Impossible d'annuler ce devis.");
        }

        Response::redirect('/quotes/' . $id);
    }

    public function convertToSale(int $id)
    {
        requireAnyRole(['admin', 'vendeur']);
        verifyCsrf();

        $quote = $this->quoteRepo->findById($id);
        if (!$quote || ($quote['statut'] ?? '') !== 'validee') {
            Session::flash('error', 'Seuls les devis valides peuvent etre convertis.');
            Response::redirect('/quotes');
            return;
        }

        if (!$this->canAccessQuote($quote)) {
            http_response_code(403);
            View::simple('errors/403');
            exit();
        }

        $items = $this->quoteRepo->getItemsByQuote($id);

        // Pré-charger le panier de vente depuis le devis
        $_SESSION['panier'] = [];
        foreach ($items as $item) {
            $productId = (int)$item['product_id'];
            $_SESSION['panier'][$productId] = [
                'product_id'   => $productId,
                'nom'          => $item['product_nom'],
                'prix_unitaire' => (float)$item['prix_unitaire'],
                'quantite'     => (int)$item['quantite'],
            ];
        }

        // Pré-charger les infos client avec les bonnes clés du SaleManager
        Session::remove('sale_draft_id');
        Session::remove('sale_draft_client');
        Session::set('sale_force_new_draft', true);
        $_SESSION['sale_draft_client'] = [
            'client_type'      => $quote['client_type'] ?? 'particulier',
            'client_nom'       => $quote['client_nom'] ?? '',
            'client_ice'       => $quote['client_ice'] ?? '',
            'client_adresse'   => $quote['client_adresse'] ?? '',
            'client_telephone' => $quote['client_telephone'] ?? '',
        ];

        // Marquer le devis comme lié (enregistrer après création de la vente)
        $_SESSION['devis_source_id'] = $id;

        Logger::info('QUOTE_CONVERTED', "Devis #{$id} converti en vente", ['quote_ref' => $quote['quote_ref'] ?? null]);

        Session::flash('success', 'Panier pre-charge depuis le devis ' . htmlspecialchars($quote['quote_ref'] ?? '#' . $id) . '. Completez la vente.');
        Response::redirect('/sales/create');
    }

    private function streamQuotePdf(array $quote, array $items, string $quoteRef): void
    {
        $vendorAutoload = ROOT . '/vendor/autoload.php';
        if (file_exists($vendorAutoload)) {
            require_once $vendorAutoload;
        }

        if (!class_exists(\Mpdf\Mpdf::class)) {
            http_response_code(500);
            exit("mPDF introuvable. Fais 'composer install --no-dev' puis upload le dossier vendor.");
        }

        $tmpDir = ROOT . '/storage/mpdf';
        if (!is_dir($tmpDir) && !mkdir($tmpDir, 0775, true) && !is_dir($tmpDir)) {
            http_response_code(500);
            exit("Impossible de creer le dossier temporaire mPDF : " . $tmpDir);
        }

        @ini_set('pcre.backtrack_limit', '5000000');
        @ini_set('pcre.recursion_limit', '500000');

        $html = View::captureSimple('quotes/pdf', [
            'quote'    => $quote,
            'items'    => $items,
            'quoteRef' => $quoteRef,
            'pdfMode'  => true,
        ]);

        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html);
        $html = preg_replace('/@page\s*\{[^}]*\}/is', '', $html);
        $html = preg_replace('/\s{2,}/', ' ', $html);

        try {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            $mpdf = new \Mpdf\Mpdf([
                'mode'               => 'utf-8',
                'format'             => 'A4',
                'margin_left'        => 10,
                'margin_right'       => 10,
                'margin_top'         => 10,
                'margin_bottom'      => 28,
                'default_font'       => 'dejavusans',
                'tempDir'            => $tmpDir,
                'shrink_tables_to_fit' => 1,
            ]);

            $mpdf->simpleTables    = true;
            $mpdf->packTableData   = true;
            $mpdf->showImageErrors = false;
            $mpdf->useSubstitutions = false;
            $mpdf->SetTitle('Devis ' . $quoteRef);
            $mpdf->SetAuthor(function_exists('storeName') ? storeName() : 'Application');
            $mpdf->SetDisplayMode('fullpage');

            $mpdf->WriteHTML($html);
            $mpdf->Output('Devis-' . $quoteRef . '.pdf', 'I');
            exit();

        } catch (\Throwable $e) {
            Logger::error('QUOTE_PDF_ERROR', $e->getMessage(), ['file' => $e->getFile(), 'line' => $e->getLine()]);
            http_response_code(500);
            exit('Erreur PDF : ' . $e->getMessage());
        }
    }

    private function canAccessQuote(array $quote): bool
    {
        if (hasRole('admin')) {
            return true;
        }
        $user = currentUser();
        return isset($quote['user_id']) && (int)$quote['user_id'] === (int)($user['id'] ?? 0);
    }

    private function readClientDataFromPost(): array
    {
        return [
            'client_type'      => clean($_POST['client_type'] ?? 'particulier') === 'entreprise' ? 'entreprise' : 'particulier',
            'client_nom'       => clean($_POST['client_nom'] ?? ''),
            'client_ice'       => clean($_POST['client_ice'] ?? ''),
            'client_adresse'   => clean($_POST['client_adresse'] ?? ''),
            'client_telephone' => clean($_POST['client_telephone'] ?? ''),
        ];
    }

    private function getPanierDevis(): array
    {
        return $_SESSION['panier_devis'] ?? [];
    }

    private function clearPanierDevis(): void
    {
        unset($_SESSION['panier_devis']);
    }

    private function calculerTotalDevis(array $panier): float
    {
        $total = 0.0;
        foreach ($panier as $item) {
            $total += (float)$item['prix_unitaire'] * (int)$item['quantite'];
        }
        return round($total, 2);
    }
}
