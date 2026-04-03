<?php

class UserRepository extends Repository
{
    private string $table = 'users';

    public function findAll()
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} ORDER BY created_at DESC");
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

    public function findByEmail(string $email)
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE email = ?");
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    public function findByEmailOrUsername(string $identifier)
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE email = ? OR username = ? LIMIT 1");
        $stmt->execute([$identifier, $identifier]);
        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    public function findByRole(string $role)
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE role = ?");
        $stmt->execute([$role]);
        return $this->hydrateAll($stmt->fetchAll());
    }

    public function save($user)
    {
        $stmt = $this->db->prepare("INSERT INTO {$this->table} (nom, prenom, username, email, password, role, supplier_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([$user->getNom(), $user->getPrenom(), $user->getUsername(), $user->getEmail(), $user->getPassword(), $user->getRole(), $user->getSupplierId()]);
    }

    public function update($user)
    {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET nom = ?, prenom = ?, username = ?, email = ?, role = ?, supplier_id = ?, is_active = ? WHERE id = ?");
        return $stmt->execute([$user->getNom(), $user->getPrenom(), $user->getUsername(), $user->getEmail(), $user->getRole(), $user->getSupplierId(), $user->getIsActive(), $user->getId()]);
    }

    /** Enregistre la date/heure de la derniere connexion. */
    public function updateLastLogin(int $id)
    {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET last_login_at = NOW() WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /** Met a jour le mot de passe d'un utilisateur. */
    public function updatePassword(int $id, string $hashedPassword)
    {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET password = ? WHERE id = ?");
        return $stmt->execute([$hashedPassword, $id]);
    }

    public function delete(int $id, string $table = 'users')
    {
        return parent::delete($id, $this->table);
    }

    private function hydrate(array $row)
    {
        return new User($row['nom'], $row['prenom'], $row['email'], $row['password'], $row['role'], $row['supplier_id'] ? (int)$row['supplier_id'] : null, (int)$row['is_active'], (int)$row['id'], $row['created_at'], $row['last_login_at'] ?? null, $row['username'] ?? null);
    }

    private function hydrateAll(array $rows)
    {
        return array_map(fn($row) => $this->hydrate($row), $rows);
    }
}
