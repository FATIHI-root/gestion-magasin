<?php

class SaleRepository extends Repository
{
    private string $table      = 'sales';
    private string $tableItems = 'sale_items';

    public function findAll()
    {
        $stmt = $this->db->prepare("SELECT s.*, CONCAT(u.prenom, ' ', u.nom) AS vendeur_nom FROM {$this->table} s LEFT JOIN users u ON s.user_id = u.id ORDER BY CASE WHEN s.statut = 'en_cours' THEN COALESCE(s.updated_at, s.date_vente) ELSE s.date_vente END DESC, s.id DESC");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id)
    {
        $stmt = $this->db->prepare("SELECT s.*, CONCAT(u.prenom, ' ', u.nom) AS vendeur_nom FROM {$this->table} s LEFT JOIN users u ON s.user_id = u.id WHERE s.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByUser(int $userId)
    {
        $stmt = $this->db->prepare("SELECT s.*, CONCAT(u.prenom, ' ', u.nom) AS vendeur_nom FROM {$this->table} s LEFT JOIN users u ON s.user_id = u.id WHERE s.user_id = ? ORDER BY CASE WHEN s.statut = 'en_cours' THEN COALESCE(s.updated_at, s.date_vente) ELSE s.date_vente END DESC, s.id DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function findByStatut(string $statut)
    {
        $stmt = $this->db->prepare("SELECT s.*, CONCAT(u.prenom, ' ', u.nom) AS vendeur_nom FROM {$this->table} s LEFT JOIN users u ON s.user_id = u.id WHERE s.statut = ? ORDER BY CASE WHEN s.statut = 'en_cours' THEN COALESCE(s.updated_at, s.date_vente) ELSE s.date_vente END DESC, s.id DESC");
        $stmt->execute([$statut]);
        return $stmt->fetchAll();
    }

    public function findByUserAndStatut(int $userId, string $statut)
    {
        $stmt = $this->db->prepare("SELECT s.*, CONCAT(u.prenom, ' ', u.nom) AS vendeur_nom FROM {$this->table} s LEFT JOIN users u ON s.user_id = u.id WHERE s.user_id = ? AND s.statut = ? ORDER BY CASE WHEN s.statut = 'en_cours' THEN COALESCE(s.updated_at, s.date_vente) ELSE s.date_vente END DESC, s.id DESC");
        $stmt->execute([$userId, $statut]);
        return $stmt->fetchAll();
    }

    public function findByPeriode(string $debut, string $fin)
    {
        $stmt = $this->db->prepare("SELECT s.*, CONCAT(u.prenom, ' ', u.nom) AS vendeur_nom FROM {$this->table} s LEFT JOIN users u ON s.user_id = u.id WHERE DATE(s.date_vente) BETWEEN ? AND ? AND s.statut = 'validee' ORDER BY s.date_vente DESC");
        $stmt->execute([$debut, $fin]);
        return $stmt->fetchAll();
    }



    public function getValidatedInvoiceSequence(int $saleId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS seq
             FROM {$this->table}
             WHERE statut = 'validee'
               AND (
                    date_vente < (SELECT date_vente FROM {$this->table} WHERE id = ?)
                    OR (
                        date_vente = (SELECT date_vente FROM {$this->table} WHERE id = ?)
                        AND id <= ?
                    )
               )"
        );
        $stmt->execute([$saleId, $saleId, $saleId]);
        $row = $stmt->fetch();
        return (int)($row['seq'] ?? 0);
    }

    public function saveBonCommandePath(int $saleId, ?string $path): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE {$this->table} SET bon_commande_path = ? WHERE id = ?"
        );
        return $stmt->execute([$path, $saleId]);
    }

    public function getChiffreAffaires()
    {
        $stmt = $this->db->prepare("SELECT SUM(total_ttc) AS ca FROM {$this->table} WHERE statut = 'validee'");
        $stmt->execute();
        $row = $stmt->fetch();
        return (float)($row['ca'] ?? 0);
    }

    public function getItemsBySale(int $saleId)
    {
        $stmt = $this->db->prepare(
            "SELECT si.*, p.nom AS product_nom, p.tva_rate, c.nom AS categorie_nom
             FROM {$this->tableItems} si
             JOIN products p ON si.product_id = p.id
             LEFT JOIN categories c ON p.category_id = c.id
             WHERE si.sale_id = ?
             ORDER BY si.id ASC"
        );
        $stmt->execute([$saleId]);
        return $stmt->fetchAll();
    }

    public function findLatestDraftByUser(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT s.*, CONCAT(u.prenom, ' ', u.nom) AS vendeur_nom
             FROM {$this->table} s
             LEFT JOIN users u ON s.user_id = u.id
             WHERE s.user_id = ? AND s.statut = 'en_cours'
             ORDER BY s.updated_at DESC, s.id DESC
             LIMIT 1"
        );
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: null;
    }

