<?php

class SaleItem
{
    private int    $id;
    private int    $sale_id;
    private int    $product_id;
    private int    $quantite;
    private float  $prix_unitaire;
    private float  $sous_total;
    private string $created_at;

    public function __construct(int $sale_id, int $product_id, int $quantite, float $prix_unitaire, int $id = 0, float $sous_total = 0.0, string $created_at = '')
    {
        $this->id            = $id;
        $this->sale_id       = $sale_id;
        $this->product_id    = $product_id;
        $this->quantite      = $quantite;
        $this->prix_unitaire = $prix_unitaire;
        $this->sous_total    = $sous_total ?: $this->calculerSousTotal();
        $this->created_at    = $created_at;
    }

    public function getId()           { return $this->id; }
    public function getSaleId()       { return $this->sale_id; }
    public function getProductId()    { return $this->product_id; }
    public function getQuantite()     { return $this->quantite; }
    public function getPrixUnitaire() { return $this->prix_unitaire; }
    public function getSousTotal()    { return $this->sous_total; }
    public function getCreatedAt()    { return $this->created_at; }

    public function setQuantite(int $quantite)   { $this->quantite      = $quantite; }
    public function setPrixUnitaire(float $prix) { $this->prix_unitaire = $prix; }

    public function calculerSousTotal()
    {
        $this->sous_total = $this->quantite * $this->prix_unitaire;
        return $this->sous_total;
    }

    public function __toString()
    {
        return "SaleItem : Produit #$this->product_id | Qte : $this->quantite | Sous-total : $this->sous_total MAD";
    }
}
