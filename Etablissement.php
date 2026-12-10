<?php
/** Classe qui représente un établissement de santé. Les attributs sont privés. */
class Etablissement
{
    const TYPES = array(
        'hopital' => 'Hôpital',
        'clinique' => 'Clinique',
        'centre_transfusion' => 'Centre de transfusion sanguine',
        'centre_prelevement' => 'Centre de prélèvement'
    );

    const STATUTS = array(
        'en_attente' => 'En attente de vérification',
        'verifie' => 'Vérifié',
        'suspendu' => 'Suspendu'
    );

    const ACTIONS = array(
        'creation' => 'Enregistrement',
        'verification' => 'Vérification',
        'suspension' => 'Suspension',
        'reactivation' => 'Réactivation',
        'modification_sensible' => 'Modification sensible'
    );

    const VILLES = array(
        'Ariana', 'Béja', 'Ben Arous', 'Bizerte', 'Gabès', 'Gafsa', 'Jendouba', 'Kairouan',
        'Kasserine', 'Kébili', 'Kef', 'Mahdia', 'Manouba', 'Médenine', 'Monastir', 'Nabeul',
        'Sfax', 'Sidi Bouzid', 'Siliana', 'Sousse', 'Tataouine', 'Tozeur', 'Tunis', 'Zaghouan'
    );

    // Règle métier : nombre maximum d'établissements par agent de santé.
    const MAX_PAR_AGENT = 3;

    // Limites géographiques de la Tunisie (règle métier : la position doit être en Tunisie).
    const LAT_MIN = 30.2;
    const LAT_MAX = 37.6;
    const LNG_MIN = 7.5;
    const LNG_MAX = 11.7;

    private $id;
    private $responsableId;
    private $nom;
    private $type;
    private $numeroAgrement;
    private $adresse;
    private $ville;
    private $latitude;
    private $longitude;
    private $telephone;
    private $email;
    private $statut;
    private $motifSuspension;
    private $verifieLe;
    private $createdAt;
    // Valeurs issues des jointures (users et membres_personnel).
    private $responsableNom;
    private $nbMembres;

    public function __construct()
    {
        $this->id = 0;
        $this->responsableId = 0;
        $this->nom = '';
        $this->type = '';
        $this->numeroAgrement = '';
        $this->adresse = '';
        $this->ville = '';
        $this->latitude = null;
        $this->longitude = null;
        $this->telephone = '';
        $this->email = '';
        $this->statut = 'en_attente';
        $this->motifSuspension = null;
        $this->verifieLe = null;
        $this->createdAt = '';
        $this->responsableNom = '';
        $this->nbMembres = 0;
    }

    public function getId() { return $this->id; }
    public function getResponsableId() { return $this->responsableId; }
    public function getNom() { return $this->nom; }
    public function getType() { return $this->type; }
    public function getNumeroAgrement() { return $this->numeroAgrement; }
    public function getAdresse() { return $this->adresse; }
    public function getVille() { return $this->ville; }
    public function getLatitude() { return $this->latitude; }
    public function getLongitude() { return $this->longitude; }

    public function hasPosition()
    {
        return $this->latitude !== null && $this->longitude !== null;
    }
    public function getTelephone() { return $this->telephone; }
    public function getEmail() { return $this->email; }
    public function getStatut() { return $this->statut; }
    public function getMotifSuspension() { return $this->motifSuspension; }
    public function getVerifieLe() { return $this->verifieLe; }
    public function getCreatedAt() { return $this->createdAt; }
    public function getResponsableNom() { return $this->responsableNom; }
    public function getNbMembres() { return $this->nbMembres; }

    public function setId($id) { $this->id = $id; }
    public function setResponsableId($responsableId) { $this->responsableId = $responsableId; }
    public function setNom($nom) { $this->nom = $nom; }
    public function setType($type) { $this->type = $type; }
    public function setNumeroAgrement($numeroAgrement) { $this->numeroAgrement = $numeroAgrement; }
    public function setAdresse($adresse) { $this->adresse = $adresse; }
    public function setVille($ville) { $this->ville = $ville; }
    public function setLatitude($latitude) { $this->latitude = $latitude; }
    public function setLongitude($longitude) { $this->longitude = $longitude; }
    public function setTelephone($telephone) { $this->telephone = $telephone; }
    public function setEmail($email) { $this->email = $email; }
    public function setStatut($statut) { $this->statut = $statut; }
    public function setMotifSuspension($motif) { $this->motifSuspension = $motif; }
    public function setVerifieLe($verifieLe) { $this->verifieLe = $verifieLe; }
    public function setCreatedAt($createdAt) { $this->createdAt = $createdAt; }
    public function setResponsableNom($responsableNom) { $this->responsableNom = $responsableNom; }
    public function setNbMembres($nbMembres) { $this->nbMembres = $nbMembres; }

    public function getTypeLabel()
    {
        return isset(self::TYPES[$this->type]) ? self::TYPES[$this->type] : $this->type;
    }

    public function getStatutLabel()
    {
        return isset(self::STATUTS[$this->statut]) ? self::STATUTS[$this->statut] : $this->statut;
    }

    // Couleur Bootstrap du badge de statut (utilisée avec la classe text-bg-...).
    public function getStatutBadge()
    {
        if ($this->statut === 'verifie') { return 'success'; }
        if ($this->statut === 'suspendu') { return 'danger'; }
        return 'warning';
    }

    // Transforme une ligne SQL en objet Etablissement.
    public static function fromArray($row)
    {
        $e = new Etablissement();
        $e->setId((int) $row['id']);
        $e->setResponsableId((int) $row['responsable_id']);
        $e->setNom($row['nom']);
        $e->setType($row['type']);
        $e->setNumeroAgrement($row['numero_agrement']);
        $e->setAdresse($row['adresse']);
        $e->setVille($row['ville']);
        $e->setLatitude(isset($row['latitude']) ? (float) $row['latitude'] : null);
        $e->setLongitude(isset($row['longitude']) ? (float) $row['longitude'] : null);
        $e->setTelephone($row['telephone']);
        $e->setEmail($row['email']);
        $e->setStatut($row['statut']);
        $e->setMotifSuspension(isset($row['motif_suspension']) ? $row['motif_suspension'] : null);
        $e->setVerifieLe(isset($row['verifie_le']) ? $row['verifie_le'] : null);
        $e->setCreatedAt(isset($row['created_at']) ? $row['created_at'] : '');
        $e->setResponsableNom(isset($row['responsable_nom']) ? $row['responsable_nom'] : '');
        $e->setNbMembres(isset($row['nb_membres']) ? (int) $row['nb_membres'] : 0);
        return $e;
    }
}
