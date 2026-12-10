<?php
/** Accès à la table membres_personnel : les opérations CRUD utilisent PDO. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../Models/MembrePersonnel.php';

class MembreService
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // READ : membres d'un établissement.
    public function getByEtablissement($etablissementId)
    {
        $statement = $this->db->prepare(
            'SELECT * FROM membres_personnel WHERE etablissement_id = :eid ORDER BY nom ASC, prenom ASC'
        );
        $statement->execute(array('eid' => $etablissementId));
        $list = array();
        foreach ($statement->fetchAll() as $row) {
            $list[] = MembrePersonnel::fromArray($row);
        }
        return $list;
    }

    public function findById($id)
    {
        $statement = $this->db->prepare('SELECT * FROM membres_personnel WHERE id = :id LIMIT 1');
        $statement->execute(array('id' => $id));
        $row = $statement->fetch();
        return $row ? MembrePersonnel::fromArray($row) : null;
    }

    public function countByEtablissement($etablissementId)
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM membres_personnel WHERE etablissement_id = :eid');
        $statement->execute(array('eid' => $etablissementId));
        return (int) $statement->fetchColumn();
    }

    // Règle métier : l'e-mail d'un membre est unique dans un même établissement.
    public function emailExists($etablissementId, $email, $excludeId = 0)
    {
        $statement = $this->db->prepare(
            'SELECT id FROM membres_personnel WHERE etablissement_id = :eid AND email = :email AND id <> :id LIMIT 1'
        );
        $statement->execute(array('eid' => $etablissementId, 'email' => $email, 'id' => $excludeId));
        return (bool) $statement->fetch();
    }

    // CREATE
    public function insert($membre)
    {
        $statement = $this->db->prepare(
            'INSERT INTO membres_personnel (etablissement_id, nom, prenom, fonction, email, telephone)
             VALUES (:eid, :nom, :prenom, :fonction, :email, :tel)'
        );
        return $statement->execute(array(
            'eid' => $membre->getEtablissementId(),
            'nom' => $membre->getNom(),
            'prenom' => $membre->getPrenom(),
            'fonction' => $membre->getFonction(),
            'email' => $membre->getEmail(),
            'tel' => $membre->getTelephone() === '' ? null : $membre->getTelephone()
        ));
    }

    // UPDATE
    public function update($membre)
    {
        $statement = $this->db->prepare(
            'UPDATE membres_personnel SET nom = :nom, prenom = :prenom, fonction = :fonction,
             email = :email, telephone = :tel WHERE id = :id'
        );
        return $statement->execute(array(
            'nom' => $membre->getNom(),
            'prenom' => $membre->getPrenom(),
            'fonction' => $membre->getFonction(),
            'email' => $membre->getEmail(),
            'tel' => $membre->getTelephone() === '' ? null : $membre->getTelephone(),
            'id' => $membre->getId()
        ));
    }

    // DELETE
    public function delete($id)
    {
        $statement = $this->db->prepare('DELETE FROM membres_personnel WHERE id = :id');
        return $statement->execute(array('id' => $id));
    }
}
