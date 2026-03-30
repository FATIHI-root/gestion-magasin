<?php

/**
 * Validation des donnees de formulaire.
 */
class Validator
{
    private array $data;
    private array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /** Champ obligatoire non vide. */
    public function required(string $field, string $label): self
    {
        if (empty(trim($this->data[$field] ?? ''))) {
            $this->errors[$field] = "$label est obligatoire.";
        }
        return $this;
    }

    /** Longueur minimale. */
    public function minLength(string $field, int $min, string $label): self
    {
        $val = $this->data[$field] ?? '';
        if (!empty($val) && mb_strlen($val) < $min) {
            $this->errors[$field] = "$label doit contenir au moins $min caracteres.";
        }
        return $this;
    }

    /** Longueur maximale. */
    public function maxLength(string $field, int $max, string $label): self
    {
        $val = $this->data[$field] ?? '';
        if (mb_strlen($val) > $max) {
            $this->errors[$field] = "$label ne doit pas depasser $max caracteres.";
        }
        return $this;
    }

    /** Format email valide. */
    public function email(string $field, string $label): self
    {
        $val = $this->data[$field] ?? '';
        if (!empty($val) && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = "$label doit etre une adresse email valide.";
        }
        return $this;
    }

    /** Valeur numerique positive. */
    public function positive(string $field, string $label): self
    {
        $val = $this->data[$field] ?? 0;
        if ((float)$val <= 0) {
            $this->errors[$field] = "$label doit etre un nombre positif.";
        }
        return $this;
    }

    /** Valeur numerique >= 0. */
    public function nonNegative(string $field, string $label): self
    {
        $val = $this->data[$field] ?? 0;
        if ((float)$val < 0) {
            $this->errors[$field] = "$label ne peut pas etre negatif.";
        }
        return $this;
    }

    /** Valeur dans une liste de valeurs autorisees. */
    public function inList(string $field, array $allowed, string $label): self
    {
        $val = $this->data[$field] ?? '';
        if (!in_array($val, $allowed)) {
            $this->errors[$field] = "$label contient une valeur non autorisee.";
        }
        return $this;
    }

    /** Mot de passe minimum 8 caracteres. */
    public function password(string $field, string $label): self
    {
        $val = $this->data[$field] ?? '';
        if (!empty($val) && mb_strlen($val) < 8) {
            $this->errors[$field] = "$label doit contenir au moins 8 caracteres.";
        }
        return $this;
    }

    public function fails(): bool    { return !empty($this->errors); }
    public function passes(): bool   { return empty($this->errors); }
    public function getErrors(): array { return $this->errors; }

    public function firstError(): string
    {
        return reset($this->errors) ?: '';
    }
}
