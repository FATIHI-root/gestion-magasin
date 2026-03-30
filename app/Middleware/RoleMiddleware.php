<?php

/**
 * Middleware de verification du role utilisateur.
 * Retourne 403 si le role ne correspond pas.
 */
class RoleMiddleware
{
    public static function handle(string $role): void
    {
        AuthMiddleware::handle();
        $user = Session::get('user');
        if (!$user || $user['role'] !== $role) {
            http_response_code(403);
            View::simple('errors/403');
            exit();
        }
    }

    /** Verifie si le role est dans une liste de roles autorises. */
    public static function handleAny(array $roles): void
    {
        AuthMiddleware::handle();
        $user = Session::get('user');
        if (!$user || !in_array($user['role'], $roles)) {
            http_response_code(403);
            View::simple('errors/403');
            exit();
        }
    }
}
