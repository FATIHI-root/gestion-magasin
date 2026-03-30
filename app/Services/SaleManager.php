<?php

/**
 * Gestion du processus de vente : panier, brouillon BDD, validation, calcul TTC.
 * Transactions PDO pour garantir l'integrite.
 */
class SaleManager
{
    private const SESSION_PANIER_KEY      = 'panier';
    private const SESSION_DRAFT_ID_KEY    = 'sale_draft_id';
    private const SESSION_DRAFT_CLIENT_KEY = 'sale_draft_client';
    private const SESSION_FORCE_NEW_KEY    = 'sale_force_new_draft';

    private SaleRepository    $saleRepo;
    private ProductRepository $productRepo;
    private StockService      $stockService;
    private Database          $db;

    public function __construct()
    {
        $this->saleRepo     = new SaleRepository();
        $this->productRepo  = new ProductRepository();
        $this->stockService = new StockService();
        $this->db           = Database::getInstance();
    }

    public function ajouterAuPanier(int $productId, int $quantite)
    {
        $product = $this->productRepo->findById($productId);
        if (!$product) return false;

        if (!$this->stockService->estSuffisant($productId, $quantite)) {
            Logger::stockInsufficient($productId, $quantite, $product->getQuantiteStock());
            return false;
        }

        $panier = Session::get(self::SESSION_PANIER_KEY) ?? [];

        if (isset($panier[$productId])) {
            $panier[$productId]['quantite'] += $quantite;
        } else {
            $panier[$productId] = [
                'product_id'    => $productId,
                'nom'           => $product->getNom(),
                'prix_unitaire' => $product->getPrixVente(),
                'quantite'      => $quantite,
            ];
        }

        Session::set(self::SESSION_PANIER_KEY, $panier);
        // Réserver le stock immédiatement (décrémentation réelle)
        $this->stockService->decrementer($productId, $quantite);
        Logger::info('CART_ADD', "Produit #{$productId} ({$product->getNom()}) x{$quantite} ajoute au panier");
        return true;
    }

    public function retirerDuPanier(int $productId)
    {
        $panier = Session::get(self::SESSION_PANIER_KEY) ?? [];
        $qty    = (int)($panier[$productId]['quantite'] ?? 0);
        $nom    = $panier[$productId]['nom'] ?? '?';
        if ($qty > 0) {
            $this->stockService->incrementer($productId, $qty);
        }
        unset($panier[$productId]);
        Session::set(self::SESSION_PANIER_KEY, $panier);
        Logger::info('CART_REMOVE', "Produit #{$productId} ({$nom}) retire du panier");
    }

    public function viderPanier(bool $restoreStock = true): void
    {
        if ($restoreStock) {
            $panier = $this->getPanier();
            foreach ($panier as $item) {
                $this->stockService->incrementer((int)$item['product_id'], (int)$item['quantite']);
            }
        }
        Session::remove(self::SESSION_PANIER_KEY);
    }

    public function getPanier()
    {
        return Session::get(self::SESSION_PANIER_KEY) ?? [];
    }

    public function calculerTotal()
    {
        $total = 0.0;
        foreach ($this->getPanier() as $item) {
            $total += ((float)$item['prix_unitaire']) * ((int)$item['quantite']);
        }
        return $total;
    }

    public function getDraftId(): ?int
    {
        $draftId = Session::get(self::SESSION_DRAFT_ID_KEY);
        return $draftId ? (int)$draftId : null;
    }

    public function setDraftId(int $draftId): void
    {
        Session::set(self::SESSION_DRAFT_ID_KEY, $draftId);
    }

    public function clearDraftState(): void
    {
        Session::remove(self::SESSION_DRAFT_ID_KEY);
        Session::remove(self::SESSION_DRAFT_CLIENT_KEY);
        Session::remove(self::SESSION_FORCE_NEW_KEY);
    }

    public function markNextDraftAsNew(): void
    {
        Session::set(self::SESSION_FORCE_NEW_KEY, true);
    }

    public function getDraftClientData(): array
    {
        return Session::get(self::SESSION_DRAFT_CLIENT_KEY) ?? [];
    }

