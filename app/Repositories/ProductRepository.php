<?php

class ProductRepository extends Repository
{
    private string $table = 'products';

    public function findAll()
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} ORDER BY nom ASC");
        $stmt->execute();
        return $this->hydrateAll($stmt->fetchAll());
    }

    public function findById(int $id)
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    public function findByCategory(int $categoryId)
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE category_id = ? ORDER BY nom ASC");
        $stmt->execute([$categoryId]);
        return $this->hydrateAll($stmt->fetchAll());
    }

    public function findBySupplier(int $supplierId)
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE supplier_id = ? ORDER BY nom ASC");
        $stmt->execute([$supplierId]);
        return $this->hydrateAll($stmt->fetchAll());
    }

    public function search(string $query)
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE nom LIKE ? ORDER BY nom ASC");
        $stmt->execute(['%' . $query . '%']);
        return $this->hydrateAll($stmt->fetchAll());
    }

    public function filter(array $filters = [])
    {
        $sql = "SELECT * FROM {$this->table} WHERE 1=1";
        $params = [];

        if (!empty($filters['search'])) {
            $sql .= " AND nom LIKE ?";
            $params[] = '%' . $filters['search'] . '%';
        }

        if (!empty($filters['category_id'])) {
            $sql .= " AND category_id = ?";
            $params[] = (int)$filters['category_id'];
        }

        if (!empty($filters['supplier_id'])) {
            $sql .= " AND supplier_id = ?";
            $params[] = (int)$filters['supplier_id'];
        }

        if (!empty($filters['stock_status'])) {
            if ($filters['stock_status'] === 'rupture') {
                $sql .= " AND quantite_stock <= 0";
            } elseif ($filters['stock_status'] === 'alerte') {
                $sql .= " AND quantite_stock > 0 AND quantite_stock <= seuil_alerte";
            } elseif ($filters['stock_status'] === 'ok') {
                $sql .= " AND quantite_stock > seuil_alerte";
            }
        }

        $sql .= " ORDER BY nom ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $this->hydrateAll($stmt->fetchAll());
    }

    public function findSousSeuilAlerte()
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE quantite_stock <= seuil_alerte ORDER BY quantite_stock ASC");
        $stmt->execute();
        return $this->hydrateAll($stmt->fetchAll());
    }

    public function findEnRupture()
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE quantite_stock <= 0 ORDER BY nom ASC");
        $stmt->execute();
        return $this->hydrateAll($stmt->fetchAll());
    }

    public function findEnAlerte()
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE quantite_stock > 0 AND quantite_stock <= seuil_alerte ORDER BY quantite_stock ASC");
        $stmt->execute();
        return $this->hydrateAll($stmt->fetchAll());
    }

    public function findEnStock()
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE quantite_stock > seuil_alerte ORDER BY nom ASC");
        $stmt->execute();
        return $this->hydrateAll($stmt->fetchAll());
    }

    public function save($product)
    {
        $stmt = $this->db->prepare("INSERT INTO {$this->table} (nom, description, prix_achat, prix_vente, quantite_stock, seuil_alerte, category_id, supplier_id, tva_rate) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([$product->getNom(), $product->getDescription(), $product->getPrixAchat(), $product->getPrixVente(), $product->getQuantiteStock(), $product->getSeuilAlerte(), $product->getCategoryId(), $product->getSupplierId(), $product->getTvaRate()]);
    }

    public function update($product)
    {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET nom = ?, description = ?, prix_achat = ?, prix_vente = ?, quantite_stock = ?, seuil_alerte = ?, category_id = ?, supplier_id = ?, tva_rate = ? WHERE id = ?");
        return $stmt->execute([$product->getNom(), $product->getDescription(), $product->getPrixAchat(), $product->getPrixVente(), $product->getQuantiteStock(), $product->getSeuilAlerte(), $product->getCategoryId(), $product->getSupplierId(), $product->getTvaRate(), $product->getId()]);
    }

    public function updateStock(int $id, int $quantite)
    {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET quantite_stock = ? WHERE id = ?");
        return $stmt->execute([$quantite, $id]);
    }

    /**
     * Décrémentation atomique : garantit qu'on ne descend pas sous 0 même en concurrence.
     * Retourne true si la mise à jour a eu lieu, false si stock insuffisant.
     */
    public function decrementStockAtomic(int $id, int $quantite): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE {$this->table} SET quantite_stock = quantite_stock - ? WHERE id = ? AND quantite_stock >= ?"
        );
        $stmt->execute([$quantite, $id, $quantite]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Incrémentation atomique du stock.
     */
    public function incrementStockAtomic(int $id, int $quantite): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE {$this->table} SET quantite_stock = quantite_stock + ? WHERE id = ?"
        );
        $stmt->execute([$quantite, $id]);
        return $stmt->rowCount() > 0;
    }

    public function delete(int $id, string $table = 'products')
    {
        return parent::delete($id, $this->table);
    }

    public function getTopVendusBySupplier(int $supplierId, int $limit = 10)
    {
        $stmt = $this->db->prepare(
            "SELECT p.nom, COALESCE(SUM(si.quantite), 0) AS total_vendu, p.quantite_stock, p.seuil_alerte
             FROM products p
             LEFT JOIN sale_items si ON si.product_id = p.id
             LEFT JOIN sales s ON si.sale_id = s.id AND s.statut = 'validee'
             WHERE p.supplier_id = ?
             GROUP BY p.id ORDER BY total_vendu DESC LIMIT ?"
        );
        $stmt->execute([$supplierId, $limit]);
        return $stmt->fetchAll();
    }

    private function hydrate(array $row)
    {
        return new Product($row['nom'], $row['description'] ?? '', (float)$row['prix_achat'], (float)$row['prix_vente'], (int)$row['quantite_stock'], (int)$row['seuil_alerte'], (int)$row['category_id'], (int)$row['supplier_id'], (float)($row['tva_rate'] ?? 20), (int)$row['id'], $row['created_at'] ?? '');
    }

    private function hydrateAll(array $rows)
    {
        return array_map(fn($row) => $this->hydrate($row), $rows);
    }
}
