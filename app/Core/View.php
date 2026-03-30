<?php

/**
 * Rendu des vues PHP avec support de layout.
 */
class View
{
    private string $viewPath;
    private array  $data;

    public function __construct(string $view, array $data = [])
    {
        $this->viewPath = ROOT . '/app/Views/' . str_replace('.', '/', $view) . '.php';
        $this->data     = $data;
    }

    public function render(): void
    {
        if (!file_exists($this->viewPath)) {
            die("Vue introuvable : {$this->viewPath}");
        }

        extract($this->data);
        ob_start();
        require $this->viewPath;
        $content = ob_get_clean();

        $layout = ROOT . '/app/Views/layouts/main.php';
        file_exists($layout) ? require $layout : print($content);
    }

    /** Vue avec layout main (par defaut). */
    public static function make(string $view, array $data = []): void
    {
        (new View($view, $data))->render();
    }

    /** Capture une vue sans layout et retourne le HTML sous forme de chaine. */
    public static function captureSimple(string $view, array $data = []): string
    {
        $path = ROOT . '/app/Views/' . str_replace('.', '/', $view) . '.php';
        if (!file_exists($path)) {
            die("Vue introuvable : {$path}");
        }
        extract($data);
        ob_start();
        require $path;
        return (string) ob_get_clean();
    }

    /** Vue sans layout (login, facture, erreurs). */
    public static function simple(string $view, array $data = []): void
    {
        $path = ROOT . '/app/Views/' . str_replace('.', '/', $view) . '.php';
        if (!file_exists($path)) {
            die("Vue introuvable : {$path}");
        }
        extract($data);
        require $path;
    }

    /** Vue avec layout personnalise. */
    public static function withLayout(string $view, array $data = [], string $layout = 'layouts/main'): void
    {
        $viewPath = ROOT . '/app/Views/' . str_replace('.', '/', $view) . '.php';
        if (!file_exists($viewPath)) {
            die("Vue introuvable : {$viewPath}");
        }
        extract($data);
        ob_start();
        require $viewPath;
        $content = ob_get_clean();

        $layoutPath = ROOT . '/app/Views/' . str_replace('.', '/', $layout) . '.php';
        if (file_exists($layoutPath)) {
            require $layoutPath;
        } else {
            echo $content;
        }
    }

    public function __toString(): string
    {
        return "View : {$this->viewPath}";
    }
}
