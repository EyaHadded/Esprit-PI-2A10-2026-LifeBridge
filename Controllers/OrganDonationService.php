<?php
/**
 * Service du module Don d'organes vivants.
 * Les déclarations, demandes, notifications et historiques sont stockés dans
 * lifebridge_organes. Les comptes restent dans lifebridge.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/organ_database.php';

class OrganDonationService
{
    private $db;
    private $usersDb;

    public function __construct()
    {
        $this->db = OrganDatabase::getConnexion();
        $this->usersDb = Database::getConnexion();
    }

    public function getOrgans()
    {
        $statement = $this->db->query('SELECT id, nom, description FROM organes WHERE actif = 1 ORDER BY id ASC');
        return $statement->fetchAll();
    }

    public function getDeclarationForUser($userId)
    {
        $statement = $this->db->prepare(
            'SELECT id, user_id, gouvernorat, delegation, statut, majeur_confirme,
                    information_confirmee, created_at, updated_at
             FROM declarations_organes WHERE user_id = :user_id LIMIT 1'
        );
        $statement->execute(array('user_id' => (int) $userId));
        $declaration = $statement->fetch();

        if (!$declaration) {
            return null;
        }

        $statement = $this->db->prepare(
            'SELECT o.id, o.nom FROM declaration_organes d
             INNER JOIN organes o ON o.id = d.organe_id
             WHERE d.declaration_id = :declaration_id ORDER BY o.id ASC'
        );
        $statement->execute(array('declaration_id' => $declaration['id']));
        $declaration['organes'] = $statement->fetchAll();
        return $declaration;
    }

    public function saveDeclaration($userId, $organIds, $gouvernorat, $delegation)
    {
        $this->db->beginTransaction();

        try {
            $statement = $this->db->prepare('SELECT id, statut FROM declarations_organes WHERE user_id = :user_id LIMIT 1');
            $statement->execute(array('user_id' => (int) $userId));
            $existing = $statement->fetch();
            $oldStatus = $existing ? $existing['statut'] : null;

            if ($existing) {
                $declarationId = (int) $existing['id'];

                // Une modification invalide les demandes encore en attente.
                $pending = $this->db->prepare(
                    'SELECT id, agent_id FROM demandes_contact_organes
                     WHERE declaration_id = :declaration_id AND statut = \'en_attente\''
                );
                $pending->execute(array('declaration_id' => $declarationId));
                foreach ($pending->fetchAll() as $pendingRequest) {
                    $cancel = $this->db->prepare(
                        'UPDATE demandes_contact_organes
                         SET statut = \'annulee\', responded_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                         WHERE id = :id'
                    );
                    $cancel->execute(array('id' => $pendingRequest['id']));
                    $this->addHistory(
                        $pendingRequest['id'], $userId,
                        'Demande annulée car la déclaration a été modifiée',
                        'en_attente', 'annulee'
                    );
                    if (!empty($pendingRequest['agent_id'])) {
                        $this->addNotification(
                            $pendingRequest['agent_id'],
                            'Déclaration modifiée',
                            'Le citoyen a modifié sa déclaration. La demande de contact en attente a été annulée.'
                        );
                    }
                }

                $statement = $this->db->prepare(
                    'UPDATE declarations_organes
                     SET gouvernorat = :gouvernorat, delegation = :delegation,
                         statut = \'active\', majeur_confirme = 1, information_confirmee = 1,
                         updated_at = CURRENT_TIMESTAMP
                     WHERE id = :id AND user_id = :user_id'
                );
                $statement->execute(array(
                    'gouvernorat' => $gouvernorat,
                    'delegation' => $delegation !== '' ? $delegation : null,
                    'id' => $declarationId,
                    'user_id' => (int) $userId
                ));

                $statement = $this->db->prepare('DELETE FROM declaration_organes WHERE declaration_id = :id');
                $statement->execute(array('id' => $declarationId));
            } else {
                $statement = $this->db->prepare(
                    'INSERT INTO declarations_organes
                     (user_id, gouvernorat, delegation, statut, majeur_confirme, information_confirmee)
                     VALUES (:user_id, :gouvernorat, :delegation, \'active\', 1, 1)'
                );
                $statement->execute(array(
                    'user_id' => (int) $userId,
                    'gouvernorat' => $gouvernorat,
                    'delegation' => $delegation !== '' ? $delegation : null
                ));
                $declarationId = (int) $this->db->lastInsertId();
            }

            $insert = $this->db->prepare(
                'INSERT INTO declaration_organes (declaration_id, organe_id) VALUES (:declaration_id, :organe_id)'
            );
            $organNames = array();
            foreach ($organIds as $organId) {
                $insert->execute(array(
                    'declaration_id' => $declarationId,
                    'organe_id' => (int) $organId
                ));
            }

            $organNames = $this->getOrganNamesByIds($organIds);
            $details = 'Organes : ' . implode(', ', $organNames)
                . ' ; Zone : ' . $gouvernorat
                . ($delegation !== '' ? ' - ' . $delegation : '');
            $this->addDeclarationHistory(
                $declarationId,
                $userId,
                $existing ? 'Déclaration mise à jour' : 'Déclaration créée',
                $oldStatus,
                'active',
                $details
            );

            $this->db->commit();
            return $declarationId;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function withdrawDeclaration($userId)
    {
        $this->db->beginTransaction();

        try {
            $statement = $this->db->prepare(
                'SELECT id FROM declarations_organes WHERE user_id = :user_id AND statut = \'active\' LIMIT 1'
            );
            $statement->execute(array('user_id' => (int) $userId));
            $declarationId = $statement->fetchColumn();

            if (!$declarationId) {
                $this->db->commit();
                return false;
            }

            $statement = $this->db->prepare(
                'UPDATE declarations_organes SET statut = \'retiree\', updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id'
            );
            $statement->execute(array('id' => $declarationId));
            $this->addDeclarationHistory(
                $declarationId, $userId, 'Déclaration retirée', 'active', 'retiree',
                'Le citoyen a retiré sa déclaration depuis son espace.'
            );

            $statement = $this->db->prepare(
                'SELECT id, agent_id, statut FROM demandes_contact_organes
                 WHERE declaration_id = :declaration_id AND statut IN (\'en_attente\', \'acceptee\')'
            );
            $statement->execute(array('declaration_id' => $declarationId));
            $pendingRequests = $statement->fetchAll();

            foreach ($pendingRequests as $request) {
                $update = $this->db->prepare(
                    'UPDATE demandes_contact_organes
                     SET statut = \'annulee\', updated_at = CURRENT_TIMESTAMP, responded_at = CURRENT_TIMESTAMP
                     WHERE id = :id'
                );
                $update->execute(array('id' => $request['id']));
                $this->addHistory($request['id'], $userId, 'Demande clôturée après retrait de la déclaration', $request['statut'], 'annulee');
                if (!empty($request['agent_id'])) {
                    $this->addNotification(
                        $request['agent_id'],
                        'Déclaration retirée',
                        'Un citoyen a retiré sa déclaration. La demande de contact associée a été clôturée.'
                    );
                }
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Recherche par organe et zone. Aucun nom ou contact n'est retourné à l'agent. */
    public function searchActiveDeclarations($filters = array())
    {
        $sql =
            'SELECT d.id, d.gouvernorat, d.delegation, d.created_at,
                    GROUP_CONCAT(o.nom ORDER BY o.id SEPARATOR \', \') AS organes
             FROM declarations_organes d
             INNER JOIN declaration_organes dio ON dio.declaration_id = d.id
             INNER JOIN organes o ON o.id = dio.organe_id
             WHERE d.statut = \'active\'';
        $params = array();

        if (!empty($filters['organe_id'])) {
            $sql .= ' AND EXISTS (
                SELECT 1 FROM declaration_organes dx
                WHERE dx.declaration_id = d.id AND dx.organe_id = :organe_id
            )';
            $params['organe_id'] = (int) $filters['organe_id'];
        }
        if (!empty($filters['gouvernorat'])) {
            $sql .= ' AND d.gouvernorat = :gouvernorat';
            $params['gouvernorat'] = $filters['gouvernorat'];
        }
        if (!empty($filters['delegation'])) {
            $sql .= ' AND d.delegation LIKE :delegation';
            $params['delegation'] = '%' . $filters['delegation'] . '%';
        }

        $sql .= ' GROUP BY d.id, d.gouvernorat, d.delegation, d.created_at ORDER BY d.created_at DESC';
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll();
    }

    public function createContactRequest($declarationId, $agentId, $message)
    {
        $agent = $this->getUserById($agentId);
        if (!$agent || $agent['role'] !== 'agent_sante') {
            throw new RuntimeException('Seul un agent de santé actif peut envoyer une demande.');
        }

        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare(
                'SELECT d.id, d.user_id,
                        GROUP_CONCAT(o.nom ORDER BY o.id SEPARATOR \', \') AS organes_snapshot
                 FROM declarations_organes d
                 INNER JOIN declaration_organes dio ON dio.declaration_id = d.id
                 INNER JOIN organes o ON o.id = dio.organe_id
                 WHERE d.id = :id AND d.statut = \'active\'
                 GROUP BY d.id, d.user_id LIMIT 1'
            );
            $statement->execute(array('id' => (int) $declarationId));
            $declaration = $statement->fetch();

            if (!$declaration) {
                throw new RuntimeException('Cette déclaration n’est plus active.');
            }

            $statement = $this->db->prepare(
                'SELECT id FROM demandes_contact_organes
                 WHERE declaration_id = :declaration_id AND statut = \'en_attente\' LIMIT 1'
            );
            $statement->execute(array('declaration_id' => (int) $declarationId));
            if ($statement->fetch()) {
                throw new RuntimeException('Une demande de contact est déjà en attente pour cette déclaration.');
            }

            $statement = $this->db->prepare(
                'INSERT INTO demandes_contact_organes
                 (declaration_id, agent_id, message, organes_snapshot, cadre_legal_verification, statut)
                 VALUES (:declaration_id, :agent_id, :message, :organes_snapshot, 1, \'en_attente\')'
            );
            $statement->execute(array(
                'declaration_id' => (int) $declarationId,
                'agent_id' => (int) $agentId,
                'message' => $message,
                'organes_snapshot' => $declaration['organes_snapshot']
            ));
            $requestId = (int) $this->db->lastInsertId();

            $this->addHistory($requestId, $agentId, 'Demande envoyée', null, 'en_attente');
            $this->addNotification(
                $declaration['user_id'],
                'Nouvelle demande de prise de contact',
                'Un agent de santé souhaite vous contacter au sujet de votre déclaration de don vivant. Vous pouvez accepter ou refuser.'
            );

            $this->db->commit();
            return $requestId;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getRequestsForCitizen($citizenId)
    {
        $statement = $this->db->prepare(
            'SELECT r.id, r.message, r.organes_snapshot AS organes, r.statut,
                    r.created_at, r.responded_at, r.agent_id,
                    d.gouvernorat, d.delegation
             FROM demandes_contact_organes r
             INNER JOIN declarations_organes d ON d.id = r.declaration_id
             WHERE d.user_id = :user_id
             ORDER BY r.created_at DESC'
        );
        $statement->execute(array('user_id' => (int) $citizenId));
        $requests = $statement->fetchAll();
        $users = $this->getUsersByIds(array_column($requests, 'agent_id'));

        foreach ($requests as &$request) {
            $agentId = (int) $request['agent_id'];
            $request['agent_nom'] = isset($users[$agentId]) ? $users[$agentId]['nom'] : 'Agent supprimé';
        }
        unset($request);
        return $requests;
    }

    /** Les coordonnées du citoyen ne sont récupérées qu'après acceptation. */
    public function getRequestsForAgent($agentId)
    {
        $statement = $this->db->prepare(
            'SELECT r.id, r.message, r.organes_snapshot AS organes, r.statut,
                    r.created_at, r.responded_at,
                    d.id AS declaration_id, d.user_id AS citoyen_id,
                    d.gouvernorat, d.delegation, d.statut AS declaration_statut
             FROM demandes_contact_organes r
             INNER JOIN declarations_organes d ON d.id = r.declaration_id
             WHERE r.agent_id = :agent_id
             ORDER BY r.created_at DESC'
        );
        $statement->execute(array('agent_id' => (int) $agentId));
        $requests = $statement->fetchAll();
        $visibleIds = array();
        foreach ($requests as $request) {
            if ($request['statut'] === 'acceptee' && $request['declaration_statut'] === 'active') {
                $visibleIds[] = $request['citoyen_id'];
            }
        }
        $users = $this->getUsersByIds($visibleIds);

        foreach ($requests as &$request) {
            $citizenId = (int) $request['citoyen_id'];
            $visible = $request['statut'] === 'acceptee'
                && $request['declaration_statut'] === 'active'
                && isset($users[$citizenId]);
            $request['citoyen_nom'] = $visible ? $users[$citizenId]['nom'] : null;
            $request['citoyen_email'] = $visible ? $users[$citizenId]['email'] : null;
        }
        unset($request);
        return $requests;
    }

    public function respondToRequest($requestId, $citizenId, $newStatus)
    {
        if ($newStatus !== 'acceptee' && $newStatus !== 'refusee') {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare(
                'SELECT r.id, r.agent_id, r.statut, d.user_id
                 FROM demandes_contact_organes r
                 INNER JOIN declarations_organes d ON d.id = r.declaration_id
                 WHERE r.id = :id LIMIT 1'
            );
            $statement->execute(array('id' => (int) $requestId));
            $request = $statement->fetch();

            if (!$request || (int) $request['user_id'] !== (int) $citizenId || $request['statut'] !== 'en_attente') {
                $this->db->rollBack();
                return false;
            }

            $statement = $this->db->prepare(
                'UPDATE demandes_contact_organes
                 SET statut = :statut, responded_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND statut = \'en_attente\''
            );
            $statement->execute(array('statut' => $newStatus, 'id' => (int) $requestId));
            if ($statement->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $action = $newStatus === 'acceptee' ? 'Demande acceptée par le citoyen' : 'Demande refusée par le citoyen';
            $this->addHistory($requestId, $citizenId, $action, 'en_attente', $newStatus);
            $message = $newStatus === 'acceptee'
                ? 'Le citoyen a accepté la prise de contact. Ses coordonnées sont maintenant accessibles à l’agent concerné.'
                : 'Le citoyen a refusé la demande de prise de contact.';
            if (!empty($request['agent_id'])) {
                $this->addNotification($request['agent_id'], 'Réponse à une demande de contact', $message);
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function cancelContactRequest($requestId, $agentId)
    {
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare(
                'SELECT r.id, r.statut, d.user_id
                 FROM demandes_contact_organes r
                 INNER JOIN declarations_organes d ON d.id = r.declaration_id
                 WHERE r.id = :id AND r.agent_id = :agent_id LIMIT 1'
            );
            $statement->execute(array('id' => (int) $requestId, 'agent_id' => (int) $agentId));
            $request = $statement->fetch();

            if (!$request || $request['statut'] !== 'en_attente') {
                $this->db->rollBack();
                return false;
            }

            $statement = $this->db->prepare(
                'UPDATE demandes_contact_organes
                 SET statut = \'annulee\', responded_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND statut = \'en_attente\''
            );
            $statement->execute(array('id' => (int) $requestId));
            if ($statement->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $this->addHistory($requestId, $agentId, 'Demande annulée par l’agent', 'en_attente', 'annulee');
            $this->addNotification(
                $request['user_id'],
                'Demande de contact annulée',
                'L’agent de santé a annulé la demande de prise de contact.'
            );

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getNotifications($userId, $limit = 5)
    {
        $limit = max(1, min(20, (int) $limit));
        $statement = $this->db->prepare(
            'SELECT id, titre, message, lu, created_at FROM notifications
             WHERE user_id = :user_id AND lu = 0 ORDER BY created_at DESC LIMIT :limite'
        );
        $statement->bindValue(':user_id', (int) $userId, PDO::PARAM_INT);
        $statement->bindValue(':limite', $limit, PDO::PARAM_INT);
        $statement->execute();
        $notifications = $statement->fetchAll();

        $markRead = $this->db->prepare('UPDATE notifications SET lu = 1 WHERE id = :id AND user_id = :user_id');
        foreach ($notifications as $notification) {
            $markRead->execute(array('id' => $notification['id'], 'user_id' => (int) $userId));
        }
        return $notifications;
    }

    /** Résumé chiffré utilisé par le tableau de bord administrateur. */
    public function getAdminOverview()
    {
        $declarations = $this->db->query(
            'SELECT COUNT(*) AS total,
                    SUM(statut = \'active\') AS active,
                    SUM(statut = \'retiree\') AS retiree
             FROM declarations_organes'
        )->fetch();
        $requests = $this->db->query(
            'SELECT COUNT(*) AS total,
                    SUM(statut = \'en_attente\') AS en_attente,
                    SUM(statut = \'acceptee\') AS acceptee,
                    SUM(statut = \'refusee\') AS refusee,
                    SUM(statut = \'annulee\') AS annulee
             FROM demandes_contact_organes'
        )->fetch();

        foreach ($declarations as $key => $value) {
            $declarations[$key] = (int) $value;
        }
        foreach ($requests as $key => $value) {
            $requests[$key] = (int) $value;
        }

        return array('declarations' => $declarations, 'requests' => $requests);
    }

    public function getAllDeclarationsForAdmin($filters = array())
    {
        $sql =
            'SELECT d.id, d.user_id, d.gouvernorat, d.delegation, d.statut,
                    d.created_at, d.updated_at,
                    GROUP_CONCAT(o.nom ORDER BY o.id SEPARATOR \', \') AS organes
             FROM declarations_organes d
             INNER JOIN declaration_organes dio ON dio.declaration_id = d.id
             INNER JOIN organes o ON o.id = dio.organe_id
             WHERE 1 = 1';
        $params = array();

        if (!empty($filters['statut']) && in_array($filters['statut'], array('active', 'retiree'), true)) {
            $sql .= ' AND d.statut = :statut';
            $params['statut'] = $filters['statut'];
        }
        if (!empty($filters['gouvernorat'])) {
            $sql .= ' AND d.gouvernorat = :gouvernorat';
            $params['gouvernorat'] = $filters['gouvernorat'];
        }

        $sql .= ' GROUP BY d.id, d.user_id, d.gouvernorat, d.delegation, d.statut, d.created_at, d.updated_at
                  ORDER BY d.updated_at DESC';
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        $rows = $statement->fetchAll();
        $users = $this->getUsersByIds(array_column($rows, 'user_id'));

        foreach ($rows as &$row) {
            $userId = (int) $row['user_id'];
            $row['citoyen_nom'] = isset($users[$userId]) ? $users[$userId]['nom'] : 'Compte supprimé';
            $row['citoyen_email'] = isset($users[$userId]) ? $users[$userId]['email'] : '—';
        }
        unset($row);
        return $rows;
    }

    public function getAllRequestsForAdmin($filters = array())
    {
        $sql =
            'SELECT r.id, r.declaration_id, r.agent_id, r.message,
                    r.organes_snapshot AS organes, r.cadre_legal_verification,
                    r.statut, r.created_at, r.responded_at,
                    d.user_id AS citoyen_id, d.gouvernorat, d.delegation,
                    d.statut AS declaration_statut
             FROM demandes_contact_organes r
             INNER JOIN declarations_organes d ON d.id = r.declaration_id
             WHERE 1 = 1';
        $params = array();
        if (!empty($filters['statut']) && in_array($filters['statut'], array('en_attente', 'acceptee', 'refusee', 'annulee'), true)) {
            $sql .= ' AND r.statut = :statut';
            $params['statut'] = $filters['statut'];
        }
        if (!empty($filters['gouvernorat'])) {
            $sql .= ' AND d.gouvernorat = :gouvernorat';
            $params['gouvernorat'] = $filters['gouvernorat'];
        }
        $sql .= ' ORDER BY r.created_at DESC';

        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        $rows = $statement->fetchAll();
        $ids = array_column($rows, 'citoyen_id');
        $ids = array_merge($ids, array_column($rows, 'agent_id'));
        $users = $this->getUsersByIds($ids);

        foreach ($rows as &$row) {
            $citizenId = (int) $row['citoyen_id'];
            $agentId = (int) $row['agent_id'];
            $row['citoyen_nom'] = isset($users[$citizenId]) ? $users[$citizenId]['nom'] : 'Compte supprimé';
            $row['citoyen_email'] = isset($users[$citizenId]) ? $users[$citizenId]['email'] : '—';
            $row['agent_nom'] = isset($users[$agentId]) ? $users[$agentId]['nom'] : 'Compte supprimé';
            $row['agent_email'] = isset($users[$agentId]) ? $users[$agentId]['email'] : '—';
        }
        unset($row);
        return $rows;
    }

    public function getRequestHistoryForAdmin()
    {
        $statement = $this->db->query(
            'SELECT h.id, h.action, h.ancien_statut, h.nouveau_statut, h.created_at,
                    h.acteur_id, r.id AS demande_id, r.declaration_id
             FROM historique_demandes_organes h
             INNER JOIN demandes_contact_organes r ON r.id = h.demande_id
             ORDER BY h.created_at DESC'
        );
        $rows = $statement->fetchAll();
        $users = $this->getUsersByIds(array_column($rows, 'acteur_id'));
        foreach ($rows as &$row) {
            $actorId = (int) $row['acteur_id'];
            $row['acteur_nom'] = isset($users[$actorId]) ? $users[$actorId]['nom'] : 'Système ou compte supprimé';
            $row['reference'] = 'DEM-' . str_pad((string) $row['demande_id'], 5, '0', STR_PAD_LEFT);
            $row['type'] = 'Demande';
        }
        unset($row);
        return $rows;
    }

    public function getDeclarationHistoryForAdmin()
    {
        $statement = $this->db->query(
            'SELECT id, declaration_id, acteur_id, action, ancien_statut, nouveau_statut,
                    details, created_at
             FROM historique_declarations_organes
             ORDER BY created_at DESC'
        );
        $rows = $statement->fetchAll();
        $users = $this->getUsersByIds(array_column($rows, 'acteur_id'));
        foreach ($rows as &$row) {
            $actorId = (int) $row['acteur_id'];
            $row['acteur_nom'] = isset($users[$actorId]) ? $users[$actorId]['nom'] : 'Système ou compte supprimé';
            $row['reference'] = 'DON-' . str_pad((string) $row['declaration_id'], 5, '0', STR_PAD_LEFT);
            $row['type'] = 'Déclaration';
        }
        unset($row);
        return $rows;
    }

    /** Historique global trié chronologiquement pour la page de suivi admin. */
    public function getRecentActivityForAdmin($limit = 50)
    {
        $activity = array_merge($this->getRequestHistoryForAdmin(), $this->getDeclarationHistoryForAdmin());
        usort($activity, function ($a, $b) {
            return strcmp($b['created_at'], $a['created_at']);
        });
        return array_slice($activity, 0, max(1, min(200, (int) $limit)));
    }

    public function getGovernoratesForAdmin()
    {
        $statement = $this->db->query('SELECT DISTINCT gouvernorat FROM declarations_organes ORDER BY gouvernorat ASC');
        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    private function addHistory($requestId, $actorId, $action, $oldStatus, $newStatus)
    {
        $statement = $this->db->prepare(
            'INSERT INTO historique_demandes_organes
             (demande_id, acteur_id, action, ancien_statut, nouveau_statut)
             VALUES (:demande_id, :acteur_id, :action, :ancien_statut, :nouveau_statut)'
        );
        $statement->execute(array(
            'demande_id' => (int) $requestId,
            'acteur_id' => $actorId !== null ? (int) $actorId : null,
            'action' => $action,
            'ancien_statut' => $oldStatus,
            'nouveau_statut' => $newStatus
        ));
    }

    private function addDeclarationHistory($declarationId, $actorId, $action, $oldStatus, $newStatus, $details = null)
    {
        $statement = $this->db->prepare(
            'INSERT INTO historique_declarations_organes
             (declaration_id, acteur_id, action, ancien_statut, nouveau_statut, details)
             VALUES (:declaration_id, :acteur_id, :action, :ancien_statut, :nouveau_statut, :details)'
        );
        $statement->execute(array(
            'declaration_id' => (int) $declarationId,
            'acteur_id' => $actorId !== null ? (int) $actorId : null,
            'action' => $action,
            'ancien_statut' => $oldStatus,
            'nouveau_statut' => $newStatus,
            'details' => $details
        ));
    }

    private function addNotification($userId, $title, $message)
    {
        $statement = $this->db->prepare(
            'INSERT INTO notifications (user_id, titre, message) VALUES (:user_id, :titre, :message)'
        );
        $statement->execute(array(
            'user_id' => (int) $userId,
            'titre' => $title,
            'message' => $message
        ));
    }

    private function getOrganNamesByIds($organIds)
    {
        if (empty($organIds)) {
            return array();
        }
        $ids = array_values(array_unique(array_map('intval', $organIds)));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $statement = $this->db->prepare('SELECT nom FROM organes WHERE id IN (' . $placeholders . ') ORDER BY id ASC');
        $statement->execute($ids);
        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    private function getUserById($userId)
    {
        $statement = $this->usersDb->prepare('SELECT id, nom, email, role FROM users WHERE id = :id LIMIT 1');
        $statement->execute(array('id' => (int) $userId));
        return $statement->fetch();
    }

    /** Récupère les comptes depuis la base des utilisateurs sans joindre les deux bases. */
    private function getUsersByIds($ids)
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (empty($cleanIds)) {
            return array();
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $statement = $this->usersDb->prepare(
            'SELECT id, nom, email, role FROM users WHERE id IN (' . $placeholders . ')'
        );
        $statement->execute($cleanIds);
        $users = array();
        foreach ($statement->fetchAll() as $user) {
            $users[(int) $user['id']] = $user;
        }
        return $users;
    }
}
