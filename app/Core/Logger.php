<?php

/**
 * Systeme de Logging professionnel.
 * Enregistre toutes les actions : connexion, modification, vente, erreur, etc.
 * Format : [DATE] [LEVEL] [USER] [IP] [ACTION] Message
 */
class Logger
{
    private static string $logDir;

    /** Initialise le dossier de logs. */
    private static function init(): void
    {
        self::$logDir = ROOT . '/storage/logs';
        if (!is_dir(self::$logDir)) {
            mkdir(self::$logDir, 0755, true);
        }
    }

    /**
     * Ecrit une ligne dans le fichier de log.
     * Chaque jour a son propre fichier : app-2026-03-07.log
     */
    private static function write(string $level, string $action, string $message, array $context = []): void
    {
        self::init();

        $date     = date('Y-m-d H:i:s');
        $file     = self::$logDir . '/app-' . date('Y-m-d') . '.log';
        $user     = self::getCurrentUser();
        $ip       = self::getClientIp();
        $uri      = $_SERVER['REQUEST_URI'] ?? '—';
        $method   = $_SERVER['REQUEST_METHOD'] ?? '—';

        // Format pro
        $line = "[{$date}] [{$level}] [{$user}] [{$ip}] [{$method} {$uri}] [{$action}] {$message}";

        // Ajouter le contexte si present
        if (!empty($context)) {
            $line .= ' | Data: ' . json_encode($context, JSON_UNESCAPED_UNICODE);
        }

        $line .= PHP_EOL;
        file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    }

    /** Retourne l'identifiant de l'utilisateur connecte. */
    private static function getCurrentUser(): string
    {
        if (session_status() === PHP_SESSION_NONE) return 'SYSTEM';
        $user = $_SESSION['user'] ?? null;
        if (!$user) return 'GUEST';
        return $user['prenom'] . ' ' . $user['nom'] . ' (#' . $user['id'] . '/' . $user['role'] . ')';
    }

    /** Retourne l'IP du client (résistant au spoofing de X-Forwarded-For). */
    private static function getClientIp(): string
    {
        // X-Forwarded-For est envoyé par le client → valider avant de faire confiance
        $forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
        if ($forwarded !== '') {
            // Prendre la première IP de la chaîne (la plus à gauche = client réel)
            $first = trim(explode(',', $forwarded)[0] ?? '');
            if ($first !== '' && filter_var($first, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return $first;
            }
        }
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }

    // ============================================================
    //  NIVEAUX DE LOG
    // ============================================================

    public static function info(string $action, string $message, array $context = []): void
    {
        self::write('INFO', $action, $message, $context);
    }

    public static function warning(string $action, string $message, array $context = []): void
    {
        self::write('WARN', $action, $message, $context);
    }

    public static function error(string $action, string $message, array $context = []): void
    {
        self::write('ERROR', $action, $message, $context);
    }

    public static function critical(string $action, string $message, array $context = []): void
    {
        self::write('CRITICAL', $action, $message, $context);
    }

    // ============================================================
    //  METHODES SPECIFIQUES (raccourcis)
    // ============================================================

    /** Connexion reussie. */
    public static function loginSuccess(string $email, string $role): void
    {
        self::info('AUTH_LOGIN', "Connexion reussie : {$email} (role: {$role})");
    }

    /** Echec de connexion. */
    public static function loginFailed(string $email): void
    {
        self::warning('AUTH_LOGIN_FAIL', "Echec de connexion pour : {$email}");
    }

    /** Deconnexion. */
    public static function logout(): void
    {
        self::info('AUTH_LOGOUT', 'Deconnexion');
    }

    /** Creation d'une entite. */
    public static function create(string $entity, int $id, array $data = []): void
    {
        self::info('CREATE', "{$entity} #{$id} cree", $data);
    }

    /** Modification d'une entite. */
    public static function update(string $entity, int $id, array $data = []): void
    {
        self::info('UPDATE', "{$entity} #{$id} modifie", $data);
    }

    /** Suppression d'une entite. */
    public static function delete(string $entity, int $id): void
    {
        self::warning('DELETE', "{$entity} #{$id} supprime");
    }

    /** Vente validee. */
    public static function saleValidated(int $saleId, float $total, string $clientNom): void
    {
        self::info('SALE_VALIDATED', "Vente #{$saleId} validee — Total: {$total} MAD — Client: {$clientNom}");
    }

    /** Erreur de stock. */
    public static function stockInsufficient(int $productId, int $requested, int $available): void
    {
        self::warning('STOCK_INSUFFICIENT', "Produit #{$productId} — Demande: {$requested}, Disponible: {$available}");
    }

    /** Tentative d'acces non autorise. */
    public static function accessDenied(string $resource): void
    {
        self::warning('ACCESS_DENIED', "Acces refuse a : {$resource}");
    }

    /** Erreur CSRF. */
    public static function csrfFailed(): void
    {
        self::warning('CSRF_FAIL', 'Token CSRF invalide');
    }

    /** Erreur de base de donnees. */
    public static function dbError(string $message): void
    {
        self::error('DB_ERROR', $message);
    }

    /** Erreur PHP / Exception. */
    public static function exception(Throwable $e): void
    {
        self::error('EXCEPTION', $e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);
    }
}
