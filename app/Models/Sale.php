<?php

class Sale
{
    private int    $id;
    private int    $user_id;
    private string $client_type;
    private string $client_nom;
    private string $client_ice;
    private string $client_adresse;
    private string $client_telephone;
    private string $mode_paiement;
    private string $numero_cheque;
    private string $mode_paiement_2;
    private string $numero_cheque_2;
    private float  $montant_paiement_1;
    private float  $montant_paiement_2;
    private float  $total_ttc;
    private string $statut;
    private string $date_vente;
    private string $created_at;

    public function __construct(
        int $user_id,
        float $total_ttc = 0.0,
        string $statut = 'en_cours',
        string $client_type = 'particulier',
        string $client_nom = '',
        string $client_ice = '',
        string $client_adresse = '',
        string $client_telephone = '',
        string $mode_paiement = 'cash',
        string $numero_cheque = '',
        string $mode_paiement_2 = '',
        string $numero_cheque_2 = '',
        float $montant_paiement_1 = 0.0,
        float $montant_paiement_2 = 0.0,
        string $date_vente = '',
        int $id = 0,
        string $created_at = ''
    ) {
        $this->id               = $id;
        $this->user_id          = $user_id;
        $this->client_type      = $client_type;
        $this->client_nom       = $client_nom;
        $this->client_ice       = $client_ice;
        $this->client_adresse   = $client_adresse;
        $this->client_telephone = $client_telephone;
        $this->mode_paiement    = $mode_paiement;
        $this->numero_cheque    = $numero_cheque;
        $this->mode_paiement_2  = $mode_paiement_2;
        $this->numero_cheque_2  = $numero_cheque_2;
        $this->montant_paiement_1 = $montant_paiement_1;
        $this->montant_paiement_2 = $montant_paiement_2;
        $this->total_ttc        = $total_ttc;
        $this->statut           = $statut;
        $this->date_vente       = $date_vente;
        $this->created_at       = $created_at;
    }

    public function getId()               { return $this->id; }
    public function getUserId()           { return $this->user_id; }
    public function getClientType()       { return $this->client_type; }
    public function getClientNom()        { return $this->client_nom; }
    public function getClientIce()        { return $this->client_ice; }
    public function getClientAdresse()    { return $this->client_adresse; }
    public function getClientTelephone()  { return $this->client_telephone; }
    public function getModePaiement()     { return $this->mode_paiement; }
    public function getNumeroCheque()     { return $this->numero_cheque; }
    public function getModePaiement2()    { return $this->mode_paiement_2; }
    public function getNumeroCheque2()    { return $this->numero_cheque_2; }
    public function getMontantPaiement1() { return $this->montant_paiement_1; }
    public function getMontantPaiement2() { return $this->montant_paiement_2; }
    public function getTotalTTC()         { return $this->total_ttc; }
    public function getStatut()           { return $this->statut; }
    public function getDateVente()        { return $this->date_vente; }
    public function getCreatedAt()        { return $this->created_at; }

    public function setTotalTTC(float $total)              { $this->total_ttc        = $total; }
    public function setStatut(string $statut)              { $this->statut           = $statut; }
    public function setClientType(string $type)            { $this->client_type      = $type; }
    public function setClientNom(string $nom)              { $this->client_nom       = $nom; }
    public function setClientIce(string $ice)              { $this->client_ice       = $ice; }
    public function setClientAdresse(string $adresse)      { $this->client_adresse   = $adresse; }
    public function setClientTelephone(string $telephone)  { $this->client_telephone = $telephone; }
    public function setModePaiement(string $mode)          { $this->mode_paiement    = $mode; }
    public function setNumeroCheque(string $numero)        { $this->numero_cheque    = $numero; }
    public function setModePaiement2(string $mode)         { $this->mode_paiement_2  = $mode; }
    public function setNumeroCheque2(string $numero)       { $this->numero_cheque_2  = $numero; }
    public function setMontantPaiement1(float $montant)    { $this->montant_paiement_1 = $montant; }
    public function setMontantPaiement2(float $montant)    { $this->montant_paiement_2 = $montant; }

    public function __toString()
    {
        return "Sale #{$this->id} | Client : {$this->client_nom} | Total : {$this->total_ttc} MAD | Statut : {$this->statut}";
    }
}
