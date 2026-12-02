<?php
/** Espaces réservés au Citoyen et à l'Agent de santé. */
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../Models/User.php';
require_once __DIR__ . '/UserService.php';
require_once __DIR__ . '/AccessController.php';
require_once __DIR__ . '/Validator.php';
require_once __DIR__ . '/OrganDonationService.php';

class EspaceController extends Controller
{
    public function citoyen()
    {
        AccessController::requireRole('citoyen');
        $user = $this->currentUser();
        $organService = new OrganDonationService();
        $this->render('espace-citoyen', array(
            'user' => $user,
            'declaration' => $organService->getDeclarationForUser($user->getId()),
            'notifications' => $organService->getNotifications($user->getId(), 5)
        ));
    }

    public function sante()
    {
        AccessController::requireRole('agent_sante');
        $user = $this->currentUser();
        $organService = new OrganDonationService();
        $organs = $organService->getOrgans();
        $governorates = array(
            'Tunis', 'Ariana', 'Ben Arous', 'Manouba', 'Nabeul', 'Zaghouan',
            'Bizerte', 'Béja', 'Jendouba', 'Le Kef', 'Siliana', 'Sousse',
            'Monastir', 'Mahdia', 'Sfax', 'Kairouan', 'Kasserine', 'Sidi Bouzid',
            'Gabès', 'Médenine', 'Tataouine', 'Gafsa', 'Tozeur', 'Kébili'
        );

        $filters = array(
            'organe_id' => isset($_GET['organe_id']) ? (int) $_GET['organe_id'] : 0,
            'gouvernorat' => isset($_GET['gouvernorat']) && is_string($_GET['gouvernorat']) ? trim($_GET['gouvernorat']) : '',
            'delegation' => isset($_GET['delegation']) && is_string($_GET['delegation']) ? trim($_GET['delegation']) : ''
        );
        if (!in_array($filters['gouvernorat'], $governorates, true)) {
            $filters['gouvernorat'] = '';
        }

        $this->render('espace-sante', array(
            'user' => $user,
            'organs' => $organs,
            'governorates' => $governorates,
            'filters' => $filters,
            'declarations' => $organService->searchActiveDeclarations($filters),
            'requests' => $organService->getRequestsForAgent($user->getId()),
            'notifications' => $organService->getNotifications($user->getId(), 5),
            'csrfToken' => Csrf::token()
        ));
    }

    /** Profil personnel : modification ou suppression du compte connecté. */
    public function profil()
    {
        AccessController::requireAuth();

        $role = isset($_SESSION['role']) ? $_SESSION['role'] : '';
        if ($role !== 'citoyen' && $role !== 'agent_sante') {
            http_response_code(403);
            die("Accès refusé : cette page est réservée aux citoyens et aux agents de santé.");
        }

        $users = new UserService();
        $user = $this->currentUser();
        $errors = array();
        $updated = isset($_GET['updated']) && $_GET['updated'] === '1';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null;

            if (!Csrf::verify($token)) {
                $errors[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
            } else {
                $action = isset($_POST['profile_action']) ? $_POST['profile_action'] : '';

                if ($action === 'update') {
                    $errors = Validator::user($_POST, false);
                    $nom = isset($_POST['nom']) && is_string($_POST['nom']) ? trim($_POST['nom']) : '';
                    $email = isset($_POST['email']) && is_string($_POST['email']) ? trim($_POST['email']) : '';
                    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

                    if ($email !== '' && $users->emailExists($email, $user->getId())) {
                        $errors[] = 'Cette adresse e-mail est déjà utilisée par un autre compte.';
                    }

                    if (empty($errors)) {
                        $passwordHash = null;
                        if ($password !== '') {
                            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                        }

                        if ($users->updateProfile($user->getId(), $nom, $email, $passwordHash)) {
                            $_SESSION['nom'] = $nom;
                            AccessController::redirect('index.php?page=profil&updated=1');
                        }
                        $errors[] = 'La modification du profil a échoué. Veuillez réessayer.';
                    }
                } elseif ($action === 'delete') {
                    $currentPassword = isset($_POST['current_password']) && is_string($_POST['current_password'])
                        ? $_POST['current_password'] : '';

                    if ($currentPassword === '') {
                        $errors[] = 'Saisissez votre mot de passe pour confirmer la suppression.';
                    } elseif (!password_verify($currentPassword, $user->getPassword())) {
                        $errors[] = 'Le mot de passe saisi est incorrect.';
                    } elseif ($users->delete($user->getId())) {
                        destroySession();
                        AccessController::redirect('index.php?page=home&account_deleted=1');
                    } else {
                        $errors[] = 'La suppression du compte a échoué. Veuillez réessayer.';
                    }
                } else {
                    $errors[] = 'Action inconnue.';
                }
            }

            // Recharge le compte et conserve les valeurs saisies en cas d'erreur.
            $user = $users->findById((int) $_SESSION['user_id']);
            if ($user !== null && isset($_POST['profile_action']) && $_POST['profile_action'] === 'update') {
                if (isset($_POST['nom']) && is_string($_POST['nom'])) {
                    $user->setNom(trim($_POST['nom']));
                }
                if (isset($_POST['email']) && is_string($_POST['email'])) {
                    $user->setEmail(trim($_POST['email']));
                }
            }
        }

        $this->render('profil', array(
            'user' => $user,
            'errors' => $errors,
            'updated' => $updated,
            'csrfToken' => Csrf::token(),
            'roleLabel' => AccessController::$LABELS[$role]
        ));
    }

    private function currentUser()
    {
        $user = (new UserService())->findById((int) $_SESSION['user_id']);
        if ($user === null) {
            destroySession();
            AccessController::redirect('index.php?page=connexion');
        }
        return $user;
    }
}
