<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/OrganDonationService.php';
require_once __DIR__ . '/AccessController.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/session.php';

class OrganController extends Controller
{
    private $governorates = array(
        'Tunis', 'Ariana', 'Ben Arous', 'Manouba', 'Nabeul', 'Zaghouan',
        'Bizerte', 'Béja', 'Jendouba', 'Le Kef', 'Siliana', 'Sousse',
        'Monastir', 'Mahdia', 'Sfax', 'Kairouan', 'Kasserine', 'Sidi Bouzid',
        'Gabès', 'Médenine', 'Tataouine', 'Gafsa', 'Tozeur', 'Kébili'
    );

    public function index()
    {
        $service = new OrganDonationService();
        $organs = $service->getOrgans();
        $isCitizen = !empty($_SESSION['user_id'])
            && isset($_SESSION['role'])
            && $_SESSION['role'] === 'citoyen';

        $declaration = null;
        if ($isCitizen) {
            $declaration = $service->getDeclarationForUser((int) $_SESSION['user_id']);
        }

        $errors = array();
        $formValues = array(
            'organ_ids' => $declaration ? array_map('intval', array_column($declaration['organes'], 'id')) : array(),
            'gouvernorat' => $declaration ? $declaration['gouvernorat'] : '',
            'delegation' => $declaration ? $declaration['delegation'] : ''
        );

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            AccessController::requireRole('citoyen');
            $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null;

            if (!Csrf::verify($token)) {
                $errors[] = 'Jeton de sécurité invalide. Veuillez réessayer.';
            } else {
                $action = isset($_POST['organ_action']) ? $_POST['organ_action'] : 'save';

                if ($action === 'withdraw') {
                    if ($service->withdrawDeclaration((int) $_SESSION['user_id'])) {
                        setFlash('Votre déclaration a été retirée. Les demandes en attente ont été annulées.', 'success');
                    } else {
                        setFlash('Aucune déclaration active à retirer.', 'info');
                    }
                    AccessController::redirect('index.php?page=don-organes');
                }

                $organIds = isset($_POST['organ_ids']) && is_array($_POST['organ_ids'])
                    ? array_values(array_unique(array_map('intval', $_POST['organ_ids']))) : array();
                $governorate = isset($_POST['gouvernorat']) && is_string($_POST['gouvernorat'])
                    ? trim($_POST['gouvernorat']) : '';
                $delegation = isset($_POST['delegation']) && is_string($_POST['delegation'])
                    ? trim($_POST['delegation']) : '';
                $adultConfirmed = isset($_POST['majeur_confirme']) && $_POST['majeur_confirme'] === '1';
                $informationConfirmed = isset($_POST['information_confirmee']) && $_POST['information_confirmee'] === '1';

                $formValues = array(
                    'organ_ids' => $organIds,
                    'gouvernorat' => $governorate,
                    'delegation' => $delegation
                );

                $allowedIds = array_map('intval', array_column($organs, 'id'));
                if (empty($organIds)) {
                    $errors[] = 'Sélectionnez au moins un type de don pour lequel vous souhaitez être contacté(e).';
                } elseif (count(array_diff($organIds, $allowedIds)) > 0) {
                    $errors[] = 'La sélection contient un type de don invalide.';
                }

                if (!in_array($governorate, $this->governorates, true)) {
                    $errors[] = 'Sélectionnez un gouvernorat valide.';
                }
                if (strlen($delegation) > 100) {
                    $errors[] = 'Le nom de la délégation ne doit pas dépasser 100 caractères.';
                }
                if (!$adultConfirmed) {
                    $errors[] = 'Vous devez confirmer être majeur(e) pour envoyer cette déclaration.';
                }
                if (!$informationConfirmed) {
                    $errors[] = 'Veuillez confirmer avoir lu les informations sur le don vivant et ses procédures.';
                }

                if (empty($errors)) {
                    try {
                        $service->saveDeclaration((int) $_SESSION['user_id'], $organIds, $governorate, $delegation);
                        setFlash('Votre déclaration d’intérêt pour le don vivant a été enregistrée.', 'success');
                        AccessController::redirect('index.php?page=don-organes');
                    } catch (Exception $e) {
                        error_log($e->getMessage());
                        $errors[] = 'Impossible d’enregistrer votre déclaration pour le moment. Vérifiez la base de données et réessayez.';
                    }
                }
            }
        }

        $this->render('don-organes', array(
            'organs' => $organs,
            'declaration' => $declaration,
            'isCitizen' => $isCitizen,
            'errors' => $errors,
            'formValues' => $formValues,
            'governorates' => $this->governorates,
            'csrfToken' => Csrf::token()
        ));
    }
}