    public function rememberDraftClientData(array $clientData): void
    {
        Session::set(self::SESSION_DRAFT_CLIENT_KEY, $this->normalizeSaleData($clientData));
    }

    public function forgetDraftClientData(): void
    {
        Session::remove(self::SESSION_DRAFT_CLIENT_KEY);
    }

    public function getDraftSaleById(?int $draftId): ?array
    {
        if (!$draftId) {
            return null;
        }
        return $this->saleRepo->findById($draftId);
    }

    public function syncDraft(int $userId, array $saleData = []): ?int
    {
        $panier = $this->getPanier();
        $total = $this->calculerTotal();
        $draftData = $this->normalizeSaleData(array_merge($this->getDraftClientData(), $saleData), $total);
        $draftData['total_ttc'] = $total;

        $draftId = $this->getDraftId();
        $draft = $draftId ? $this->saleRepo->findById($draftId) : null;
        $forceNewDraft = (bool)Session::get(self::SESSION_FORCE_NEW_KEY);

        // Par defaut on reprend la vente en cours, sauf si l'utilisateur a demande une nouvelle vente vide.
        if (!$forceNewDraft && (!$draft || ($draft['statut'] ?? '') !== 'en_cours' || (int)($draft['user_id'] ?? 0) !== $userId)) {
            $draft = $this->saleRepo->findLatestDraftByUser($userId);
        }

        if (!$draft && empty($panier) && empty(trim((string)($draftData['client_nom'] ?? '')))) {
            return null;
        }

        if (!$draft || $forceNewDraft) {
            $draftId = $this->saleRepo->createDraft($userId, $draftData);
            $draft = $this->saleRepo->findById($draftId);
            Session::remove(self::SESSION_FORCE_NEW_KEY);
        } else {
            $draftId = (int)$draft['id'];
            $this->saleRepo->updateDraft($draftId, $draftData);
        }

        $this->saleRepo->replaceItems($draftId, array_values($panier));
        $this->setDraftId($draftId);
        $this->rememberDraftClientData($draftData);

        return $draftId;
    }

    public function resumeLatestDraft(int $userId): ?array
    {
        Session::remove(self::SESSION_FORCE_NEW_KEY);
        $draft = $this->saleRepo->findLatestDraftByUser($userId);
        if (!$draft) {
            return null;
        }

        return $this->resumeDraftById((int)$draft['id'], $userId);
    }

    public function resumeDraftById(int $saleId, int $userId): ?array
    {
        Session::remove(self::SESSION_FORCE_NEW_KEY);
        $draft = $this->saleRepo->findById($saleId);
        if (!$draft) {
            return null;
        }

        if ((int)($draft['user_id'] ?? 0) !== $userId || ($draft['statut'] ?? '') !== 'en_cours') {
            return null;
        }

        $items = $this->saleRepo->getItemsBySale((int)$draft['id']);
        $panier = [];

        foreach ($items as $item) {
            $panier[(int)$item['product_id']] = [
                'product_id'    => (int)$item['product_id'],
                'nom'           => $item['product_nom'] ?? 'Produit',
                'prix_unitaire' => (float)$item['prix_unitaire'],
                'quantite'      => (int)$item['quantite'],
            ];
        }

        Session::set(self::SESSION_PANIER_KEY, $panier);
        $this->setDraftId((int)$draft['id']);
        $this->rememberDraftClientData([
            'client_type'      => $draft['client_type'] ?? 'particulier',
            'client_nom'       => $draft['client_nom'] ?? '',
            'client_ice'       => $draft['client_ice'] ?? '',
            'client_adresse'   => $draft['client_adresse'] ?? '',
            'client_telephone' => $draft['client_telephone'] ?? '',
            'mode_paiement'      => $draft['mode_paiement'] ?? 'cash',
            'numero_cheque'      => $draft['numero_cheque'] ?? '',
            'paiement_fractionne' => !empty($draft['mode_paiement_2']) ? '1' : '0',
            'mode_paiement_2'    => $draft['mode_paiement_2'] ?? '',
            'numero_cheque_2'    => $draft['numero_cheque_2'] ?? '',
            'montant_paiement_1' => (float)($draft['montant_paiement_1'] ?? 0),
            'montant_paiement_2' => (float)($draft['montant_paiement_2'] ?? 0),
        ]);

        return $draft;
    }

