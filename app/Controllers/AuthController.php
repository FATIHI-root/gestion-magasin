<?php

class AuthController
{
    private AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    public function showLogin()
    {
        if ($this->authService->isConnected()) {
            Response::redirect('/');
        }
        View::withLayout('auth/login', [], 'layouts/auth');
    }

    public function login()
    {
        verifyCsrf();

        // ── Protection brute-force : 5 tentatives max / 15 minutes ──────────
        $maxAttempts   = 5;
        $lockoutWindow = 900; // 15 minutes en secondes
        $now           = time();

        $attempts      = (int)   Session::get('login_attempts')      ?? 0;
        $lockoutUntil  = (int)   Session::get('login_lockout_until') ?? 0;

        if ($lockoutUntil > $now) {
            $wait = (int)ceil(($lockoutUntil - $now) / 60);
            Session::flash('error', "Trop de tentatives. Réessayez dans {$wait} minute(s).");
            Response::redirect('/login');
        }

        // Réinitialiser le compteur si la fenêtre de temps est expirée
        $windowStart = (int)(Session::get('login_window_start') ?? 0);
        if ($windowStart < $now - $lockoutWindow) {
            Session::set('login_attempts', 0);
            Session::set('login_window_start', $now);
            $attempts = 0;
        }
        // ────────────────────────────────────────────────────────────────────

        $identifier = clean($_POST['identifier'] ?? '');
        $password   = clean($_POST['password']   ?? '');

        if (empty($identifier) || empty($password)) {
            Session::flash('error', 'Identifiant et mot de passe obligatoires.');
            Response::redirect('/login');
        }

        $result = $this->authService->login($identifier, $password);

        if ($result === 'inactive') {
            Session::flash('error', 'Votre compte est suspendu. Veuillez contacter l\'administrateur.');
            Response::redirect('/login');
        }

        if (!$result) {
            // Incrémenter le compteur d'échecs
            $attempts++;
            Session::set('login_attempts', $attempts);
            if ($attempts === 1) {
                Session::set('login_window_start', $now);
            }
            if ($attempts >= $maxAttempts) {
                Session::set('login_lockout_until', $now + $lockoutWindow);
                Logger::warning('AUTH_BRUTE_FORCE', "Compte bloqué après {$attempts} tentatives pour : {$email}");
                Session::flash('error', 'Trop de tentatives échouées. Compte bloqué 15 minutes.');
            } else {
                $restants = $maxAttempts - $attempts;
                Session::flash('error', "Email ou mot de passe incorrect. ({$restants} tentative(s) restante(s))");
            }
            Response::redirect('/login');
        }

        // Connexion réussie → réinitialiser les compteurs
        Session::set('login_attempts', 0);
        Session::set('login_lockout_until', 0);
        Session::set('login_window_start', 0);

        Response::redirect('/');
    }

    public function logout()
    {
        $this->authService->logout();
    }
}
