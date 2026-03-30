<?php

class SupplierRepository extends Repository
{
    private string $table = 'suppliers';

    public function findAll()
    {
        $stmt = $this->db->prepare("SELECT * FROM $this->table ORDER BY nom ASC");
        $stmt->execute();
        return $this->hydrateAll($stmt->fetchAll());
    }

    public function findById(int $id)
    {
        $stmt = $this->db->prepare("SELECT * FROM $this->table WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    public function save($supplier)
    {
        $stmt = $this->db->prepare("INSERT INTO $this->table (nom, email, telephone, adresse) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$supplier->getNom(), $supplier->getEmail(), $supplier->getTelephone(), $supplier->getAdresse()]);
    }

    public function update($supplier)
    {
        $stmt = $this->db->prepare("UPDATE $this->table SET nom = ?, email = ?, telephone = ?, adresse = ? WHERE id = ?");
        return $stmt->execute([$supplier->getNom(), $supplier->getEmail(), $supplier->getTelephone(), $supplier->getAdresse(), $supplier->getId()]);
    }

    public function delete(int $id, string $table = 'suppliers')
    {
        return parent::delete($id, $this->table);
    }

    private function hydrate(array $row)
    {
        return new Supplier($row['nom'], $row['email'], $row['telephone'] ?? '', $row['adresse'] ?? '', (int)$row['id'], $row['created_at'] ?? '');
    }

    private function hydrateAll(array $rows)
    {
        return array_map(fn($row) => $this->hydrate($row), $rows);
    }
}
