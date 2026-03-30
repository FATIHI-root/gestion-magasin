<?php

/**
 * Exception pour les erreurs de validation de formulaire.
 */
class ValidationException extends RuntimeException
{
    private array $errors;

    public function __construct(array $errors, string $message = 'Erreur de validation.')
    {
        parent::__construct($message, 422);
        $this->errors = $errors;
    }

    public function getErrors(): array { return $this->errors; }
}
