<?php

class EntrepriseRepository extends Repository
{
    private string $table = 'entreprises';

    public function findAll()
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} ORDER BY nom ASC");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findById(int $id)
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function save($entity) { return null; }
    public function update($entity) { return null; }

    /**
     * Recherche les entreprises dont le nom contient $q (max 10 résultats).
     */
    public function search(string $q): array
    {
        $q = trim($q);
        if ($q === '') {
            return [];
        }
        $like = '%' . $q . '%';
        $stmt = $this->db->prepare(
            "SELECT id, nom, ice, adresse, telephone
             FROM {$this->table}
             WHERE nom LIKE ?
             ORDER BY nom ASC
             LIMIT 10"
        );
        $stmt->execute([$like]);
        return $stmt->fetchAll();
    }

    /**
     * Sauvegarde ou met à jour une entreprise.
     * - Si ICE fourni  → cherche par ICE ; met à jour ou insère
     * - Sinon          → cherche par nom exact ; met à jour ou insère
     */
    public function upsert(string $nom, string $ice, string $adresse, string $telephone): void
    {
        $nom       = trim($nom);
        $ice       = trim($ice);
        $adresse   = trim($adresse) ?: null;
        $telephone = trim($telephone) ?: null;

        if ($nom === '') {
            return;
        }

        if ($ice !== '') {
            $stmt = $this->db->prepare("SELECT id FROM {$this->table} WHERE ice = ?");
            $stmt->execute([$ice]);
            $existing = $stmt->fetch();
            if ($existing) {
                $this->db->prepare(
                    "UPDATE {$this->table} SET nom = ?, adresse = ?, telephone = ?, updated_at = NOW() WHERE id = ?"
                )->execute([$nom, $adresse, $telephone, $existing['id']]);
            } else {
                $this->db->prepare(
                    "INSERT INTO {$this->table} (nom, ice, adresse, telephone) VALUES (?, ?, ?, ?)"
                )->execute([$nom, $ice, $adresse, $telephone]);
            }
        } else {
            $stmt = $this->db->prepare("SELECT id FROM {$this->table} WHERE nom = ?");
            $stmt->execute([$nom]);
            $existing = $stmt->fetch();
            if ($existing) {
                $this->db->prepare(
                    "UPDATE {$this->table} SET adresse = ?, telephone = ?, updated_at = NOW() WHERE id = ?"
                )->execute([$adresse, $telephone, $existing['id']]);
            } else {
                $this->db->prepare(
                    "INSERT INTO {$this->table} (nom, ice, adresse, telephone) VALUES (?, NULL, ?, ?)"
                )->execute([$nom, $adresse, $telephone]);
            }
        }
    }
}
