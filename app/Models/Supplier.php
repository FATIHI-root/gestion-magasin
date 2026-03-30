<?php

class Supplier
{
    private int    $id;
    private string $nom;
    private string $email;
    private string $telephone;
    private string $adresse;
    private string $created_at;

    public function __construct(string $nom, string $email, string $telephone = '', string $adresse = '', int $id = 0, string $created_at = '')
    {
        $this->id         = $id;
        $this->nom        = $nom;
        $this->email      = $email;
        $this->telephone  = $telephone;
        $this->adresse    = $adresse;
        $this->created_at = $created_at;
    }

    public function getId()        { return $this->id; }
    public function getNom()       { return $this->nom; }
    public function getEmail()     { return $this->email; }
    public function getTelephone() { return $this->telephone; }
    public function getAdresse()   { return $this->adresse; }
    public function getCreatedAt() { return $this->created_at; }

    public function setNom(string $nom)         { $this->nom       = $nom; }
    public function setEmail(string $email)     { $this->email     = $email; }
    public function setTelephone(string $tel)   { $this->telephone = $tel; }
    public function setAdresse(string $adresse) { $this->adresse   = $adresse; }

    public function __toString()
    {
        return "Supplier : $this->nom ($this->email)";
    }
}
