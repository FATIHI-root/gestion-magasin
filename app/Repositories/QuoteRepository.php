<?php

class QuoteRepository extends Repository
{
    private string $table      = 'quotes';
    private string $tableItems = 'quote_items';

    private string $orderClause = "ORDER BY CASE WHEN q.statut = 'en_cours' THEN COALESCE(q.updated_at, q.date_devis) ELSE q.date_devis END DESC, q.id DESC";

    public function findAll()
    {
        $stmt = $this->db->prepare(
            "SELECT q.*, CONCAT(u.prenom, ' ', u.nom) AS vendeur_nom
             FROM {$this->table} q
             LEFT JOIN users u ON q.user_id = u.id
             {$this->orderClause}"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function save($entity) { return null; }
    public function update($entity) { return null; }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT q.*, CONCAT(u.prenom, ' ', u.nom) AS vendeur_nom
             FROM {$this->table} q
             LEFT JOIN users u ON q.user_id = u.id
             WHERE q.id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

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
            "SELECT q.*, CONCAT(u.prenom, ' ', u.nom) AS vendeur_nom
             FROM {$this->table} q LEFT JOIN users u ON q.user_id = u.id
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
            "SELECT q.*, CONCAT(u.prenom, ' ', u.nom) AS vendeur_nom
             FROM {$this->table} q LEFT JOIN users u ON q.user_id = u.id
             WHERE q.user_id = ?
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
            "SELECT q.*, CONCAT(u.prenom, ' ', u.nom) AS vendeur_nom
             FROM {$this->table} q LEFT JOIN users u ON q.user_id = u.id
             WHERE q.statut = ?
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
            "SELECT q.*, CONCAT(u.prenom, ' ', u.nom) AS vendeur_nom
             FROM {$this->table} q LEFT JOIN users u ON q.user_id = u.id
             WHERE q.user_id = ? AND q.statut = ?
             {$this->orderClause}
             LIMIT ? OFFSET ?"
        );
        $stmt->execute([$userId, $statut, $perPage, $offset]);
        return $stmt->fetchAll();
    }

