<?php

class User
{
    private int    $id;
    private string $nom;
    private string $prenom;
    private ?string $username;
    private string $email;
    private string $password;
    private string $role;
    private ?int   $supplier_id;
    private int    $is_active;
    private string $created_at;
    private ?string $last_login_at;

    public function __construct(string $nom, string $prenom, string $email, string $password, string $role, ?int $supplier_id = null, int $is_active = 1, int $id = 0, string $created_at = '', ?string $last_login_at = null, ?string $username = null)
    {
        $this->id            = $id;
        $this->nom           = $nom;
        $this->prenom        = $prenom;
        $this->username      = $username;
        $this->email         = $email;
        $this->password      = $password;
        $this->role          = $role;
        $this->supplier_id   = $supplier_id;
        $this->is_active     = $is_active;
        $this->created_at    = $created_at;
        $this->last_login_at = $last_login_at;
    }

    public function getId()         { return $this->id; }
    public function getNom()        { return $this->nom; }
    public function getPrenom()     { return $this->prenom; }
    public function getUsername()   { return $this->username; }
    public function getEmail()      { return $this->email; }
    public function getPassword()   { return $this->password; }
    public function getRole()       { return $this->role; }
    public function getSupplierId() { return $this->supplier_id; }
    public function getIsActive()   { return $this->is_active; }
    public function getCreatedAt()  { return $this->created_at; }
    public function getLastLoginAt() { return $this->last_login_at; }

    public function setNom(string $nom)           { $this->nom       = $nom; }
    public function setPrenom(string $prenom)     { $this->prenom    = $prenom; }
    public function setUsername(?string $username){ $this->username  = $username ?: null; }
    public function setEmail(string $email)       { $this->email     = $email; }
    public function setRole(string $role)         { $this->role      = $role; }
    public function setIsActive(int $v)           { $this->is_active = $v; }
    public function setSupplierId(?int $id)       { $this->supplier_id = $id; }

    public function setPassword(string $password)
    {
        $this->password = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    public function verifyPassword(string $password)
    {
        return password_verify($password, $this->password);
    }

    public function __toString()
    {
        return "User : $this->prenom $this->nom ($this->role)";
    }
}
