<?php
/** Accès aux tables etablissements et etablissement_historique : requêtes PDO préparées. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../Models/Etablissement.php';

class EtablissementService
{
    // Jointure : JOIN users (responsable) + LEFT JOIN membres_personnel (nombre de membres).
    const BASE_SELECT = 'SELECT e.*, u.nom AS responsable_nom, COUNT(m.id) AS nb_membres
        FROM etablissements e
        JOIN users u ON u.id = e.responsable_id
        LEFT JOIN membres_personnel m ON m.etablissement_id = e.id';
    const BASE_GROUP = ' GROUP BY e.id, u.nom';

    private $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    private function bindAll($statement, $params)
    {
        foreach ($params as $key => $value) {
            $statement->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
    }

    private function hydrateAll($rows)
    {
        $list = array();
        foreach ($rows as $row) {
            $list[] = Etablissement::fromArray($row);
        }
        return $list;
    }

    // Construit la clause WHERE à partir des filtres (recherche, statut, type, ville).
    private function buildWhere($filters, &$params)
    {
        $where = array();

        if (!empty($filters['q'])) {
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $where[] = '(e.nom LIKE :q1 OR e.numero_agrement LIKE :q2 OR e.adresse LIKE :q3)';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
        }
        foreach (array('statut', 'type', 'ville') as $field) {
            if (!empty($filters[$field])) {
                $where[] = 'e.' . $field . ' = :' . $field;
                $params[$field] = $filters[$field];
            }
        }
        return empty($where) ? '' : ' WHERE ' . implode(' AND ', $where);
    }

    // READ : liste filtrée et paginée (backoffice).
    public function search($filters, $page = 1, $perPage = 10)
    {
        $params = array();
        $where = $this->buildWhere($filters, $params);
        $sql = self::BASE_SELECT . $where . self::BASE_GROUP . ' ORDER BY e.id DESC LIMIT :limit OFFSET :offset';
        $params['limit'] = (int) $perPage;
        $params['offset'] = (int) max(0, ($page - 1) * $perPage);

        $statement = $this->db->prepare($sql);
        $this->bindAll($statement, $params);
        $statement->execute();
        return $this->hydrateAll($statement->fetchAll());
    }

    public function countSearch($filters)
    {
        $params = array();
        $where = $this->buildWhere($filters, $params);
        $statement = $this->db->prepare('SELECT COUNT(*) FROM etablissements e' . $where);
        $this->bindAll($statement, $params);
        $statement->execute();
        return (int) $statement->fetchColumn();
    }

    // READ : seuls les établissements vérifiés sont visibles publiquement.
    public function getVerified($ville = '', $type = '')
    {
        return $this->search(array('statut' => 'verifie', 'ville' => $ville, 'type' => $type), 1, 100);
    }

    public function getByResponsable($userId)
    {
        $statement = $this->db->prepare(
            self::BASE_SELECT . ' WHERE e.responsable_id = :rid' . self::BASE_GROUP . ' ORDER BY e.id DESC'
        );
        $statement->execute(array('rid' => $userId));
        return $this->hydrateAll($statement->fetchAll());
    }

    public function findById($id)
    {
        $statement = $this->db->prepare(self::BASE_SELECT . ' WHERE e.id = :id' . self::BASE_GROUP);
        $statement->execute(array('id' => $id));
        $row = $statement->fetch();
        return $row ? Etablissement::fromArray($row) : null;
    }

    public function countByResponsable($userId)
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM etablissements WHERE responsable_id = :rid');
        $statement->execute(array('rid' => $userId));
        return (int) $statement->fetchColumn();
    }

    public function agrementExists($numero, $excludeId = 0)
    {
        $statement = $this->db->prepare(
            'SELECT id FROM etablissements WHERE numero_agrement = :num AND id <> :id LIMIT 1'
        );
        $statement->execute(array('num' => $numero, 'id' => $excludeId));
        return (bool) $statement->fetch();
    }

    // CARTE (backoffice) : tous les établissements géolocalisés, avec leur statut.
    public function getPositions()
    {
        $rows = $this->db->query(
            'SELECT id, nom, ville, statut, latitude, longitude FROM etablissements
             WHERE latitude IS NOT NULL AND longitude IS NOT NULL ORDER BY id DESC'
        )->fetchAll();

        $points = array();
        foreach ($rows as $row) {
            $points[] = array(
                'id' => (int) $row['id'],
                'nom' => $row['nom'],
                'ville' => $row['ville'],
                'statut' => $row['statut'],
                'statutLabel' => isset(Etablissement::STATUTS[$row['statut']]) ? Etablissement::STATUTS[$row['statut']] : $row['statut'],
                'lat' => (float) $row['latitude'],
                'lng' => (float) $row['longitude']
            );
        }
        return $points;
    }

    // Statistiques du backoffice.
    public function countByStatut()
    {
        $counts = array('en_attente' => 0, 'verifie' => 0, 'suspendu' => 0);
        $rows = $this->db->query('SELECT statut, COUNT(*) AS total FROM etablissements GROUP BY statut')->fetchAll();
        foreach ($rows as $row) {
            $counts[$row['statut']] = (int) $row['total'];
        }
        return $counts;
    }

    public function countByVille($limit = 5)
    {
        $statement = $this->db->query(
            'SELECT ville, COUNT(*) AS total FROM etablissements GROUP BY ville ORDER BY total DESC, ville ASC LIMIT ' . (int) $limit
        );
        return $statement->fetchAll();
    }

    // CREATE : enregistre l'établissement (statut en_attente) et sa première ligne d'historique.
    public function insert($etab)
    {
        try {
            $this->db->beginTransaction();
            $statement = $this->db->prepare(
                'INSERT INTO etablissements (responsable_id, nom, type, numero_agrement, adresse, ville, latitude, longitude, telephone, email)
                 VALUES (:rid, :nom, :type, :num, :adresse, :ville, :lat, :lng, :tel, :email)'
            );
            $statement->execute(array(
                'rid' => $etab->getResponsableId(),
                'nom' => $etab->getNom(),
                'type' => $etab->getType(),
                'num' => $etab->getNumeroAgrement(),
                'adresse' => $etab->getAdresse(),
                'ville' => $etab->getVille(),
                'lat' => $etab->getLatitude(),
                'lng' => $etab->getLongitude(),
                'tel' => $etab->getTelephone(),
                'email' => $etab->getEmail()
            ));
            $id = (int) $this->db->lastInsertId();
            $this->addHistorique($id, $etab->getResponsableId(), 'creation', null);
            $this->db->commit();
            return $id;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log($e->getMessage());
            return 0;
        }
    }

    // UPDATE : si $resetVerification est vrai, l'établissement repasse en_attente (revérification).
    public function update($etab, $resetVerification, $actorId)
    {
        try {
            $this->db->beginTransaction();
            $sql = 'UPDATE etablissements SET nom = :nom, type = :type, numero_agrement = :num,
                    adresse = :adresse, ville = :ville, latitude = :lat, longitude = :lng, telephone = :tel, email = :email';
            if ($resetVerification) {
                $sql .= ", statut = 'en_attente', verifie_le = NULL";
            }
            $sql .= ' WHERE id = :id';

            $statement = $this->db->prepare($sql);
            $statement->execute(array(
                'nom' => $etab->getNom(),
                'type' => $etab->getType(),
                'num' => $etab->getNumeroAgrement(),
                'adresse' => $etab->getAdresse(),
                'ville' => $etab->getVille(),
                'tel' => $etab->getTelephone(),
                'lat' => $etab->getLatitude(),
                'lng' => $etab->getLongitude(),
                'email' => $etab->getEmail(),
                'id' => $etab->getId()
            ));

            if ($resetVerification) {
                $this->addHistorique(
                    $etab->getId(), $actorId, 'modification_sensible',
                    'Nom, agrément ou type modifié : nouvelle vérification requise.'
                );
            }
            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log($e->getMessage());
            return false;
        }
    }

    // Décision de l'administrateur : vérification, réactivation ou suspension (avec traçabilité).
    public function changeStatut($id, $statut, $motif, $actorId, $action)
    {
        try {
            $this->db->beginTransaction();
            if ($statut === 'verifie') {
                $statement = $this->db->prepare(
                    "UPDATE etablissements SET statut = 'verifie', motif_suspension = NULL, verifie_le = NOW() WHERE id = :id"
                );
                $statement->execute(array('id' => $id));
            } else {
                $statement = $this->db->prepare(
                    "UPDATE etablissements SET statut = 'suspendu', motif_suspension = :motif WHERE id = :id"
                );
                $statement->execute(array('motif' => $motif, 'id' => $id));
            }
            $this->addHistorique($id, $actorId, $action, $motif);
            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log($e->getMessage());
            return false;
        }
    }

    // DELETE : supprime l'établissement (les membres et l'historique sont supprimés en cascade).
    public function delete($id)
    {
        $statement = $this->db->prepare('DELETE FROM etablissements WHERE id = :id');
        return $statement->execute(array('id' => $id));
    }

    private function addHistorique($etablissementId, $actorId, $action, $motif)
    {
        $statement = $this->db->prepare(
            'INSERT INTO etablissement_historique (etablissement_id, admin_id, action, motif)
             VALUES (:eid, :aid, :action, :motif)'
        );
        $statement->execute(array(
            'eid' => $etablissementId,
            'aid' => $actorId,
            'action' => $action,
            'motif' => $motif
        ));
    }

    // READ : historique des décisions (jointure avec users pour le nom de l'auteur).
    public function getHistorique($etablissementId)
    {
        $statement = $this->db->prepare(
            'SELECT h.*, u.nom AS acteur_nom
             FROM etablissement_historique h
             LEFT JOIN users u ON u.id = h.admin_id
             WHERE h.etablissement_id = :eid
             ORDER BY h.id DESC'
        );
        $statement->execute(array('eid' => $etablissementId));
        return $statement->fetchAll();
    }
}
