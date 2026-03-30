<?php

/**
 * Interface pour tous les Repositories.
 * Impose l'implementation des methodes CRUD de base.
 * (Concept Interface — Chap 3 POO)
 */
interface RepositoryInterface
{
    public function findAll();
    public function findById(int $id);
    public function save($entity);
    public function update($entity);
    public function delete(int $id, string $table);
}