    public function valider(int $userId, array $clientData = [])
    {
        $panier = $this->getPanier();
        if (empty($panier)) return false;

        try {
            $this->db->beginTransaction();

            $total = $this->calculerTotal();
            $saleData = $this->normalizeSaleData(array_merge($this->getDraftClientData(), $clientData), $total);
            $saleData['total_ttc'] = $total;

            $draftId = $this->syncDraft($userId, $saleData);
            if (!$draftId) {
                $this->db->rollBack();
                return false;
            }

            foreach ($panier as $item) {
                if (!$this->stockService->estSuffisant($item['product_id'], $item['quantite'])) {
                    $this->db->rollBack();
                    Logger::stockInsufficient($item['product_id'], $item['quantite'], 0);
                    return false;
                }
            }

            $this->saleRepo->replaceItems($draftId, array_values($panier));
            $this->saleRepo->finalizeSale($draftId, $saleData);
            // Le stock a déjà été réservé (décrémenté) à l'ajout au panier

            $this->db->commit();
            $this->viderPanier();
            $this->clearDraftState();

            $this->saleRepo->logAudit($draftId, $userId, 'validated');
            Logger::saleValidated($draftId, $total, $saleData['client_nom'] ?? '—');
            return $draftId;

        } catch (Exception $e) {
            if ($this->db->getConnection()->inTransaction()) {
                $this->db->rollBack();
            }
            Logger::exception($e);
            return false;
        }
    }

    private function normalizeSaleData(array $saleData, float $totalTtc = 0): array
    {
        $allowedModes = ['cash', 'carte_bancaire', 'cheque', 'virement'];

        $modePaiement = $saleData['mode_paiement'] ?? 'cash';
        if (!in_array($modePaiement, $allowedModes, true)) {
            $modePaiement = 'cash';
        }

        $numeroCheque = trim((string)($saleData['numero_cheque'] ?? ''));
        if ($modePaiement !== 'cheque') {
            $numeroCheque = '';
        }

        $paiementFractionne = !empty($saleData['paiement_fractionne']) && (string)$saleData['paiement_fractionne'] !== '0';
        $modePaiement2 = trim((string)($saleData['mode_paiement_2'] ?? ''));
        if (!$paiementFractionne || !in_array($modePaiement2, $allowedModes, true) || $modePaiement2 === $modePaiement) {
            $modePaiement2 = '';
        }

        $numeroCheque2 = trim((string)($saleData['numero_cheque_2'] ?? ''));
        if ($modePaiement2 !== 'cheque') {
            $numeroCheque2 = '';
        }

        $montant2 = round((float)($saleData['montant_paiement_2'] ?? 0), 2);
        if (empty($modePaiement2) || $montant2 <= 0 || $montant2 >= $totalTtc) {
            $modePaiement2 = '';
            $numeroCheque2 = '';
            $montant2 = 0.0;
            $paiementFractionne = false;
        }

        $montant1 = round(max($totalTtc - $montant2, 0), 2);
        if (!$paiementFractionne) {
            $montant1 = round($totalTtc, 2);
        }

        return [
            'client_type'        => ($saleData['client_type'] ?? 'particulier') === 'entreprise' ? 'entreprise' : 'particulier',
            'client_nom'         => trim((string)($saleData['client_nom'] ?? '')),
            'client_ice'         => trim((string)($saleData['client_ice'] ?? '')),
            'client_adresse'     => trim((string)($saleData['client_adresse'] ?? '')),
            'client_telephone'   => trim((string)($saleData['client_telephone'] ?? '')),
            'mode_paiement'      => $modePaiement,
            'numero_cheque'      => $numeroCheque,
            'paiement_fractionne' => $paiementFractionne ? '1' : '0',
            'mode_paiement_2'    => $modePaiement2,
            'numero_cheque_2'    => $numeroCheque2,
            'montant_paiement_1' => $montant1,
            'montant_paiement_2' => $montant2,
            'total_ttc'          => round($totalTtc, 2),
        ];
    }
}

