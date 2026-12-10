<?php
/** Établissements (frontoffice) : liste publique des établissements vérifiés + gestion par l'agent de santé. */
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/AccessController.php';
require_once __DIR__ . '/../Models/Etablissement.php';
require_once __DIR__ . '/../Models/MembrePersonnel.php';
require_once __DIR__ . '/EtablissementService.php';
require_once __DIR__ . '/MembreService.php';
require_once __DIR__ . '/EtablissementValidator.php';

class EtablissementController extends Controller
{
    private $etabs;
    private $membres;

    public function __construct()
    {
        $this->etabs = new EtablissementService();
        $this->membres = new MembreService();
    }

    // ---------- PUBLIC : établissements vérifiés (filtre ville / type) ----------
    public function index()
    {
        $ville = isset($_GET['ville']) && is_string($_GET['ville']) && in_array($_GET['ville'], Etablissement::VILLES, true)
            ? $_GET['ville'] : '';
        $type = isset($_GET['type']) && is_string($_GET['type']) && isset(Etablissement::TYPES[$_GET['type']])
            ? $_GET['type'] : '';

        $etablissements = $this->etabs->getVerified($ville, $type);

        // Points affichés sur la carte (uniquement les établissements géolocalisés).
        $points = array();
        foreach ($etablissements as $etab) {
            if ($etab->hasPosition()) {
                $points[] = array(
                    'id' => $etab->getId(),
                    'nom' => $etab->getNom(),
                    'type' => $etab->getTypeLabel(),
                    'adresse' => $etab->getAdresse(),
                    'ville' => $etab->getVille(),
                    'lat' => $etab->getLatitude(),
                    'lng' => $etab->getLongitude()
                );
            }
        }

        $this->render('etablissements/liste', array(
            'etablissements' => $etablissements,
            'points' => $points,
            'ville' => $ville,
            'type' => $type
        ));
    }

    // ---------- AGENT : liste de mes établissements ----------
    public function mesEtablissements()
    {
        AccessController::requireRole('agent_sante');
        $list = $this->etabs->getByResponsable($this->currentUserId());

        $this->render('etablissements/mes-etablissements', array(
            'etablissements' => $list,
            'canAdd' => count($list) < Etablissement::MAX_PAR_AGENT,
            'flash' => pullFlash(),
            'csrfToken' => Csrf::token()
        ));
    }

    // ---------- AGENT : détail (statut, personnel, historique) ----------
    public function detail()
    {
        AccessController::requireRole('agent_sante');
        $etab = $this->ownedOrFail($this->getInt('id'));

        $this->render('etablissements/detail', array(
            'etab' => $etab,
            'membres' => $this->membres->getByEtablissement($etab->getId()),
            'historique' => $this->etabs->getHistorique($etab->getId()),
            'flash' => pullFlash(),
            'csrfToken' => Csrf::token()
        ));
    }

