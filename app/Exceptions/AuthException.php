<?php

/**
 * Exception pour les erreurs d'authentification.
 */
class AuthException extends RuntimeException
{
    public function __construct(string $message = 'Acces non autorise.', int $code = 403)
    {
        parent::__construct($message, $code);
    }
}
