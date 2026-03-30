<?php

/**
 * Middleware de verification d'authentification.
 * Redirige vers /login si l'utilisateur n'est pas connecte.
 */
class AuthMiddleware
{
    public static function handle(): void
    {
        if (!Session::has('user')) {
            Response::redirect('/login');
        }
    }
}
