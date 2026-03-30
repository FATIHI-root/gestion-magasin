<?php

/**
 * Gestion des réponses HTTP : redirections et JSON.
 */
class Response
{
    private static function redirectStatusCode(): int
    {
        // Apres un POST on force un vrai GET pour eviter le message de re-soumission du navigateur.
        return (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') ? 303 : 302;
    }

    public static function redirect(string $path): void
    {
        header('Location: ' . BASE_URL . $path, true, self::redirectStatusCode());
        exit();
    }

    public static function redirectTo(string $url): void
    {
        header('Location: ' . $url, true, self::redirectStatusCode());
        exit();
    }

    public static function back(): void
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? BASE_URL;
        header('Location: ' . $ref, true, self::redirectStatusCode());
        exit();
    }

    public static function json(array $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit();
    }

    public static function setCode(int $code): void
    {
        http_response_code($code);
    }
}
