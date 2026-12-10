<?php
/** Classe qui représente un membre du personnel d'un établissement. Les attributs sont privés. */
class MembrePersonnel
{
    const FONCTIONS = array(
        'medecin' => 'Médecin',
        'infirmier' => 'Infirmier(ère)',
        'technicien_labo' => 'Technicien(ne) de laboratoire',
        'administratif' => 'Administratif'
    );

    // Règle métier : nombre maximum de membres par établissement.
    const MAX_PAR_ETABLISSEMENT = 20;

    private $id;
    private $etablissementId;
    private $nom;
    private $prenom;
    private $fonction;
    private $email;
    private $telephone;
    private $createdAt;

    public function __construct()
    {
        $this->id = 0;
        $this->etablissementId = 0;
        $this->nom = '';
        $this->prenom = '';
        $this->fonction = '';
        $this->email = '';
        $this->telephone = '';
        $this->createdAt = '';
    }

    public function getId() { return $this->id; }
    public function getEtablissementId() { return $this->etablissementId; }
    public function getNom() { return $this->nom; }
    public function getPrenom() { return $this->prenom; }
    public function getFonction() { return $this->fonction; }
    public function getEmail() { return $this->email; }
    public function getTelephone() { return $this->telephone; }
    public function getCreatedAt() { return $this->createdAt; }

    public function setId($id) { $this->id = $id; }
    public function setEtablissementId($etablissementId) { $this->etablissementId = $etablissementId; }
    public function setNom($nom) { $this->nom = $nom; }
    public function setPrenom($prenom) { $this->prenom = $prenom; }
    public function setFonction($fonction) { $this->fonction = $fonction; }
    public function setEmail($email) { $this->email = $email; }
    public function setTelephone($telephone) { $this->telephone = $telephone; }
    public function setCreatedAt($createdAt) { $this->createdAt = $createdAt; }

    public function getNomComplet()
    {
        return $this->prenom . ' ' . $this->nom;
    }

    public function getFonctionLabel()
    {
        return isset(self::FONCTIONS[$this->fonction]) ? self::FONCTIONS[$this->fonction] : $this->fonction;
    }

    // Transforme une ligne SQL en objet MembrePersonnel.
    public static function fromArray($row)
    {
        $m = new MembrePersonnel();
        $m->setId((int) $row['id']);
        $m->setEtablissementId((int) $row['etablissement_id']);
        $m->setNom($row['nom']);
        $m->setPrenom($row['prenom']);
        $m->setFonction($row['fonction']);
        $m->setEmail($row['email']);
        $m->setTelephone($row['telephone'] === null ? '' : $row['telephone']);
        $m->setCreatedAt(isset($row['created_at']) ? $row['created_at'] : '');
        return $m;
    }
}
