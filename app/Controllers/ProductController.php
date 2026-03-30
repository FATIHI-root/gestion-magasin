<?php

class ProductController
{
    private ProductRepository  $productRepo;
    private CategoryRepository $categoryRepo;
    private SupplierRepository $supplierRepo;
    private UserRepository     $userRepo;

    public function __construct()
    {
        requireAuth();
        $this->productRepo  = new ProductRepository();
        $this->categoryRepo = new CategoryRepository();
        $this->supplierRepo = new SupplierRepository();
        $this->userRepo     = new UserRepository();
    }

    public function index()
    {
        $search       = clean($_GET['search'] ?? '');
        $category_id  = (int)($_GET['category_id'] ?? 0);
        $supplier_id  = (int)($_GET['supplier_id'] ?? 0);
        $stock_status = clean($_GET['stock_status'] ?? '');

        $filters = [
            'search'       => $search,
            'category_id'  => $category_id,
            'supplier_id'  => $supplier_id,
            'stock_status' => $stock_status,
        ];

        $suppliers = $this->supplierRepo->findAll();

        if (hasRole('fournisseur')) {
            $supplierId = $this->getCurrentSupplierId();
            if ($supplierId <= 0) {
                $products = [];
                $suppliers = [];
                $supplier_id = 0;
            } else {
                $filters['supplier_id'] = $supplierId;
                $supplier_id = $supplierId;
                $products = $this->productRepo->filter($filters);
                $supplier = $this->supplierRepo->findById($supplierId);
                $suppliers = $supplier ? [$supplier] : [];
            }
        } else {
            $products = $this->productRepo->filter($filters);
        }

        View::make('products/index', [
            'products'     => $products,
            'categories'   => $this->categoryRepo->findAll(),
            'suppliers'    => $suppliers,
            'search'       => $search,
            'category_id'  => $category_id,
            'supplier_id'  => $supplier_id,
            'stock_status' => $stock_status,
        ]);
    }

    public function create()
    {
        requireRole('admin');
        View::make('products/create', [
            'categories' => $this->categoryRepo->findAll(),
            'suppliers'  => $this->supplierRepo->findAll(),
        ]);
    }

    public function store()
    {
        requireRole('admin');
        verifyCsrf();

        $validator = new Validator($_POST);
        $validator->required('nom', 'Le nom')->positive('prix_vente', 'Le prix de vente');

        $tvaRate = (float)($_POST['tva_rate'] ?? 20);
        if ($tvaRate < 0 || $tvaRate > 100) {
            Session::flash('error', 'Le taux de TVA doit etre compris entre 0 et 100.');
            Response::redirect('/products/create');
        }

        if ($validator->fails()) {
            Session::flash('error', $validator->firstError());
            Response::redirect('/products/create');
        }

        $product = new Product(
            clean($_POST['nom'] ?? ''), clean($_POST['description'] ?? ''),
            (float)($_POST['prix_achat'] ?? 0), (float)($_POST['prix_vente'] ?? 0),
            (int)($_POST['quantite_stock'] ?? 0), (int)($_POST['seuil_alerte'] ?? 5),
            (int)($_POST['category_id'] ?? 0), (int)($_POST['supplier_id'] ?? 0), $tvaRate
        );
        $this->productRepo->save($product);

        Logger::create('Produit', 0, ['nom' => $product->getNom(), 'prix' => $product->getPrixVente(), 'stock' => $product->getQuantiteStock()]);
        Session::flash('success', 'Produit ajoute avec succes.');
        Response::redirect('/products');
    }

    public function show(int $id)
    {
        $product = $this->productRepo->findById($id);
        if (!$product) { Response::redirect('/products'); }
        if (!$this->canAccessProduct($product)) {
            Logger::accessDenied($_SERVER['REQUEST_URI'] ?? '/products/' . $id);
            http_response_code(403);
            View::simple('errors/403');
            exit();
        }

        View::make('products/show', [
            'product'  => $product,
            'category' => $this->categoryRepo->findById($product->getCategoryId()),
            'supplier' => $this->supplierRepo->findById($product->getSupplierId()),
        ]);
    }

    public function edit(int $id)
    {
        requireRole('admin');
        $product = $this->productRepo->findById($id);
        if (!$product) { Response::redirect('/products'); }
        View::make('products/edit', [
            'product'    => $product,
            'categories' => $this->categoryRepo->findAll(),
            'suppliers'  => $this->supplierRepo->findAll(),
        ]);
    }

    public function update(int $id)
    {
        requireRole('admin');
        verifyCsrf();

        $product = $this->productRepo->findById($id);
        if (!$product) { Response::redirect('/products'); }

        $product->setNom(clean($_POST['nom'] ?? ''));
        $product->setDescription(clean($_POST['description'] ?? ''));
        $product->setPrixAchat((float)($_POST['prix_achat'] ?? 0));
        $product->setPrixVente((float)($_POST['prix_vente'] ?? 0));
        $product->setQuantiteStock((int)($_POST['quantite_stock'] ?? 0));
        $product->setSeuilAlerte((int)($_POST['seuil_alerte'] ?? 5));
        $product->setCategoryId((int)($_POST['category_id'] ?? 0));
        $product->setSupplierId((int)($_POST['supplier_id'] ?? 0));

        $tvaRate = (float)($_POST['tva_rate'] ?? 20);
        if ($tvaRate < 0 || $tvaRate > 100) {
            Session::flash('error', 'Le taux de TVA doit etre compris entre 0 et 100.');
            Response::redirect('/products/' . $id . '/edit');
        }
        $product->setTvaRate($tvaRate);

        $this->productRepo->update($product);

        Logger::update('Produit', $id, ['nom' => $product->getNom(), 'prix' => $product->getPrixVente(), 'stock' => $product->getQuantiteStock()]);
        Session::flash('success', 'Produit modifie avec succes.');
        Response::redirect('/products');
    }

    public function delete(int $id)
    {
        requireRole('admin');
        verifyCsrf();
        $product = $this->productRepo->findById($id);
        $nom = $product ? $product->getNom() : '?';
        $this->productRepo->delete($id);

        Logger::delete('Produit', $id);
        Session::flash('success', 'Produit supprime.');
        Response::redirect('/products');
    }

    private function getCurrentSupplierId(): int
    {
        $user = currentUser();
        if (!$user) {
            return 0;
        }

        $userObj = $this->userRepo->findById((int)$user['id']);
        if (!$userObj || !$userObj->getSupplierId()) {
            return 0;
        }

        return (int)$userObj->getSupplierId();
    }

    private function canAccessProduct(Product $product): bool
    {
        if (!hasRole('fournisseur')) {
            return true;
        }

        return $product->getSupplierId() === $this->getCurrentSupplierId();
    }
}
