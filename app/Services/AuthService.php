<?php

class AuthService
{
    private UserRepository $userRepo;

    public function __construct()
    {
        $this->userRepo = new UserRepository();
    }

    /**
     * Retourne :
     *   - l'objet User si connexion OK
     *   - 'inactive' si le compte est suspendu
     *   - false si identifiants incorrects
     */
    public function login(string $identifier, string $password)
    {
        $user = $this->userRepo->findByEmailOrUsername($identifier);

        if (!$user || !$user->verifyPassword($password)) {
            Logger::loginFailed($identifier);
            return false;
        }

        if (!$user->getIsActive()) {
            Logger::warning('AUTH_LOGIN_BLOCKED', "Compte suspendu : {$identifier}");
            return 'inactive';
        }

        // On garde une trace simple de la derniere connexion reussie.
        $this->userRepo->updateLastLogin($user->getId());

        // Régénérer l'ID de session pour prévenir la fixation de session
        session_regenerate_id(true);

        Session::set('user', [
            'id'     => $user->getId(),
            'nom'    => $user->getNom(),
            'prenom' => $user->getPrenom(),
            'email'  => $user->getEmail(),
            'role'   => $user->getRole(),
        ]);

        Logger::loginSuccess($user->getEmail(), $user->getRole());
        return $user;
    }

    public function logout()
    {
        Logger::logout();
        Session::destroy();
        Response::redirect('/login');
    }

    public function currentUser()  { return Session::get('user'); }
    public function isConnected()  { return Session::has('user'); }

    public function hasRole(string $role)
    {
        $user = Session::get('user');
        return $user && $user['role'] === $role;
    }
}
