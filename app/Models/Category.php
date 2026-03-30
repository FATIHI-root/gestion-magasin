<?php

class Category
{
    private int    $id;
    private string $nom;
    private string $description;
    private string $created_at;

    public function __construct(string $nom, string $description = '', int $id = 0, string $created_at = '')
    {
        $this->id          = $id;
        $this->nom         = $nom;
        $this->description = $description;
        $this->created_at  = $created_at;
    }

    public function getId()          { return $this->id; }
    public function getNom()         { return $this->nom; }
    public function getDescription() { return $this->description; }
    public function getCreatedAt()   { return $this->created_at; }

    public function setNom(string $nom)          { $this->nom         = $nom; }
    public function setDescription(string $desc) { $this->description = $desc; }

    public function __toString()
    {
        return "Category : $this->nom";
    }
}