    public function createDraft(int $userId, array $data = []): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO {$this->table}
             (user_id, client_type, client_nom, client_ice, client_adresse, client_telephone, total_ht, total_tva, total_ttc, statut, date_devis)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'en_cours', NOW())"
        );
        $stmt->execute([
            $userId,
            $data['client_type'] ?? 'particulier',
            $data['client_nom'] ?? null,
            $data['client_ice'] ?? null,
            $data['client_adresse'] ?? null,
            $data['client_telephone'] ?? null,
            (float)($data['total_ht'] ?? 0),
            (float)($data['total_tva'] ?? 0),
            (float)($data['total_ttc'] ?? 0),
        ]);
        return (int)$this->db->getConnection()->lastInsertId();
    }

    public function updateDraft(int $quoteId, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE {$this->table}
             SET client_type = ?, client_nom = ?, client_ice = ?, client_adresse = ?,
                 client_telephone = ?, total_ht = ?, total_tva = ?, total_ttc = ?,
                 updated_at = NOW()
             WHERE id = ? AND statut = 'en_cours'"
        );
        return $stmt->execute([
            $data['client_type'] ?? 'particulier',
            $data['client_nom'] ?? null,
            $data['client_ice'] ?? null,
            $data['client_adresse'] ?? null,
            $data['client_telephone'] ?? null,
            (float)($data['total_ht'] ?? 0),
            (float)($data['total_tva'] ?? 0),
            (float)($data['total_ttc'] ?? 0),
            $quoteId,
        ]);
    }

    public function finalizeQuote(int $quoteId, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE {$this->table}
             SET client_type = ?, client_nom = ?, client_ice = ?, client_adresse = ?,
                 client_telephone = ?, total_ht = ?, total_tva = ?, total_ttc = ?,
                 statut = 'validee', date_devis = NOW(), updated_at = NOW()
             WHERE id = ?"
        );
        $ok = $stmt->execute([
            $data['client_type'] ?? 'particulier',
            $data['client_nom'] ?? null,
            $data['client_ice'] ?? null,
            $data['client_adresse'] ?? null,
            $data['client_telephone'] ?? null,
            (float)($data['total_ht'] ?? 0),
            (float)($data['total_tva'] ?? 0),
            (float)($data['total_ttc'] ?? 0),
            $quoteId,
        ]);

        if ($ok) {
            $year = date('Y');

            $this->db->prepare("SELECT GET_LOCK('quote_ref_lock', 5)")->execute();

            $stmtMax = $this->db->prepare(
                "SELECT MAX(CAST(SUBSTRING_INDEX(quote_ref, '-', -1) AS UNSIGNED)) AS last_seq
                 FROM {$this->table} WHERE quote_ref LIKE ?"
            );
            $stmtMax->execute(['DEV-' . $year . '-%']);
            $rowMax   = $stmtMax->fetch();
            $nextSeq  = (int)($rowMax['last_seq'] ?? 0) + 1;
            $quoteRef = 'DEV-' . $year . '-' . str_pad((string)$nextSeq, 5, '0', STR_PAD_LEFT);

            $stmt2 = $this->db->prepare(
                "UPDATE {$this->table} SET quote_ref = ? WHERE id = ? AND quote_ref IS NULL"
            );
            $stmt2->execute([$quoteRef, $quoteId]);

            $this->db->prepare("SELECT RELEASE_LOCK('quote_ref_lock')")->execute();
        }

        return $ok;
    }

    public function getValidatedQuoteSequence(int $quoteId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS seq
             FROM {$this->table}
             WHERE statut = 'validee'
               AND (
                    date_devis < (SELECT date_devis FROM {$this->table} WHERE id = ?)
                    OR (
                        date_devis = (SELECT date_devis FROM {$this->table} WHERE id = ?)
                        AND id <= ?
                    )
               )"
        );
        $stmt->execute([$quoteId, $quoteId, $quoteId]);
        $row = $stmt->fetch();
        return (int)($row['seq'] ?? 0);
    }

    public function cancelQuote(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE {$this->table} SET statut = 'annulee', updated_at = NOW() WHERE id = ? AND statut != 'annulee'"
        );
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    public function markConverted(int $id): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE {$this->table} SET statut = 'convertie', updated_at = NOW() WHERE id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    public function markConverted(int $quoteId, int $saleId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE {$this->table} SET sale_id = ?, updated_at = NOW() WHERE id = ?"
        );
        $stmt->execute([$saleId, $quoteId]);
        return $stmt->rowCount() > 0;
    }

    public function getItemsByQuote(int $quoteId): array
    {
        $stmt = $this->db->prepare(
            "SELECT qi.*, p.nom AS product_nom, c.nom AS categorie_nom
             FROM {$this->tableItems} qi
             JOIN products p ON qi.product_id = p.id
             LEFT JOIN categories c ON p.category_id = c.id
             WHERE qi.quote_id = ?
             ORDER BY qi.id ASC"
        );
        $stmt->execute([$quoteId]);
        return $stmt->fetchAll();
    }

    public function replaceItems(int $quoteId, array $items): void
    {
        $deleteStmt = $this->db->prepare("DELETE FROM {$this->tableItems} WHERE quote_id = ?");
        $deleteStmt->execute([$quoteId]);

        if (empty($items)) {
            return;
        }

        $insertStmt = $this->db->prepare(
            "INSERT INTO {$this->tableItems} (quote_id, product_id, quantite, prix_unitaire, tva_rate, sous_total)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        foreach ($items as $item) {
            $quantite = (int)($item['quantite'] ?? 0);
            if ($quantite <= 0) {
                continue;
            }
            $prix = (float)($item['prix_unitaire'] ?? 0);
            $tva  = (float)($item['tva_rate'] ?? 20);
            $insertStmt->execute([
                $quoteId,
                (int)$item['product_id'],
                $quantite,
                $prix,
                $tva,
                $prix * $quantite,
            ]);
        }
    }
}
