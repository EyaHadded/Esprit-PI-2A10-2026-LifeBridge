<?php
/** Gestion des établissements dans le backoffice : liste, détail, vérification, suspension, suppression. */
require_once __DIR__ . '/../../../Models/Etablissement.php';
require_once __DIR__ . '/../../../Models/MembrePersonnel.php';
require_once __DIR__ . '/../../../Controllers/EtablissementService.php';
require_once __DIR__ . '/../../../Controllers/MembreService.php';
require_once __DIR__ . '/../../../Controllers/EtablissementValidator.php';
require_once __DIR__ . '/../../../Controllers/AccessController.php';

class EtablissementsController extends Controller
{
    protected $page = 'etablissements';
    protected $title = 'Établissements | LifeBridge';
    private $etabs;
    private $membres;

    public function __construct()
    {
        $this->etabs = new EtablissementService();
        $this->membres = new MembreService();
    }

    // READ : liste filtrée, paginée, avec statistiques.
    public function index()
    {
        $filters = array(
            'q' => isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '',
            'statut' => isset($_GET['statut']) && is_string($_GET['statut']) && isset(Etablissement::STATUTS[$_GET['statut']]) ? $_GET['statut'] : '',
            'type' => isset($_GET['type']) && is_string($_GET['type']) && isset(Etablissement::TYPES[$_GET['type']]) ? $_GET['type'] : '',
            'ville' => isset($_GET['ville']) && is_string($_GET['ville']) && in_array($_GET['ville'], Etablissement::VILLES, true) ? $_GET['ville'] : ''
        );

        $perPage = 10;
        $total = $this->etabs->countSearch($filters);
        $pages = max(1, (int) ceil($total / $perPage));
        $current = isset($_GET['p']) ? (int) $_GET['p'] : 1;
        $current = min(max(1, $current), $pages);

        $this->render('etablissements_list', array(
            'etablissements' => $this->etabs->search($filters, $current, $perPage),
            'filters' => $filters,
            'total' => $total,
            'pages' => $pages,
            'current' => $current,
            'statStatut' => $this->etabs->countByStatut(),
            'statVille' => $this->etabs->countByVille(5),
            'points' => $this->etabs->getPositions(),
            'csrfToken' => Csrf::token()
        ), 'etab_scripts');
    }

    // READ : détail d'un établissement (jointures : responsable, personnel, historique).
    public function show()
    {
        $etab = $this->findOrRedirect(isset($_GET['id']) ? (int) $_GET['id'] : 0);

        $this->render('etablissement_show', array(
            'etab' => $etab,
            'membres' => $this->membres->getByEtablissement($etab->getId()),
            'historique' => $this->etabs->getHistorique($etab->getId()),
            'csrfToken' => Csrf::token()
        ), 'etab_scripts');
    }

    // Vérifier un établissement en attente, ou réactiver un établissement suspendu.
    public function verify()
    {
        $this->requirePostWithCsrf();
        $etab = $this->findOrRedirect(isset($_POST['id']) ? (int) $_POST['id'] : 0);

        if ($etab->getStatut() === 'verifie') {
            setFlash('Cet établissement est déjà vérifié.', 'warning');
            $this->redirectShow($etab->getId());
        }

        // Règle métier : on ne vérifie pas un établissement sans position géographique.
        if (!$etab->hasPosition()) {
            setFlash("Vérification impossible : l'établissement n'a pas de position sur la carte.", 'danger');
            $this->redirectShow($etab->getId());
        }

        $action = $etab->getStatut() === 'suspendu' ? 'reactivation' : 'verification';
        if ($this->etabs->changeStatut($etab->getId(), 'verifie', null, (int) $_SESSION['user_id'], $action)) {
            setFlash($action === 'reactivation' ? 'Établissement réactivé.' : 'Établissement vérifié avec succès.');
        } else {
            setFlash('Erreur lors de la mise à jour du statut.', 'danger');
        }
        $this->redirectShow($etab->getId());
    }

    // Suspendre un établissement : le motif est obligatoire.
    public function suspend()
    {
        $this->requirePostWithCsrf();
        $etab = $this->findOrRedirect(isset($_POST['id']) ? (int) $_POST['id'] : 0);

        if ($etab->getStatut() === 'suspendu') {
            setFlash('Cet établissement est déjà suspendu.', 'warning');
            $this->redirectShow($etab->getId());
        }

        $motif = isset($_POST['motif']) && is_string($_POST['motif']) ? trim($_POST['motif']) : '';
        $errors = EtablissementValidator::motif($motif);
        if (!empty($errors)) {
            setFlash($errors[0], 'danger');
            $this->redirectShow($etab->getId());
        }

        if ($this->etabs->changeStatut($etab->getId(), 'suspendu', $motif, (int) $_SESSION['user_id'], 'suspension')) {
            setFlash('Établissement suspendu.');
        } else {
            setFlash('Erreur lors de la suspension.', 'danger');
        }
        $this->redirectShow($etab->getId());
    }

    // DELETE : suppression (POST + CSRF) ; le personnel et l'historique sont supprimés en cascade.
    public function delete()
    {
        $this->requirePostWithCsrf();
        $etab = $this->findOrRedirect(isset($_POST['id']) ? (int) $_POST['id'] : 0);

        if ($this->etabs->delete($etab->getId())) {
            setFlash('Établissement supprimé.');
        } else {
            setFlash('La suppression a échoué.', 'danger');
        }
        header('Location: index.php?page=etablissements');
        exit;
    }

    private function requirePostWithCsrf()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        if (!Csrf::verify(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null)) {
            setFlash('Jeton de sécurité invalide.', 'danger');
            header('Location: index.php?page=etablissements');
            exit;
        }
    }

    private function findOrRedirect($id)
    {
        $etab = $this->etabs->findById($id);
        if ($etab === null) {
            setFlash('Établissement introuvable.', 'danger');
            header('Location: index.php?page=etablissements');
            exit;
        }
        return $etab;
    }

    private function redirectShow($id)
    {
        header('Location: index.php?page=etablissements&do=show&id=' . (int) $id);
        exit;
    }
}