    public function save($sale)
    {
        if ($sale instanceof Sale) {
            $stmt = $this->db->prepare(
                "INSERT INTO {$this->table} (user_id, client_type, client_nom, client_ice, client_adresse, client_telephone, mode_paiement, numero_cheque, mode_paiement_2, numero_cheque_2, montant_paiement_1, montant_paiement_2, total_ttc, statut, date_vente)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
            );
            $stmt->execute([
                $sale->getUserId(),
                $sale->getClientType(),
                $sale->getClientNom(),
                $sale->getClientIce(),
                $sale->getClientAdresse(),
                $sale->getClientTelephone(),
                $sale->getModePaiement(),
                $sale->getNumeroCheque(),
                method_exists($sale, 'getModePaiement2') ? $sale->getModePaiement2() : null,
                method_exists($sale, 'getNumeroCheque2') ? $sale->getNumeroCheque2() : null,
                method_exists($sale, 'getMontantPaiement1') ? $sale->getMontantPaiement1() : $sale->getTotalTTC(),
                method_exists($sale, 'getMontantPaiement2') ? $sale->getMontantPaiement2() : 0,
                $sale->getTotalTTC(),
                $sale->getStatut(),
            ]);
        }
        return (int)$this->db->getConnection()->lastInsertId();
    }

