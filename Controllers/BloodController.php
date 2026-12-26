<?php
require_once __DIR__ . '/Controller.php';
if (!class_exists('AccessController', false)) {
    require_once __DIR__ . '/AccessController.php';
}
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';

class BloodController extends Controller
{
    private $groupes = array('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-');

    private $gouvernoratsTunisie = array(
        'Tunis', 'Ariana', 'Ben Arous', 'Manouba', 'Bizerte', 'Nabeul',
        'Zaghouan', 'Béja', 'Jendouba', 'Le Kef', 'Siliana', 'Sousse',
        'Monastir', 'Mahdia', 'Sfax', 'Kairouan', 'Kasserine', 'Sidi Bouzid',
        'Gabès', 'Médenine', 'Tataouine', 'Gafsa', 'Tozeur', 'Kébili',
    );

    public function index()
    {
        $isAuth = AccessController::isAuthenticated();
        $userId = $isAuth && isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
        $role = isset($_SESSION['role']) ? (string) $_SESSION['role'] : '';
        $isAgentSante = $isAuth && $role === 'agent_sante';

        $db = Database::getConnexion();

        $donorProfile = array(
            'groupe_sanguin' => '',
            'zone' => '',
            'disponible' => 1,
        );

        if ($isAuth && !$isAgentSante && $userId > 0) {
            $donorProfile = $this->findDonorByUserId($db, $userId);
        }

        $errors = array();
        $searchErrors = array();
        $saved = isset($_GET['saved']) && $_GET['saved'] === '1';

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['donor_form'])) {
            if (!$isAuth || $userId <= 0) {
                AccessController::redirect('index.php?page=connexion');
            }

            if ($isAgentSante) {
                AccessController::redirect('index.php?page=don-sang');
            }

            if (!Csrf::verify(isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null)) {
                $errors[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
            } else {
                $groupe = isset($_POST['groupe_sanguin']) ? trim((string) $_POST['groupe_sanguin']) : '';
                $rawZone = isset($_POST['zone']) ? trim((string) $_POST['zone']) : '';
                $disponible = isset($_POST['disponible']) && $_POST['disponible'] === '1' ? 1 : 0;

                if (!in_array($groupe, $this->groupes, true)) {
                    $errors[] = 'Veuillez sélectionner un groupe sanguin valide.';
                }

                $matchedGov = $this->matchGovernorate($rawZone);
                if ($matchedGov === null) {
                    $errors[] = 'Erreur : veuillez saisir un gouvernorat valide parmi les 24 gouvernorats de Tunisie.';
                }

                if (empty($errors) && $matchedGov !== null) {
                    $this->saveDonor($db, $userId, $groupe, $matchedGov, $disponible);
                    $_SESSION['donor_profile'] = array(
                        'groupe_sanguin' => $groupe,
                        'zone' => $matchedGov,
                        'disponible' => $disponible,
                    );
                    setFlash('Vos informations de donneur ont été enregistrées.');
                    AccessController::redirect('index.php?page=don-sang&saved=1');
                }

                $donorProfile = array(
                    'groupe_sanguin' => $groupe,
                    'zone' => $rawZone,
                    'disponible' => $disponible,
                );
            }
        }

        $hasSearched = $isAgentSante && isset($_GET['rechercher']);
        $rawZoneFilter = isset($_GET['zone']) ? trim((string) $_GET['zone']) : '';

        $filters = array(
            'groupe_sanguin' => isset($_GET['groupe_sanguin']) ? trim((string) $_GET['groupe_sanguin']) : '',
            'zone' => $rawZoneFilter,
            'disponible' => isset($_GET['disponible']) && $_GET['disponible'] !== '' ? (string) $_GET['disponible'] : '',
        );

        $effectiveZone = '';
        if ($hasSearched && $rawZoneFilter !== '') {
            $matchedFilterGov = $this->matchGovernorate($rawZoneFilter);
            if ($matchedFilterGov === null) {
                $searchErrors[] = 'Erreur : veuillez saisir un gouvernorat valide parmi les 24 gouvernorats de Tunisie.';
            } else {
                $effectiveZone = $matchedFilterGov;
                $filters['zone'] = $matchedFilterGov;
            }
        }

        if ($hasSearched && empty($searchErrors) && $userId > 0) {
            $this->saveSearch($db, $userId, $filters['groupe_sanguin'], $effectiveZone);
        }

        $volunteers = ($hasSearched && empty($searchErrors))
            ? $this->searchVolunteers($db, $filters, $effectiveZone)
            : array();

        $this->render('don-sang', array(
            'groupes' => $this->groupes,
            'gouvernoratsTunisie' => $this->gouvernoratsTunisie,
            'isAuth' => $isAuth,
            'isAgentSante' => $isAgentSante,
            'donorProfile' => $donorProfile,
            'filters' => $filters,
            'hasSearched' => $hasSearched,
            'volunteers' => $volunteers,
            'errors' => $errors,
            'searchErrors' => $searchErrors,
            'saved' => $saved,
            'csrfToken' => Csrf::token(),
        ));
    }

    // Enregistre la dernière recherche de l'agent de santé.
    private function saveSearch(PDO $db, int $userId, string $groupe, string $zone): void
    {
        if (!in_array($groupe, $this->groupes, true)) {
            $groupe = '';
        }
        if ($groupe === '' && $zone === '') {
            return;
        }

        $stmt = $db->prepare(
            'UPDATE users SET groupe_sanguin = :groupe, gouvernorat = :gouv WHERE id = :id'
        );
        $stmt->execute(array(
            'groupe' => $groupe !== '' ? $groupe : null,
            'gouv' => $zone !== '' ? $zone : null,
            'id' => $userId,
        ));
    }

    private function matchGovernorate(string $input): ?string
    {
        $needle = $this->normalizeText($input);
        if ($needle === '') {
            return null;
        }

        foreach ($this->gouvernoratsTunisie as $gov) {
            if ($this->normalizeText($gov) === $needle) {
                return $gov;
            }
        }

        return null;
    }

    private function normalizeText(string $value): string
    {
        $lower = mb_strtolower(trim($value), 'UTF-8');
        $transliterated = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $lower);
        $clean = $transliterated !== false ? $transliterated : $lower;
        $clean = preg_replace('/[^a-z0-9\s]+/', ' ', $clean);
        $clean = preg_replace('/\s+/', ' ', (string) $clean);
        return trim((string) $clean);
    }

    private function searchVolunteers(PDO $db, array $filters, string $effectiveZone): array
    {
        $sql = 'SELECT d.user_id, d.groupe_sanguin, d.zone, d.disponible, u.username, u.email
                FROM dons d
                INNER JOIN users u ON u.id = d.user_id
                WHERE 1=1';
        $params = array();

        if ($filters['groupe_sanguin'] !== '' && in_array($filters['groupe_sanguin'], $this->groupes, true)) {
            $sql .= ' AND d.groupe_sanguin = :groupe_sanguin';
            $params['groupe_sanguin'] = $filters['groupe_sanguin'];
        }

        if ($effectiveZone !== '') {
            $sql .= ' AND d.zone = :zone';
            $params['zone'] = $effectiveZone;
        }

        if ($filters['disponible'] === '1' || $filters['disponible'] === '0') {
            $sql .= ' AND d.disponible = :disponible';
            $params['disponible'] = (int) $filters['disponible'];
        }

        $sql .= ' ORDER BY d.disponible DESC, d.updated_at DESC';

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function findDonorByUserId(PDO $db, int $userId): array
    {
        $stmt = $db->prepare(
            'SELECT groupe_sanguin, zone, disponible FROM dons WHERE user_id = :user_id LIMIT 1'
        );
        $stmt->execute(array('user_id' => $userId));
        $row = $stmt->fetch();

        if ($row) {
            return array(
                'groupe_sanguin' => (string) $row['groupe_sanguin'],
                'zone' => (string) $row['zone'],
                'disponible' => (int) $row['disponible'],
            );
        }

        return array(
            'groupe_sanguin' => '',
            'zone' => '',
            'disponible' => 1,
        );
    }

    private function saveDonor(PDO $db, int $userId, string $groupe, string $zone, int $disponible): void
    {
        $stmt = $db->prepare(
            'INSERT INTO dons (user_id, groupe_sanguin, zone, disponible)
             VALUES (:user_id, :groupe_sanguin, :zone, :disponible)
             ON DUPLICATE KEY UPDATE
               groupe_sanguin = VALUES(groupe_sanguin),
               zone = VALUES(zone),
               disponible = VALUES(disponible)'
        );
        $stmt->execute(array(
            'user_id' => $userId,
            'groupe_sanguin' => $groupe,
            'zone' => $zone,
            'disponible' => $disponible,
        ));

        $dispoEnum = $disponible === 1 ? 'Disponible' : 'Indisponible';
        $updateUser = $db->prepare(
            'UPDATE users
             SET intention_don = 1, groupe_sanguin = :groupe_sanguin, disponibilite = :disponibilite
             WHERE id = :id'
        );
        $updateUser->execute(array(
            'groupe_sanguin' => $groupe,
            'disponibilite' => $dispoEnum,
            'id' => $userId,
        ));
    }
}