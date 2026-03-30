<?php

class SupplierController
{
    private SupplierRepository $supplierRepo;
    private UserRepository     $userRepo;

    public function __construct()
    {
        requireAuth();
        $this->supplierRepo = new SupplierRepository();
        $this->userRepo     = new UserRepository();
    }

    public function index()
    {
        requireAnyRole(['admin']);
        View::make('suppliers/index', ['suppliers' => $this->supplierRepo->findAll()]);
    }

    public function create()
    {
        requireRole('admin');
        View::make('suppliers/create');
    }

    public function store()
    {
        requireRole('admin');
        verifyCsrf();
        $nom       = clean($_POST['nom'] ?? '');
        $email     = clean($_POST['email'] ?? '');
        $telephone = clean($_POST['telephone'] ?? '');
        $adresse   = clean($_POST['adresse'] ?? '');
        if (empty($nom) || empty($email)) {
            Session::flash('error', 'Nom et email obligatoires.');
            Response::redirect('/suppliers/create');
        }
        $supplier = new Supplier($nom, $email, $telephone, $adresse);
        $this->supplierRepo->save($supplier);

        Logger::create('Fournisseur', 0, ['nom' => $nom, 'email' => $email]);
        Session::flash('success', 'Fournisseur ajoute avec succes.');
        Response::redirect('/suppliers');
    }

    public function show(int $id)
    {
        requireAnyRole(['admin', 'fournisseur']);

        $supplier = $this->supplierRepo->findById($id);
        if (!$supplier) { Response::redirect('/suppliers'); }
        if (!$this->canAccessSupplier($id)) {
            Logger::accessDenied($_SERVER['REQUEST_URI'] ?? '/suppliers/' . $id);
            http_response_code(403);
            View::simple('errors/403');
            exit();
        }

        View::make('suppliers/show', ['supplier' => $supplier]);
    }

    public function edit(int $id)
    {
        requireRole('admin');
        $supplier = $this->supplierRepo->findById($id);
        if (!$supplier) { Response::redirect('/suppliers'); }
        View::make('suppliers/edit', ['supplier' => $supplier]);
    }

    public function update(int $id)
    {
        requireRole('admin');
        verifyCsrf();
        $supplier = $this->supplierRepo->findById($id);
        if (!$supplier) { Response::redirect('/suppliers'); }
        $supplier->setNom(clean($_POST['nom'] ?? ''));
        $supplier->setEmail(clean($_POST['email'] ?? ''));
        $supplier->setTelephone(clean($_POST['telephone'] ?? ''));
        $supplier->setAdresse(clean($_POST['adresse'] ?? ''));
        $this->supplierRepo->update($supplier);

        Logger::update('Fournisseur', $id, ['nom' => $supplier->getNom()]);
        Session::flash('success', 'Fournisseur modifie avec succes.');
        Response::redirect('/suppliers');
    }

    public function delete(int $id)
    {
        requireRole('admin');
        verifyCsrf();
        Logger::delete('Fournisseur', $id);
        $this->supplierRepo->delete($id);
        Session::flash('success', 'Fournisseur supprime.');
        Response::redirect('/suppliers');
    }

    private function canAccessSupplier(int $supplierId): bool
    {
        if (hasRole('admin')) {
            return true;
        }

        $user = currentUser();
        if (!$user) {
            return false;
        }

        $userObj = $this->userRepo->findById((int)$user['id']);
        if (!$userObj) {
            return false;
        }

        return (int)$userObj->getSupplierId() === $supplierId;
    }
}
