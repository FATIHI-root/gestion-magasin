<?php

class CategoryRepository extends Repository
{
    private string $table = 'categories';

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

    public function findByNom(string $nom)
    {
        $stmt = $this->db->prepare("SELECT * FROM $this->table WHERE nom = ?");
        $stmt->execute([$nom]);
        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    public function save($category)
    {
        $stmt = $this->db->prepare("INSERT INTO $this->table (nom, description) VALUES (?, ?)");
        return $stmt->execute([$category->getNom(), $category->getDescription()]);
    }

    public function update($category)
    {
        $stmt = $this->db->prepare("UPDATE $this->table SET nom = ?, description = ? WHERE id = ?");
        return $stmt->execute([$category->getNom(), $category->getDescription(), $category->getId()]);
    }

    public function delete(int $id, string $table = 'categories')
    {
        return parent::delete($id, $this->table);
    }

    private function hydrate(array $row)
    {
        return new Category($row['nom'], $row['description'] ?? '', (int)$row['id'], $row['created_at'] ?? '');
    }

    private function hydrateAll(array $rows)
    {
        return array_map(fn($row) => $this->hydrate($row), $rows);
    }
}
