<?php

/**
 * Exception pour les erreurs de stock insuffisant.
 */
class StockException extends RuntimeException
{
    private int $productId;
    private int $disponible;
    private int $demande;

    public function __construct(int $productId, int $disponible, int $demande)
    {
        parent::__construct("Stock insuffisant : disponible $disponible, demande $demande.", 409);
        $this->productId  = $productId;
        $this->disponible = $disponible;
        $this->demande    = $demande;
    }

    public function getProductId()  { return $this->productId; }
    public function getDisponible() { return $this->disponible; }
    public function getDemande()    { return $this->demande; }
}
