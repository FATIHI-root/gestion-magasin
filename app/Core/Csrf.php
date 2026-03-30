<?php

/**
 * Protection contre les attaques CSRF.
 * Genere et verifie les tokens de formulaire.
 */
class Csrf
{
    /** Genere un token CSRF et le stocke en session. */
    public static function generate()
    {
        $token = bin2hex(random_bytes(32));
        Session::set('csrf_token', $token);
        return $token;
    }

    /** Verifie le token soumis contre celui en session. */
    public static function verify()
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!hash_equals(Session::get('csrf_token') ?? '', $token)) {
            die('Token CSRF invalide.');
        }
    }

    /** Retourne le champ HTML hidden avec le token. */
    public static function field()
    {
        $token = Session::get('csrf_token') ?? self::generate();
        return '<input type="hidden" name="csrf_token" value="' . $token . '">';
    }
}