    // ---------- AGENT : créer ou modifier un établissement ----------
    public function form()
    {
        AccessController::requireRole('agent_sante');
        $id = $this->getInt('id');
        $existing = null;

        if ($id > 0) {
            $existing = $this->ownedOrFail($id);
            // Règle métier : un établissement suspendu ne peut pas être modifié par l'agent.
            if ($existing->getStatut() === 'suspendu') {
                setFlash("Un établissement suspendu ne peut pas être modifié. Contactez l'administration.", 'danger');
                AccessController::redirect('index.php?page=etablissement-detail&id=' . $id);
            }
        } elseif ($this->etabs->countByResponsable($this->currentUserId()) >= Etablissement::MAX_PAR_AGENT) {
            // Règle métier : nombre maximum d'établissements par agent.
            setFlash("Vous avez atteint le nombre maximum d'établissements (" . Etablissement::MAX_PAR_AGENT . ').', 'warning');
            AccessController::redirect('index.php?page=mes-etablissements');
        }

        $errors = array();
        $old = array('nom' => '', 'type' => '', 'numero_agrement' => '', 'adresse' => '', 'ville' => '', 'telephone' => '', 'email' => '', 'latitude' => '', 'longitude' => '');
        if ($existing !== null) {
            $old = array(
                'nom' => $existing->getNom(), 'type' => $existing->getType(),
                'numero_agrement' => $existing->getNumeroAgrement(), 'adresse' => $existing->getAdresse(),
                'ville' => $existing->getVille(), 'telephone' => $existing->getTelephone(),
                'email' => $existing->getEmail(),
                'latitude' => $existing->hasPosition() ? (string) $existing->getLatitude() : '',
                'longitude' => $existing->hasPosition() ? (string) $existing->getLongitude() : ''
            );
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = EtablissementValidator::cleanEtablissement($_POST);

            if (!Csrf::verify(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null)) {
                $errors[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
            } else {
                $errors = EtablissementValidator::etablissement($old);
                if (empty($errors) && $this->etabs->agrementExists($old['numero_agrement'], $id)) {
                    $errors[] = "Ce numéro d'agrément est déjà enregistré.";
                }
                if (empty($errors)) {
                    $this->save($existing, $old); // redirige en cas de succès
                    $errors[] = "L'enregistrement a échoué. Veuillez réessayer.";
                }
            }
        }

        $this->render('etablissements/form', array(
            'existing' => $existing,
            'errors' => $errors,
            'old' => $old,
            'csrfToken' => Csrf::token()
        ));
    }

    // ---------- AGENT : supprimer un établissement (POST + CSRF) ----------
    public function delete()
    {
        AccessController::requireRole('agent_sante');
        $this->requirePostWithCsrf();

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $etab = $this->ownedOrFail($id);

        // Règle métier : un établissement vérifié ne peut pas être supprimé par l'agent.
        if ($etab->getStatut() === 'verifie') {
            setFlash("Un établissement vérifié ne peut pas être supprimé. Contactez l'administration.", 'danger');
            AccessController::redirect('index.php?page=etablissement-detail&id=' . $id);
        }

        if ($this->etabs->delete($id)) {
            setFlash('Établissement supprimé.');
        } else {
            setFlash('La suppression a échoué.', 'danger');
        }
        AccessController::redirect('index.php?page=mes-etablissements');
    }

    // ---------- AGENT : ajouter ou modifier un membre du personnel ----------
    public function membreForm()
    {
        AccessController::requireRole('agent_sante');
        $membreId = $this->getInt('id');
        $existing = null;

        if ($membreId > 0) {
            $existing = $this->membres->findById($membreId);
            if ($existing === null) {
                setFlash('Membre introuvable.', 'danger');
                AccessController::redirect('index.php?page=mes-etablissements');
            }
            $etab = $this->ownedOrFail($existing->getEtablissementId());
        } else {
            $etab = $this->ownedOrFail($this->getInt('etab'));
        }
        $detailUrl = 'index.php?page=etablissement-detail&id=' . $etab->getId();

        // Règle métier : pas de modification du personnel d'un établissement suspendu.
        if ($etab->getStatut() === 'suspendu') {
            setFlash("Établissement suspendu : son personnel ne peut pas être modifié.", 'danger');
            AccessController::redirect($detailUrl);
        }
        // Règle métier : 20 membres maximum par établissement.
        if ($existing === null && $this->membres->countByEtablissement($etab->getId()) >= MembrePersonnel::MAX_PAR_ETABLISSEMENT) {
            setFlash('Nombre maximum de membres atteint (' . MembrePersonnel::MAX_PAR_ETABLISSEMENT . ').', 'warning');
            AccessController::redirect($detailUrl);
        }

        $errors = array();
        $old = array('nom' => '', 'prenom' => '', 'fonction' => '', 'email' => '', 'telephone' => '');
        if ($existing !== null) {
            $old = array(
                'nom' => $existing->getNom(), 'prenom' => $existing->getPrenom(),
                'fonction' => $existing->getFonction(), 'email' => $existing->getEmail(),
                'telephone' => $existing->getTelephone()
            );
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = EtablissementValidator::cleanMembre($_POST);

            if (!Csrf::verify(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null)) {
                $errors[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
            } else {
                $errors = EtablissementValidator::membre($old);
                if (empty($errors) && $this->membres->emailExists($etab->getId(), $old['email'], $membreId)) {
                    $errors[] = 'Un membre avec cette adresse e-mail existe déjà dans cet établissement.';
                }
                if (empty($errors)) {
                    $membre = $existing !== null ? $existing : new MembrePersonnel();
                    $membre->setEtablissementId($etab->getId());
                    $membre->setNom($old['nom']);
                    $membre->setPrenom($old['prenom']);
                    $membre->setFonction($old['fonction']);
                    $membre->setEmail($old['email']);
                    $membre->setTelephone($old['telephone']);

                    $ok = $existing !== null ? $this->membres->update($membre) : $this->membres->insert($membre);
                    if ($ok) {
                        setFlash($existing !== null ? 'Membre modifié avec succès.' : 'Membre ajouté avec succès.');
                        AccessController::redirect($detailUrl);
                    }
                    $errors[] = "L'enregistrement a échoué. Veuillez réessayer.";
                }
            }
        }

        $this->render('etablissements/membre-form', array(
            'etab' => $etab,
            'existing' => $existing,
            'errors' => $errors,
            'old' => $old,
            'csrfToken' => Csrf::token()
        ));
    }

    // ---------- AGENT : retirer un membre (POST + CSRF) ----------
    public function membreDelete()
    {
        AccessController::requireRole('agent_sante');
        $this->requirePostWithCsrf();

        $membre = $this->membres->findById(isset($_POST['id']) ? (int) $_POST['id'] : 0);
        if ($membre === null) {
            setFlash('Membre introuvable.', 'danger');
            AccessController::redirect('index.php?page=mes-etablissements');
        }

        $etab = $this->ownedOrFail($membre->getEtablissementId());
        $detailUrl = 'index.php?page=etablissement-detail&id=' . $etab->getId();

        if ($etab->getStatut() === 'suspendu') {
            setFlash("Établissement suspendu : son personnel ne peut pas être modifié.", 'danger');
            AccessController::redirect($detailUrl);
        }

        if ($this->membres->delete($membre->getId())) {
            setFlash('Membre retiré.');
        } else {
            setFlash('La suppression a échoué.', 'danger');
        }
        AccessController::redirect($detailUrl);
    }

    // ---------- Méthodes privées ----------
    private function currentUserId()
    {
        return (int) $_SESSION['user_id'];
    }

    private function getInt($key)
    {
        return isset($_GET[$key]) ? (int) $_GET[$key] : 0;
    }

    private function requirePostWithCsrf()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        if (!Csrf::verify(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null)) {
            http_response_code(403);
            exit('Jeton de sécurité invalide.');
        }
    }

    // Règle métier : un agent ne peut agir que sur SES établissements (contrôle côté serveur).
    private function ownedOrFail($id)
    {
        $etab = $this->etabs->findById($id);
        if ($etab === null) {
            setFlash('Établissement introuvable.', 'danger');
            AccessController::redirect('index.php?page=mes-etablissements');
        }
        if ($etab->getResponsableId() !== $this->currentUserId()) {
            http_response_code(403);
            die("Accès refusé : cet établissement ne vous appartient pas.");
        }
        return $etab;
    }

    private function save($existing, $data)
    {
        $etab = $existing !== null ? $existing : new Etablissement();

        // Règle avancée : modifier le nom, l'agrément ou le type d'un établissement vérifié
        // le renvoie en « en attente » (nouvelle vérification par l'administration).
        $sensitive = false;
        if ($existing !== null && $existing->getStatut() === 'verifie') {
            $sensitive = $existing->getNom() !== $data['nom']
                || $existing->getNumeroAgrement() !== $data['numero_agrement']
                || $existing->getType() !== $data['type'];
        }

        $etab->setNom($data['nom']);
        $etab->setType($data['type']);
        $etab->setNumeroAgrement($data['numero_agrement']);
        $etab->setAdresse($data['adresse']);
        $etab->setVille($data['ville']);
        $etab->setTelephone($data['telephone']);
        $etab->setEmail($data['email']);
        $etab->setLatitude(round((float) $data['latitude'], 6));
        $etab->setLongitude(round((float) $data['longitude'], 6));

        if ($existing === null) {
            $etab->setResponsableId($this->currentUserId());
            $newId = $this->etabs->insert($etab);
            if ($newId > 0) {
                setFlash("Établissement enregistré. Il sera visible publiquement après vérification par l'administration.");
                AccessController::redirect('index.php?page=etablissement-detail&id=' . $newId);
            }
            return;
        }

        if ($this->etabs->update($etab, $sensitive, $this->currentUserId())) {
            if ($sensitive) {
                setFlash("Modifications enregistrées. Le nom, l'agrément ou le type ont changé : une nouvelle vérification est nécessaire.", 'warning');
            } else {
                setFlash('Établissement modifié avec succès.');
            }
            AccessController::redirect('index.php?page=etablissement-detail&id=' . $etab->getId());
        }
    }
}
