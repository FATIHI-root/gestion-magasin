<?php

/**
 * Gestion du stock : decrementation, verification des seuils.
 */
class StockService
{
    private ProductRepository $productRepo;

    public function __construct()
    {
        $this->productRepo = new ProductRepository();
    }

    public function decrementer(int $productId, int $quantite)
    {
        // Récupérer le produit pour le logging (nom, seuil d'alerte)
        $product = $this->productRepo->findById($productId);
        if (!$product) return false;

        // UPDATE atomique : ne passe que si quantite_stock >= $quantite
        // Empêche toute race condition entre deux requêtes simultanées
        $ok = $this->productRepo->decrementStockAtomic($productId, $quantite);
        if (!$ok) {
            Logger::stockInsufficient($productId, $quantite, $product->getQuantiteStock());
            return false;
        }

        $nouveauStock = $product->getQuantiteStock() - $quantite;
        Logger::info('STOCK_DECREMENT', "Produit #{$productId} ({$product->getNom()}) : {$product->getQuantiteStock()} -> {$nouveauStock} (-{$quantite})");

        if ($nouveauStock <= 0) {
            Logger::warning('STOCK_RUPTURE', "Produit #{$productId} ({$product->getNom()}) en RUPTURE DE STOCK");
        } elseif ($nouveauStock <= $product->getSeuilAlerte()) {
            Logger::warning('STOCK_ALERTE', "Produit #{$productId} ({$product->getNom()}) sous seuil d'alerte ({$nouveauStock}/{$product->getSeuilAlerte()})");
        }

        return true;
    }

    public function incrementer(int $productId, int $quantite)
    {
        $product = $this->productRepo->findById($productId);
        if (!$product) return false;

        // UPDATE atomique pour l'incrémentation aussi
        $this->productRepo->incrementStockAtomic($productId, $quantite);
        $nouveauStock = $product->getQuantiteStock() + $quantite;

        Logger::info('STOCK_INCREMENT', "Produit #{$productId} ({$product->getNom()}) : +{$quantite} -> {$nouveauStock}");
        return true;
    }

    public function estSuffisant(int $productId, int $quantite)
    {
        $product = $this->productRepo->findById($productId);
        return $product && $product->getQuantiteStock() >= $quantite;
    }

    public function getAlertes()
    {
        return $this->productRepo->findSousSeuilAlerte();
    }

    public function getNombreAlertes()
    {
        return count($this->getAlertes());
    }
}
