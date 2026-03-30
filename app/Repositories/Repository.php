<?php

abstract class Repository implements RepositoryInterface
{
    protected Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    abstract public function findAll();
    abstract public function findById(int $id);
    abstract public function save($entity);
    abstract public function update($entity);

    public function delete(int $id, string $table)
    {
        $stmt = $this->db->prepare("DELETE FROM $table WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