    public function createDraft(int $userId, array $draftData = []): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO {$this->table} (user_id, client_type, client_nom, client_ice, client_adresse, client_telephone, mode_paiement, numero_cheque, mode_paiement_2, numero_cheque_2, montant_paiement_1, montant_paiement_2, total_ttc, statut, date_vente)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'en_cours', NOW())"
        );
        $stmt->execute([
            $userId,
            $draftData['client_type'] ?? 'particulier',
            $draftData['client_nom'] ?? null,
            $draftData['client_ice'] ?? null,
            $draftData['client_adresse'] ?? null,
            $draftData['client_telephone'] ?? null,
            $draftData['mode_paiement'] ?? 'cash',
            $draftData['numero_cheque'] ?? null,
            $draftData['mode_paiement_2'] ?? null,
            $draftData['numero_cheque_2'] ?? null,
            (float)($draftData['montant_paiement_1'] ?? ($draftData['total_ttc'] ?? 0)),
            (float)($draftData['montant_paiement_2'] ?? 0),
            (float)($draftData['total_ttc'] ?? 0),
        ]);
        return (int)$this->db->getConnection()->lastInsertId();
    }

    public function updateDraft(int $saleId, array $draftData): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE {$this->table}
             SET client_type = ?,
                 client_nom = ?,
                 client_ice = ?,
                 client_adresse = ?,
                 client_telephone = ?,
                 mode_paiement = ?,
                 numero_cheque = ?,
                 mode_paiement_2 = ?,
                 numero_cheque_2 = ?,
                 montant_paiement_1 = ?,
                 montant_paiement_2 = ?,
                 total_ttc = ?,
                 updated_at = NOW()
             WHERE id = ? AND statut = 'en_cours'"
        );

        return $stmt->execute([
            $draftData['client_type'] ?? 'particulier',
            $draftData['client_nom'] ?? null,
            $draftData['client_ice'] ?? null,
            $draftData['client_adresse'] ?? null,
            $draftData['client_telephone'] ?? null,
            $draftData['mode_paiement'] ?? 'cash',
            $draftData['numero_cheque'] ?? null,
            $draftData['mode_paiement_2'] ?? null,
            $draftData['numero_cheque_2'] ?? null,
            (float)($draftData['montant_paiement_1'] ?? ($draftData['total_ttc'] ?? 0)),
            (float)($draftData['montant_paiement_2'] ?? 0),
            (float)($draftData['total_ttc'] ?? 0),
            $saleId,
        ]);
    }

    public function finalizeSale(int $saleId, array $saleData): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE {$this->table}
             SET client_type = ?,
                 client_nom = ?,
                 client_ice = ?,
                 client_adresse = ?,
                 client_telephone = ?,
                 mode_paiement = ?,
                 numero_cheque = ?,
                 mode_paiement_2 = ?,
                 numero_cheque_2 = ?,
                 montant_paiement_1 = ?,
                 montant_paiement_2 = ?,
                 total_ttc = ?,
                 statut = 'validee',
                 date_vente = NOW(),
                 updated_at = NOW()
             WHERE id = ?"
        );

        $ok = $stmt->execute([
            $saleData['client_type'] ?? 'particulier',
            $saleData['client_nom'] ?? null,
            $saleData['client_ice'] ?? null,
            $saleData['client_adresse'] ?? null,
            $saleData['client_telephone'] ?? null,
            $saleData['mode_paiement'] ?? 'cash',
            $saleData['numero_cheque'] ?? null,
            $saleData['mode_paiement_2'] ?? null,
            $saleData['numero_cheque_2'] ?? null,
            (float)($saleData['montant_paiement_1'] ?? ($saleData['total_ttc'] ?? 0)),
            (float)($saleData['montant_paiement_2'] ?? 0),
            (float)($saleData['total_ttc'] ?? 0),
            $saleId,
        ]);

        if ($ok) {
            // Générer et stocker la référence de facture unique
            // Verrou consultatif pour éviter les doublons en cas d'accès concurrent
            $updatedSale = $this->findById($saleId);
            $year = date('Y', strtotime((string)($updatedSale['date_vente'] ?? 'now')));

            $this->db->prepare("SELECT GET_LOCK('invoice_ref_lock', 5)")->execute();

            $stmtMax = $this->db->prepare(
                "SELECT MAX(CAST(SUBSTRING_INDEX(invoice_ref, '-', -1) AS UNSIGNED)) AS last_seq
                 FROM {$this->table}
                 WHERE invoice_ref LIKE ?"
            );
            $stmtMax->execute(['FAC-' . $year . '-%']);
            $rowMax = $stmtMax->fetch();
            $nextSeq    = (int)($rowMax['last_seq'] ?? 0) + 1;
            $invoiceRef = 'FAC-' . $year . '-' . str_pad((string)$nextSeq, 5, '0', STR_PAD_LEFT);

            $stmt2 = $this->db->prepare(
                "UPDATE {$this->table} SET invoice_ref = ? WHERE id = ? AND invoice_ref IS NULL"
            );
            $stmt2->execute([$invoiceRef, $saleId]);

            $this->db->prepare("SELECT RELEASE_LOCK('invoice_ref_lock')")->execute();
        }

        return $ok;
    }

    public function saveItem($item)
    {
        if ($item instanceof SaleItem) {
            $stmt = $this->db->prepare("INSERT INTO {$this->tableItems} (sale_id, product_id, quantite, prix_unitaire, sous_total) VALUES (?, ?, ?, ?, ?)");
            return $stmt->execute([$item->getSaleId(), $item->getProductId(), $item->getQuantite(), $item->getPrixUnitaire(), $item->getSousTotal()]);
        }
        return false;
    }

    public function replaceItems(int $saleId, array $items): void
    {
        $deleteStmt = $this->db->prepare("DELETE FROM {$this->tableItems} WHERE sale_id = ?");
        $deleteStmt->execute([$saleId]);

        if (empty($items)) {
            return;
        }

        $insertStmt = $this->db->prepare(
            "INSERT INTO {$this->tableItems} (sale_id, product_id, quantite, prix_unitaire, sous_total)
             VALUES (?, ?, ?, ?, ?)"
        );

        foreach ($items as $item) {
            $quantite = (int)($item['quantite'] ?? 0);
            if ($quantite <= 0) {
                continue;
            }

            $prix = (float)($item['prix_unitaire'] ?? 0);
            $insertStmt->execute([
                $saleId,
                (int)$item['product_id'],
                $quantite,
                $prix,
                $prix * $quantite,
            ]);
        }
    }

    public function update($sale)
    {
        if ($sale instanceof Sale) {
            $stmt = $this->db->prepare(
                "UPDATE {$this->table}
                 SET client_type = ?, client_nom = ?, client_ice = ?, client_adresse = ?, client_telephone = ?, mode_paiement = ?, numero_cheque = ?, mode_paiement_2 = ?, numero_cheque_2 = ?, montant_paiement_1 = ?, montant_paiement_2 = ?, statut = ?, total_ttc = ?, updated_at = NOW()
                 WHERE id = ?"
            );
            return $stmt->execute([
                $sale->getClientType(),
                $sale->getClientNom(),
                $sale->getClientIce(),
                $sale->getClientAdresse(),
                $sale->getClientTelephone(),
                $sale->getModePaiement(),
                $sale->getNumeroCheque(),
                method_exists($sale, 'getModePaiement2') ? $sale->getModePaiement2() : null,
                method_exists($sale, 'getNumeroCheque2') ? $sale->getNumeroCheque2() : null,
                method_exists($sale, 'getMontantPaiement1') ? $sale->getMontantPaiement1() : $sale->getTotalTTC(),
                method_exists($sale, 'getMontantPaiement2') ? $sale->getMontantPaiement2() : 0,
                $sale->getStatut(),
                $sale->getTotalTTC(),
                $sale->getId(),
            ]);
        }
        return false;
    }

    public function cancelDraft(int $id)
    {
        $stmt = $this->db->prepare(
            "UPDATE {$this->table}
             SET statut = 'annulee', updated_at = NOW()
             WHERE id = ? AND statut = 'en_cours'"
        );
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    public function refundSale(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE {$this->table}
             SET statut = 'annulee', updated_at = NOW()
             WHERE id = ? AND statut = 'validee'"
        );
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    // --- Audit ---

    public function logAudit(int $saleId, int $userId, string $action, string $motif = ''): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO sale_audit (sale_id, user_id, action, motif) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$saleId, $userId, $action, $motif !== '' ? $motif : null]);
    }

    public function getAuditBySale(int $saleId): array
    {
        $stmt = $this->db->prepare(
            "SELECT sa.*, CONCAT(u.prenom, ' ', u.nom) AS user_nom
             FROM sale_audit sa
             LEFT JOIN users u ON sa.user_id = u.id
             WHERE sa.sale_id = ?
             ORDER BY sa.created_at ASC"
        );
        $stmt->execute([$saleId]);
        return $stmt->fetchAll();
    }

    // --- Pagination ---

    private string $orderClause = "ORDER BY CASE WHEN s.statut = 'en_cours' THEN COALESCE(s.updated_at, s.date_vente) ELSE s.date_vente END DESC, s.id DESC";

    public function countAll(): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) AS nb FROM {$this->table}");
        $stmt->execute();
        return (int)($stmt->fetch()['nb'] ?? 0);
    }

    public function countByUser(int $userId): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) AS nb FROM {$this->table} WHERE user_id = ?");
        $stmt->execute([$userId]);
        return (int)($stmt->fetch()['nb'] ?? 0);
    }

    public function countByStatut(string $statut): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) AS nb FROM {$this->table} WHERE statut = ?");
        $stmt->execute([$statut]);
        return (int)($stmt->fetch()['nb'] ?? 0);
    }

    public function countByUserAndStatut(int $userId, string $statut): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) AS nb FROM {$this->table} WHERE user_id = ? AND statut = ?");
        $stmt->execute([$userId, $statut]);
        return (int)($stmt->fetch()['nb'] ?? 0);
    }

    public function findAllPaginated(int $page, int $perPage): array
    {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare(
            "SELECT s.*, CONCAT(u.prenom, ' ', u.nom) AS vendeur_nom
             FROM {$this->table} s LEFT JOIN users u ON s.user_id = u.id
             {$this->orderClause}
             LIMIT ? OFFSET ?"
        );
        $stmt->execute([$perPage, $offset]);
        return $stmt->fetchAll();
    }

    public function findByUserPaginated(int $userId, int $page, int $perPage): array
    {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare(
            "SELECT s.*, CONCAT(u.prenom, ' ', u.nom) AS vendeur_nom
             FROM {$this->table} s LEFT JOIN users u ON s.user_id = u.id
             WHERE s.user_id = ?
             {$this->orderClause}
             LIMIT ? OFFSET ?"
        );
        $stmt->execute([$userId, $perPage, $offset]);
        return $stmt->fetchAll();
    }

    public function findByStatutPaginated(string $statut, int $page, int $perPage): array
    {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare(
            "SELECT s.*, CONCAT(u.prenom, ' ', u.nom) AS vendeur_nom
             FROM {$this->table} s LEFT JOIN users u ON s.user_id = u.id
             WHERE s.statut = ?
             {$this->orderClause}
             LIMIT ? OFFSET ?"
        );
        $stmt->execute([$statut, $perPage, $offset]);
        return $stmt->fetchAll();
    }

    public function findByUserAndStatutPaginated(int $userId, string $statut, int $page, int $perPage): array
    {
        $offset = ($page - 1) * $perPage;
        $stmt = $this->db->prepare(
            "SELECT s.*, CONCAT(u.prenom, ' ', u.nom) AS vendeur_nom
             FROM {$this->table} s LEFT JOIN users u ON s.user_id = u.id
             WHERE s.user_id = ? AND s.statut = ?
             {$this->orderClause}
             LIMIT ? OFFSET ?"
        );
        $stmt->execute([$userId, $statut, $perPage, $offset]);
        return $stmt->fetchAll();
    }

    public function delete(int $id, string $table = 'sales')
    {
        return parent::delete($id, $this->table);
    }


    public function getChiffreAffairesBetween(?string $dateFrom = null, ?string $dateTo = null)
    {
        $sql = "SELECT SUM(total_ttc) AS ca FROM {$this->table} WHERE statut = 'validee'";
        $params = [];

        if (!empty($dateFrom)) {
            $sql .= " AND DATE(date_vente) >= ?";
            $params[] = $dateFrom;
        }

        if (!empty($dateTo)) {
            $sql .= " AND DATE(date_vente) <= ?";
            $params[] = $dateTo;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return (float)($row['ca'] ?? 0);
    }

    public function countByPeriod(?string $dateFrom = null, ?string $dateTo = null)
    {
        $sql = "SELECT COUNT(*) AS nb FROM {$this->table} WHERE statut = 'validee'";
        $params = [];
    
        if (!empty($dateFrom)) {
            $sql .= " AND DATE(date_vente) >= ?";
            $params[] = $dateFrom;
        }
    
        if (!empty($dateTo)) {
            $sql .= " AND DATE(date_vente) <= ?";
            $params[] = $dateTo;
        }
    
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
    
        return (int)($row['nb'] ?? 0);
    }
    public function getMonthlySales()
    {
        $stmt = $this->db->prepare(
            "SELECT DATE_FORMAT(date_vente, '%Y-%m') AS mois, COUNT(*) AS nb_ventes, SUM(total_ttc) AS ca
             FROM {$this->table} WHERE statut = 'validee' AND date_vente >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
             GROUP BY mois ORDER BY mois ASC"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getTopProducts(int $limit = 5)
    {
        $stmt = $this->db->prepare(
            "SELECT p.nom, SUM(si.quantite) AS total_vendu, SUM(si.sous_total) AS revenu
             FROM sale_items si JOIN products p ON si.product_id = p.id JOIN sales s ON si.sale_id = s.id
             WHERE s.statut = 'validee' GROUP BY p.id ORDER BY total_vendu DESC LIMIT ?"
        );
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }
}
