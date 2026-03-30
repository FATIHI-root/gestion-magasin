<?php

/**
 * Classe principale de l'application.
 * Initialise le routeur et demarre l'application.
 */
class App
{
    private Router $router;

    public function __construct()
    {
        $request      = new Request();
        $this->router = new Router($request);
    }

    public function getRouter(): Router
    {
        return $this->router;
    }

    public function run(): void
    {
        $this->router->dispatch();
    }

    public function __toString(): string
    {
        return "App : Gestion Magasin";
    }
}
