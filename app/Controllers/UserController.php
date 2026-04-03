<?php

class UserController
{
    private UserRepository     $userRepo;
    private SupplierRepository $supplierRepo;

    public function __construct()
    {
        requireAuth();
        requireRole('admin');
        $this->userRepo     = new UserRepository();
        $this->supplierRepo = new SupplierRepository();
    }

    public function index()
    {
        View::make('users/index', ['users' => $this->userRepo->findAll()]);
    }

    public function create()
    {
        View::make('users/create', ['suppliers' => $this->supplierRepo->findAll()]);
    }

    public function store()
    {
        verifyCsrf();
        $nom         = clean($_POST['nom'] ?? '');
        $prenom      = clean($_POST['prenom'] ?? '');
        $username    = clean($_POST['username'] ?? '');
        $email       = clean($_POST['email'] ?? '');
        $password    = $_POST['password'] ?? '';
        $role        = clean($_POST['role'] ?? 'vendeur');
        $supplier_id = ($role === 'fournisseur' && !empty($_POST['supplier_id'])) ? (int)$_POST['supplier_id'] : null;

        if (empty($nom) || empty($prenom) || empty($email) || empty($password)) {
            Session::flash('error', 'Tous les champs sont obligatoires.');
            Response::redirect('/users/create');
        }

        if (!empty($username) && !preg_match('/^[a-zA-Z0-9._-]{3,30}$/', $username)) {
            Session::flash('error', "Le nom d'utilisateur doit contenir 3 a 30 caracteres (lettres, chiffres, point, tiret).");
            Response::redirect('/users/create');
        }

        $user = new User($nom, $prenom, $email, '', $role, $supplier_id);
        $user->setUsername($username ?: null);
        $user->setPassword($password);
        $this->userRepo->save($user);

        Logger::create('Utilisateur', 0, ['nom' => "$prenom $nom", 'email' => $email, 'role' => $role]);
        Session::flash('success', 'Utilisateur cree avec succes.');
        Response::redirect('/users');
    }

    public function edit(int $id)
    {
        $user = $this->userRepo->findById($id);
        if (!$user) { Response::redirect('/users'); }
        View::make('users/edit', ['user' => $user, 'suppliers' => $this->supplierRepo->findAll()]);
    }

    public function update(int $id)
    {
        verifyCsrf();
        $user = $this->userRepo->findById($id);
        if (!$user) { Response::redirect('/users'); }

        $role        = clean($_POST['role'] ?? 'vendeur');
        $supplier_id = ($role === 'fournisseur' && !empty($_POST['supplier_id'])) ? (int)$_POST['supplier_id'] : null;
        $newPassword = $_POST['password'] ?? '';
        $username    = clean($_POST['username'] ?? '');

        $user->setNom(clean($_POST['nom'] ?? ''));
        $user->setPrenom(clean($_POST['prenom'] ?? ''));
        $user->setUsername($username ?: null);
        $user->setEmail(clean($_POST['email'] ?? ''));
        $user->setRole($role);
        $user->setSupplierId($supplier_id);
        $user->setIsActive((int)($_POST['is_active'] ?? 1));

        $this->userRepo->update($user);

        // Si un nouveau mot de passe est saisi, le mettre a jour
        if (!empty(trim($newPassword))) {
            $hashed = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
            $this->userRepo->updatePassword($id, $hashed);
            Logger::update('Utilisateur', $id, ['nom' => $user->getPrenom().' '.$user->getNom(), 'action' => 'profil + mot de passe']);
        } else {
            Logger::update('Utilisateur', $id, ['nom' => $user->getPrenom().' '.$user->getNom(), 'role' => $role]);
        }

        Session::flash('success', 'Utilisateur modifie avec succes.');
        Response::redirect('/users');
    }

    public function toggle(int $id)
    {
        verifyCsrf();
        $user = $this->userRepo->findById($id);
        if (!$user) { Response::redirect('/users'); }
        $newStatus = $user->getIsActive() ? 0 : 1;
        $user->setIsActive($newStatus);
        $this->userRepo->update($user);
        $label = $newStatus ? 'active' : 'desactive';
        Logger::update('Utilisateur', $id, ['nom' => $user->getPrenom().' '.$user->getNom(), 'statut' => $label]);
        Session::flash('success', 'Compte '.$label.' avec succes.');
        Response::redirect('/users');
    }

    public function delete(int $id)
    {
        verifyCsrf();
        Logger::delete('Utilisateur', $id);
        $this->userRepo->delete($id);
        Session::flash('success', 'Utilisateur supprime.');
        Response::redirect('/users');
    }
}
