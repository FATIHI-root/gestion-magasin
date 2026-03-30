<?php

class CategoryController
{
    private CategoryRepository $categoryRepo;

    public function __construct()
    {
        requireAuth();
        $this->categoryRepo = new CategoryRepository();
    }

    public function index()
    {
        requireAnyRole(['admin']);
        View::make('categories/index', ['categories' => $this->categoryRepo->findAll()]);
    }

    public function create()
    {
        requireRole('admin');
        View::make('categories/create');
    }

    public function store()
    {
        requireRole('admin');
        verifyCsrf();
        $nom         = clean($_POST['nom'] ?? '');
        $description = clean($_POST['description'] ?? '');
        if (empty($nom)) {
            Session::flash('error', 'Le nom est obligatoire.');
            Response::redirect('/categories/create');
        }
        $category = new Category($nom, $description);
        $this->categoryRepo->save($category);

        Logger::create('Categorie', 0, ['nom' => $nom]);
        Session::flash('success', 'Categorie ajoutee avec succes.');
        Response::redirect('/categories');
    }

    public function delete(int $id)
    {
        requireRole('admin');
        verifyCsrf();
        Logger::delete('Categorie', $id);
        $this->categoryRepo->delete($id);
        Session::flash('success', 'Categorie supprimee.');
        Response::redirect('/categories');
    }
}
