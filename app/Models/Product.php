<?php

class Product
{
    private int    $id;
    private string $nom;
    private string $description;
    private float  $prix_achat;
    private float  $prix_vente;
    private int    $quantite_stock;
    private int    $seuil_alerte;
    private int    $category_id;
    private int    $supplier_id;
    private float  $tva_rate;
    private string $created_at;

    public function __construct(string $nom, string $description = '', float $prix_achat = 0.0, float $prix_vente = 0.0, int $quantite_stock = 0, int $seuil_alerte = 5, int $category_id = 0, int $supplier_id = 0, float $tva_rate = 20.0, int $id = 0, string $created_at = '')
    {
        $this->id             = $id;
        $this->nom            = $nom;
        $this->description    = $description;
        $this->prix_achat     = $prix_achat;
        $this->prix_vente     = $prix_vente;
        $this->quantite_stock = $quantite_stock;
        $this->seuil_alerte   = $seuil_alerte;
        $this->category_id    = $category_id;
        $this->supplier_id    = $supplier_id;
        $this->tva_rate       = $tva_rate;
        $this->created_at     = $created_at;
    }

    public function getId()            { return $this->id; }
    public function getNom()           { return $this->nom; }
    public function getDescription()   { return $this->description; }
    public function getPrixAchat()     { return $this->prix_achat; }
    public function getPrixVente()     { return $this->prix_vente; }
    public function getQuantiteStock() { return $this->quantite_stock; }
    public function getSeuilAlerte()   { return $this->seuil_alerte; }
    public function getCategoryId()    { return $this->category_id; }
    public function getSupplierId()    { return $this->supplier_id; }
    public function getTvaRate()       { return $this->tva_rate; }
    public function getCreatedAt()     { return $this->created_at; }

    public function setNom(string $nom)          { $this->nom            = $nom; }
    public function setDescription(string $desc) { $this->description    = $desc; }
    public function setPrixAchat(float $prix)    { $this->prix_achat     = $prix; }
    public function setPrixVente(float $prix)    { $this->prix_vente     = $prix; }
    public function setQuantiteStock(int $qte)   { $this->quantite_stock = $qte; }
    public function setSeuilAlerte(int $seuil)   { $this->seuil_alerte   = $seuil; }
    public function setCategoryId(int $id)       { $this->category_id    = $id; }
    public function setSupplierId(int $id)       { $this->supplier_id    = $id; }
    public function setTvaRate(float $rate)      { $this->tva_rate       = $rate; }

    public function isEnRupture()       { return $this->quantite_stock <= 0; }
    public function isSousSeuilAlerte() { return $this->quantite_stock <= $this->seuil_alerte; }

    public function __toString()
    {
        return "Product : $this->nom | Stock : $this->quantite_stock | Prix : $this->prix_vente MAD";
    }
}
