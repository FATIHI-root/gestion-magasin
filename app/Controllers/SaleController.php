<?php

class SaleController
{
    private SaleManager           $saleManager;
    private SaleRepository        $saleRepo;
    private ProductRepository     $productRepo;
    private CategoryRepository    $categoryRepo;
    private StockService          $stockService;
    private EntrepriseRepository  $entrepriseRepo;

    public function __construct()
    {
        requireAuth();
        $this->saleManager     = new SaleManager();
        $this->saleRepo        = new SaleRepository();
        $this->productRepo     = new ProductRepository();
        $this->categoryRepo    = new CategoryRepository();
        $this->stockService    = new StockService();
        $this->entrepriseRepo  = new EntrepriseRepository();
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
                $total = $this->saleRepo->countByStatut($statut);
                $sales = $this->saleRepo->findByStatutPaginated($statut, $page, $perPage);
            } else {
                $total = $this->saleRepo->countAll();
                $sales = $this->saleRepo->findAllPaginated($page, $perPage);
            }
        } else {
            if ($statut) {
                $total = $this->saleRepo->countByUserAndStatut((int)$user['id'], $statut);
                $sales = $this->saleRepo->findByUserAndStatutPaginated((int)$user['id'], $statut, $page, $perPage);
            } else {
                $total = $this->saleRepo->countByUser((int)$user['id']);
                $sales = $this->saleRepo->findByUserPaginated((int)$user['id'], $page, $perPage);
            }
        }

        $totalPages = max(1, (int)ceil($total / $perPage));
        $page       = min($page, $totalPages);

        View::make('sales/index', [
            'sales'      => $sales,
            'statut'     => $statut,
            'page'       => $page,
            'totalPages' => $totalPages,
            'total'      => $total,
        ]);
    }

    public function create()
    {
        requireAnyRole(['vendeur', 'admin']);

        $user     = currentUser();
        $fresh    = (int)($_GET['fresh'] ?? 0) === 1;
        $resumeId = (int)($_GET['resume'] ?? 0);
        $resume   = $resumeId > 0;

        if ($fresh) {
            $this->saleManager->viderPanier();
            $this->saleManager->clearDraftState();
            $this->saleManager->markNextDraftAsNew();
        } elseif ($resume) {
            if ($resumeId === 1) {
                $this->saleManager->resumeLatestDraft((int)$user['id']);
            } else {
                $this->saleManager->resumeDraftById($resumeId, (int)$user['id']);
            }
        }

        $products   = $this->productRepo->findAll();
        $categories = $this->categoryRepo->findAll();
        $panier     = $this->saleManager->getPanier();
        $total      = $this->saleManager->calculerTotal();
        $draftData  = $this->saleManager->getDraftClientData();
        $draftSale  = $this->saleManager->getDraftSaleById($this->saleManager->getDraftId());

        View::make('sales/create', [
            'products'   => $products,
            'categories' => $categories,
            'panier'     => $panier,
            'total'      => $total,
            'draftData'  => $draftData,
            'draftSale'  => $draftSale,
        ]);
    }

    public function ajouterPanier()
    {
        requireAnyRole(['vendeur', 'admin']);
        verifyCsrf();

        $productId = (int)($_POST['product_id'] ?? 0);
        $quantite  = (int)($_POST['quantite'] ?? 1);
        $user      = currentUser();

        if ($quantite < 1) {
            Session::flash('error', 'La quantité doit être au moins 1.');
            Response::redirect('/sales/create');
            return;
        }

        if (!$this->saleManager->ajouterAuPanier($productId, $quantite)) {
            Session::flash('error', 'Stock insuffisant ou produit introuvable.');
        } else {
            $this->saleManager->syncDraft((int)$user['id']);
        }

        Response::redirect('/sales/create');
    }

    public function retirerPanier()
    {
        requireAnyRole(['vendeur', 'admin']);
        verifyCsrf();

        $productId = (int)($_POST['product_id'] ?? 0);
        $user      = currentUser();

        $this->saleManager->retirerDuPanier($productId);
        $this->saleManager->syncDraft((int)$user['id']);

        Response::redirect('/sales/create');
    }

    public function viderPanier()
    {
        requireAnyRole(['vendeur', 'admin']);
        verifyCsrf();

        $this->saleManager->viderPanier();
        Response::json(['ok' => true]);
    }

    public function saveDraftClient()
    {
        requireAnyRole(['vendeur', 'admin']);
        verifyCsrf();

        $user     = currentUser();
        $saleData = $this->readSaleDataFromPost();

        $this->saleManager->rememberDraftClientData($saleData);
        $draftId = $this->saleManager->syncDraft((int)$user['id'], $saleData);

        Response::json([
            'ok'       => true,
            'draft_id' => $draftId,
        ]);
    }

    public function valider()
    {
        requireAnyRole(['vendeur', 'admin']);
        verifyCsrf();

        $user       = currentUser();
        $clientData = $this->readSaleDataFromPost();
        $total      = $this->saleManager->calculerTotal();

        if (empty($clientData['client_nom'])) {
            Session::flash('error', 'Le nom du client est obligatoire.');
            Response::redirect('/sales/create');
        }

        if ($clientData['client_type'] === 'entreprise') {
            if (empty($clientData['client_ice']) || empty($clientData['client_adresse'])) {
                Session::flash('error', "Pour une entreprise, l'ICE et l'adresse sont obligatoires.");
                Response::redirect('/sales/create');
            }

            if (!empty($clientData['client_ice']) && !preg_match('/^\d{15}$/', $clientData['client_ice'])) {
                Session::flash('error', "L'ICE doit contenir exactement 15 chiffres.");
                Response::redirect('/sales/create');
            }

            if (
                $total > 5000
                && (
                    $clientData['mode_paiement'] === 'cash'
                    || ($clientData['mode_paiement_2'] ?? '') === 'cash'
                )
            ) {
                Session::flash('error', 'Pour une entreprise au-dela de 5000 MAD, le paiement cash est interdit.');
                Response::redirect('/sales/create');
            }
        }

        if (!empty($clientData['client_telephone'])) {
            $tel = preg_replace('/[\s\-\.]/', '', $clientData['client_telephone']);
            if (!preg_match('/^\+?[0-9]{8,15}$/', $tel)) {
                Session::flash('error', 'Le numero de telephone est invalide (8 a 15 chiffres).');
                Response::redirect('/sales/create');
            }
        }

        if ($clientData['mode_paiement'] === 'cheque' && empty($clientData['numero_cheque'])) {
            Session::flash('error', 'Le numero de cheque est obligatoire pour ce mode de paiement.');
            Response::redirect('/sales/create');
        }

        if (($clientData['mode_paiement_2'] ?? '') === 'cheque' && empty($clientData['numero_cheque_2'])) {
            Session::flash('error', 'Le numero de cheque du deuxieme paiement est obligatoire.');
            Response::redirect('/sales/create');
        }

        if (!empty($clientData['paiement_fractionne']) && ($clientData['mode_paiement'] === ($clientData['mode_paiement_2'] ?? ''))) {
            Session::flash('error', 'Choisissez deux modes de paiement differents pour le paiement partiel.');
            Response::redirect('/sales/create');
        }

        if (!empty($clientData['paiement_fractionne'])) {
            $montant2 = (float)($clientData['montant_paiement_2'] ?? 0);
            if ($montant2 <= 0 || $montant2 >= $total) {
                Session::flash('error', 'Le montant du deuxieme paiement doit etre superieur a 0 et inferieur au total.');
                Response::redirect('/sales/create');
            }
        }

        $saleId = $this->saleManager->valider((int)$user['id'], $clientData);

        if (!$saleId) {
            Session::flash('error', 'Panier vide ou erreur lors de la validation.');
            Response::redirect('/sales/create');
        }

        // Sauvegarder automatiquement l'entreprise dans la table entreprises
        if ($clientData['client_type'] === 'entreprise' && !empty($clientData['client_nom'])) {
            try {
                $this->entrepriseRepo->upsert(
                    $clientData['client_nom'],
                    $clientData['client_ice']       ?? '',
                    $clientData['client_adresse']   ?? '',
                    $clientData['client_telephone'] ?? ''
                );
            } catch (\Throwable $e) {
                error_log('EntrepriseRepository::upsert error: ' . $e->getMessage());
            }
        }

        Session::flash('success', 'Vente validee avec succes.');
        Response::redirect('/sales/' . $saleId);
    }

    public function show(int $id)
    {
        requireAnyRole(['admin', 'vendeur']);

        $sale = $this->saleRepo->findById($id);
        if (!$sale) {
            Response::redirect('/sales');
        }

        if (!$this->canAccessSale($sale)) {
            Logger::accessDenied($_SERVER['REQUEST_URI'] ?? '/sales/' . $id);
            http_response_code(403);
            View::simple('errors/403');
            exit();
        }

        $items = $this->saleRepo->getItemsBySale($id);
        $audit = $this->saleRepo->getAuditBySale($id);

        View::make('sales/show', [
            'sale'  => $sale,
            'items' => $items,
            'audit' => $audit,
        ]);
    }

    public function invoice(int $id)
    {
        requireAnyRole(['admin', 'vendeur']);

        $sale = $this->saleRepo->findById($id);
        if (!$sale) {
            Response::redirect('/sales');
        }

        if (!$this->canAccessSale($sale)) {
            Logger::accessDenied($_SERVER['REQUEST_URI'] ?? '/sales/' . $id . '/invoice');
            http_response_code(403);
            View::simple('errors/403');
            exit();
        }

        if (($sale['statut'] ?? '') !== 'validee') {
            Session::flash('error', 'La facture est disponible uniquement pour une vente validee.');
            Response::redirect('/sales/' . $id);
        }

        $items      = $this->saleRepo->getItemsBySale($id);
        // Utiliser la référence stockée en BD (unique), sinon calculer en fallback
        if (!empty($sale['invoice_ref'])) {
            $invoiceRef = $sale['invoice_ref'];
        } else {
            $invoiceSequence = $this->saleRepo->getValidatedInvoiceSequence($id);
            $invoiceRef      = 'FAC-' . date('Y', strtotime((string)($sale['date_vente'] ?? 'now'))) . '-' . str_pad((string)$invoiceSequence, 5, '0', STR_PAD_LEFT);
        }

        if ((int)($_GET['pdf'] ?? 0) === 1) {
            $this->streamInvoicePdf($sale, $items, $invoiceRef);
            return;
        }

        View::simple('sales/invoice', [
            'sale'       => $sale,
            'items'      => $items,
            'invoiceRef' => $invoiceRef,
            'pdfMode'    => false,
        ]);
    }

    private function streamInvoicePdf(array $sale, array $items, string $invoiceRef): void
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

        $html = View::captureSimple('sales/invoice', [
            'sale'       => $sale,
            'items'      => $items,
            'invoiceRef' => $invoiceRef,
            'pdfMode'    => true,
        ]);

        if (stripos($html, 'data:image/') !== false) {
            http_response_code(500);
            exit("Erreur PDF : le template invoice.php contient encore une image en base64.");
        }

        // Nettoyer le HTML : scripts et règle @page (conflits avec les paramètres mPDF)
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html);
        $html = preg_replace('/@page\s*\{[^}]*\}/is', '', $html);
        $html = preg_replace('/\s{2,}/', ' ', $html);

        try {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            $mpdf = new \Mpdf\Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4',
                'margin_left' => 10,
                'margin_right' => 10,
                'margin_top' => 10,
                'margin_bottom' => 28,  // espace réservé pour le footer légal (~24mm contenu + 4mm buffer)
                'default_font' => 'dejavusans',
                'tempDir' => $tmpDir,
                'shrink_tables_to_fit' => 1,
            ]);

            $mpdf->simpleTables = true;
            $mpdf->packTableData = true;
            $mpdf->showImageErrors = false;
            $mpdf->useSubstitutions = false;
            $mpdf->SetTitle('Facture ' . $invoiceRef);
            $mpdf->SetAuthor(function_exists('storeName') ? storeName() : 'Application');
            $mpdf->SetDisplayMode('fullpage');

            $mpdf->WriteHTML($html);
            $mpdf->Output('Facture-' . $invoiceRef . '.pdf', 'I');
            exit();
        } catch (\Throwable $e) {
            error_log('mPDF error: ' . $e->getMessage());
            http_response_code(500);
            exit('Erreur PDF : ' . $e->getMessage());
        }
    }


    public function searchEntreprises()
    {
        requireAnyRole(['admin', 'vendeur']);

        $q       = clean($_GET['q'] ?? '');
        $results = $this->entrepriseRepo->search($q);

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($results, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit();
    }

    public function deliveryNote(int $id)
    {
        requireAnyRole(['admin', 'vendeur']);

        $sale = $this->saleRepo->findById($id);
        if (!$sale) {
            Response::redirect('/sales');
        }

        if (!$this->canAccessSale($sale)) {
            Logger::accessDenied($_SERVER['REQUEST_URI'] ?? '/sales/' . $id . '/delivery-note');
            http_response_code(403);
            View::simple('errors/403');
            exit();
        }

        if (($sale['statut'] ?? '') !== 'validee') {
            Session::flash('error', 'Le bon de livraison est disponible uniquement pour une vente validee.');
            Response::redirect('/sales/' . $id);
        }

        $items = $this->saleRepo->getItemsBySale($id);

        if (!empty($sale['invoice_ref'])) {
            $bdlRef = 'BDL-' . substr($sale['invoice_ref'], 4); // FAC-2025-00001 → BDL-2025-00001
        } else {
            $invoiceSequence = $this->saleRepo->getValidatedInvoiceSequence($id);
            $bdlRef          = 'BDL-' . date('Y', strtotime((string)($sale['date_vente'] ?? 'now'))) . '-' . str_pad((string)$invoiceSequence, 5, '0', STR_PAD_LEFT);
        }

        if ((int)($_GET['pdf'] ?? 0) === 1) {
            $this->streamDeliveryNotePdf($sale, $items, $bdlRef);
            return;
        }

        View::simple('sales/delivery-note', [
            'sale'    => $sale,
            'items'   => $items,
            'bdlRef'  => $bdlRef,
            'pdfMode' => false,
        ]);
    }

    private function streamDeliveryNotePdf(array $sale, array $items, string $bdlRef): void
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

        $html = View::captureSimple('sales/delivery-note', [
            'sale'    => $sale,
            'items'   => $items,
            'bdlRef'  => $bdlRef,
            'pdfMode' => true,
        ]);

        if (stripos($html, 'data:image/') !== false) {
            http_response_code(500);
            exit("Erreur PDF : le template delivery-note.php contient encore une image en base64.");
        }

        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html);
        $html = preg_replace('/@page\s*\{[^}]*\}/is', '', $html);
        $html = preg_replace('/\s{2,}/', ' ', $html);

        try {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            $mpdf = new \Mpdf\Mpdf([
                'mode'           => 'utf-8',
                'format'         => 'A4',
                'margin_left'    => 10,
                'margin_right'   => 10,
                'margin_top'     => 10,
                'margin_bottom'  => 28,
                'default_font'   => 'dejavusans',
                'tempDir'        => $tmpDir,
                'shrink_tables_to_fit' => 1,
            ]);

            $mpdf->simpleTables     = true;
            $mpdf->packTableData    = true;
            $mpdf->showImageErrors  = false;
            $mpdf->useSubstitutions = false;
            $mpdf->SetTitle('Bon de Livraison ' . $bdlRef);
            $mpdf->SetAuthor(function_exists('storeName') ? storeName() : 'Application');
            $mpdf->SetDisplayMode('fullpage');

            $mpdf->WriteHTML($html);
            $mpdf->Output('BDL-' . $bdlRef . '.pdf', 'I');
            exit();
        } catch (\Throwable $e) {
            error_log('mPDF error: ' . $e->getMessage());
            http_response_code(500);
            exit('Erreur PDF : ' . $e->getMessage());
        }
    }

    public function uploadBonCommande(int $id)
    {
        requireAnyRole(['admin', 'vendeur']);
        verifyCsrf();

        $sale = $this->saleRepo->findById($id);
        if (!$sale) {
            Session::flash('error', 'Vente introuvable.');
            Response::redirect('/sales');
        }

        if (!$this->canAccessSale($sale)) {
            http_response_code(403);
            View::simple('errors/403');
            exit();
        }

        $file = $_FILES['bon_commande'] ?? null;
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            Session::flash('error', 'Aucun fichier sélectionné.');
            Response::redirect('/sales/' . $id);
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            Session::flash('error', 'Erreur lors du téléversement du fichier.');
            Response::redirect('/sales/' . $id);
        }

        if (($file['size'] ?? 0) > 10 * 1024 * 1024) {
            Session::flash('error', 'Le fichier ne doit pas dépasser 10 Mo.');
            Response::redirect('/sales/' . $id);
        }

        $tmp  = $file['tmp_name'] ?? '';
        $mime = function_exists('mime_content_type') ? (mime_content_type($tmp) ?: '') : '';
        if ($mime !== 'application/pdf') {
            Session::flash('error', 'Seuls les fichiers PDF sont acceptés.');
            Response::redirect('/sales/' . $id);
        }

        $storageDir = ROOT . '/storage/bon_commande';
        if (!is_dir($storageDir) && !mkdir($storageDir, 0775, true) && !is_dir($storageDir)) {
            Session::flash('error', 'Impossible de créer le dossier de stockage.');
            Response::redirect('/sales/' . $id);
        }

        $filename   = 'bc_' . $id . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.pdf';
        $targetPath = $storageDir . '/' . $filename;

        if (!move_uploaded_file($tmp, $targetPath)) {
            Session::flash('error', "Impossible d'enregistrer le fichier sur le serveur.");
            Response::redirect('/sales/' . $id);
        }

        // Compression Ghostscript — si elle échoue, le fichier original est conservé
        $this->compressPdfWithGhostscript($targetPath);

        // Supprimer l'ancien fichier s'il existe
        $oldPath = $sale['bon_commande_path'] ?? '';
        if ($oldPath !== '') {
            $oldAbsolute = ROOT . '/storage/bon_commande/' . basename($oldPath);
            if (is_file($oldAbsolute)) {
                @unlink($oldAbsolute);
            }
        }

        $this->saleRepo->saveBonCommandePath($id, $filename);
        Session::flash('success', 'Bon de commande joint avec succès.');
        Response::redirect('/sales/' . $id);
    }

    /**
     * Compresse un PDF avec Ghostscript (ebook = ~150 dpi, bon compromis qualité/poids).
     * Si Ghostscript est absent, si la commande échoue, ou si le résultat est plus lourd,
     * le fichier original est conservé intact — aucune exception n'est levée.
     */
    private function compressPdfWithGhostscript(string $inputPath): void
    {
        // Détecter le binaire Ghostscript disponible
        $candidates = ['gs', 'gswin64c', 'gswin32c'];
        $gsBin      = null;
        $devNull    = PHP_OS_FAMILY === 'Windows' ? '2>nul' : '2>/dev/null';

        foreach ($candidates as $candidate) {
            exec(escapeshellcmd($candidate) . ' --version ' . $devNull, $vOut, $vCode);
            if ($vCode === 0) {
                $gsBin = $candidate;
                break;
            }
        }

        if ($gsBin === null) {
            // Ghostscript non disponible — fichier original conservé
            return;
        }

        $outputPath = $inputPath . '.tmp_compressed.pdf';

        $cmd = sprintf(
            '%s -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dPDFSETTINGS=/ebook'
            . ' -dNOPAUSE -dQUIET -dBATCH -sOutputFile=%s %s %s',
            escapeshellcmd($gsBin),
            escapeshellarg($outputPath),
            escapeshellarg($inputPath),
            $devNull
        );

        exec($cmd, $cmdOut, $exitCode);

        // Compression échouée ou fichier de sortie absent
        if ($exitCode !== 0 || !is_file($outputPath)) {
            @unlink($outputPath);
            return;
        }

        $origSize = @filesize($inputPath);
        $compSize = @filesize($outputPath);

        // Ne remplacer que si le fichier compressé est valide ET plus petit
        if ($compSize === false || $compSize === 0 || $compSize >= $origSize) {
            @unlink($outputPath);
            return;
        }

        // Substitution atomique : original → compressé
        if (!rename($outputPath, $inputPath)) {
            @unlink($outputPath);
        }
    }

    public function downloadBonCommande(int $id)
    {
        requireAnyRole(['admin', 'vendeur']);

        $sale = $this->saleRepo->findById($id);
        if (!$sale) {
            http_response_code(404);
            exit('Vente introuvable.');
        }

        if (!$this->canAccessSale($sale)) {
            http_response_code(403);
            exit('Accès refusé.');
        }

        $filename = $sale['bon_commande_path'] ?? '';
        if ($filename === '') {
            http_response_code(404);
            exit('Aucun bon de commande joint.');
        }

        $filepath = ROOT . '/storage/bon_commande/' . basename($filename);
        if (!is_file($filepath) || !is_readable($filepath)) {
            http_response_code(404);
            exit('Fichier introuvable sur le serveur.');
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . basename($filename) . '"');
        header('Content-Length: ' . filesize($filepath));
        header('Cache-Control: private, no-cache');
        readfile($filepath);
        exit();
    }

    public function deleteBonCommande(int $id)
    {
        requireAnyRole(['admin', 'vendeur']);
        verifyCsrf();

        $sale = $this->saleRepo->findById($id);
        if (!$sale) {
            Session::flash('error', 'Vente introuvable.');
            Response::redirect('/sales');
        }

        if (!$this->canAccessSale($sale)) {
            http_response_code(403);
            View::simple('errors/403');
            exit();
        }

        $filename = $sale['bon_commande_path'] ?? '';
        if ($filename !== '') {
            $filepath = ROOT . '/storage/bon_commande/' . basename($filename);
            if (is_file($filepath)) {
                @unlink($filepath);
            }
        }

        $this->saleRepo->saveBonCommandePath($id, null);
        Session::flash('success', 'Bon de commande supprimé.');
        Response::redirect('/sales/' . $id);
    }

    public function cancel(int $id)
    {
        requireAnyRole(['admin', 'vendeur']);
        verifyCsrf();

        $sale = $this->saleRepo->findById($id);
        if (!$sale) {
            Session::flash('error', 'Vente introuvable.');
            Response::redirect('/sales');
        }

        if (!$this->canAccessSale($sale)) {
            Logger::accessDenied($_SERVER['REQUEST_URI'] ?? '/sales/' . $id . '/cancel');
            http_response_code(403);
            View::simple('errors/403');
            exit();
        }

        if (($sale['statut'] ?? '') !== 'en_cours') {
            Session::flash('error', 'Seules les ventes en cours peuvent etre annulees.');
            Response::redirect('/sales');
        }

        $motif = trim(clean($_POST['motif'] ?? ''));

        if ($this->saleRepo->cancelDraft($id)) {
            // Restaurer le stock depuis la BD (fonctionne même si session expirée)
            $items = $this->saleRepo->getItemsBySale($id);
            foreach ($items as $item) {
                $this->stockService->incrementer((int)$item['product_id'], (int)$item['quantite']);
            }
            if ($this->saleManager->getDraftId() === $id) {
                $this->saleManager->viderPanier(false); // Ne pas re-restaurer depuis session
                $this->saleManager->clearDraftState();
            }
            $user = currentUser();
            $this->saleRepo->logAudit($id, (int)$user['id'], 'cancelled', $motif);
            Session::flash('success', 'La vente en cours a ete annulee.');
        } else {
            Session::flash('error', "Impossible d'annuler cette vente.");
        }

        Response::redirect('/sales');
    }

    public function refund(int $id)
    {
        requireAnyRole(['admin']);
        verifyCsrf();

        $sale = $this->saleRepo->findById($id);
        if (!$sale) {
            Session::flash('error', 'Vente introuvable.');
            Response::redirect('/sales');
        }

        if (($sale['statut'] ?? '') !== 'validee') {
            Session::flash('error', 'Seules les ventes validees peuvent etre remboursees.');
            Response::redirect('/sales/' . $id);
        }

        $motif = trim(clean($_POST['motif'] ?? ''));

        if ($this->saleRepo->refundSale($id)) {
            $items = $this->saleRepo->getItemsBySale($id);
            foreach ($items as $item) {
                $this->stockService->incrementer((int)$item['product_id'], (int)$item['quantite']);
            }
            $user = currentUser();
            $this->saleRepo->logAudit($id, (int)$user['id'], 'refunded', $motif);
            Session::flash('success', 'Vente remboursee et annulee. Stock restaure.');
        } else {
            Session::flash('error', 'Impossible de rembourser cette vente.');
        }

        Response::redirect('/sales/' . $id);
    }

    private function canAccessSale(array $sale): bool
    {
        if (hasRole('admin')) {
            return true;
        }

        $user = currentUser();
        return isset($sale['user_id']) && (int)$sale['user_id'] === (int)($user['id'] ?? 0);
    }

    private function readSaleDataFromPost(): array
    {
        $modePaiement = clean($_POST['mode_paiement'] ?? 'cash');
        $allowedModes = ['cash', 'carte_bancaire', 'cheque', 'virement'];

        if (!in_array($modePaiement, $allowedModes, true)) {
            $modePaiement = 'cash';
        }

        $numeroCheque = clean($_POST['numero_cheque'] ?? '');
        if ($modePaiement !== 'cheque') {
            $numeroCheque = '';
        }

        $paiementFractionne = !empty($_POST['paiement_fractionne']) ? '1' : '0';
        $modePaiement2      = clean($_POST['mode_paiement_2'] ?? '');

        if (
            $paiementFractionne !== '1'
            || !in_array($modePaiement2, $allowedModes, true)
            || $modePaiement2 === $modePaiement
        ) {
            $modePaiement2      = '';
            $paiementFractionne = '0';
        }

        $numeroCheque2 = clean($_POST['numero_cheque_2'] ?? '');
        if ($modePaiement2 !== 'cheque') {
            $numeroCheque2 = '';
        }

        $montantPaiement2 = round((float)($_POST['montant_paiement_2'] ?? 0), 2);
        if ($paiementFractionne !== '1') {
            $montantPaiement2 = 0.0;
        }

        return [
            'client_type'         => clean($_POST['client_type'] ?? 'particulier') === 'entreprise' ? 'entreprise' : 'particulier',
            'client_nom'          => clean($_POST['client_nom'] ?? ''),
            'client_ice'          => clean($_POST['client_ice'] ?? ''),
            'client_adresse'      => clean($_POST['client_adresse'] ?? ''),
            'client_telephone'    => clean($_POST['client_telephone'] ?? ''),
            'mode_paiement'       => $modePaiement,
            'numero_cheque'       => $numeroCheque,
            'paiement_fractionne' => $paiementFractionne,
            'mode_paiement_2'     => $modePaiement2,
            'numero_cheque_2'     => $numeroCheque2,
            'montant_paiement_2'  => $montantPaiement2,
        ];
    }
}