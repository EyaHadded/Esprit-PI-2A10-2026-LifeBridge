<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/OrganDonationService.php';
require_once __DIR__ . '/AccessController.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/session.php';

class RequestController extends Controller
{
    public function index()
    {
        AccessController::requireAuth();
        $role = isset($_SESSION['role']) ? $_SESSION['role'] : '';
        $service = new OrganDonationService();
        $userId = (int) $_SESSION['user_id'];

        if ($role !== 'citoyen' && $role !== 'agent_sante') {
            http_response_code(403);
            die('Accès refusé.');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : null;
            if (!Csrf::verify($token)) {
                setFlash('Jeton de sécurité invalide. Veuillez réessayer.', 'danger');
                AccessController::redirect('index.php?page=demandes');
            }

            $action = isset($_POST['request_action']) ? $_POST['request_action'] : '';
            try {
                if ($role === 'agent_sante' && $action === 'create') {
                    $declarationId = isset($_POST['declaration_id']) ? (int) $_POST['declaration_id'] : 0;
                    $message = isset($_POST['message']) && is_string($_POST['message'])
                        ? trim($_POST['message']) : '';
                    $legalFrameConfirmed = isset($_POST['cadre_legal_verification'])
                        && $_POST['cadre_legal_verification'] === '1';
                    if (!$legalFrameConfirmed) {
                        setFlash('Confirmez que le cadre familial, médical et légal sera vérifié avant toute suite.', 'danger');
                    } elseif ($message === '') {
                        $message = 'Je souhaite vous contacter afin de vous présenter les prochaines étapes d’information et d’évaluation médicale.';
                    }
                    if ($legalFrameConfirmed && strlen($message) > 500) {
                        setFlash('Le message ne doit pas dépasser 500 caractères.', 'danger');
                    } elseif ($legalFrameConfirmed) {
                        $service->createContactRequest($declarationId, $userId, $message);
                        setFlash('La demande de prise de contact a été envoyée.', 'success');
                    }
                } elseif ($role === 'agent_sante' && $action === 'cancel') {
                    $requestId = isset($_POST['request_id']) ? (int) $_POST['request_id'] : 0;
                    $success = $service->cancelContactRequest($requestId, $userId);
                    setFlash($success ? 'La demande a été annulée.' : 'Cette demande ne peut plus être annulée.', $success ? 'success' : 'warning');
                } elseif ($role === 'citoyen' && $action === 'respond') {
                    $requestId = isset($_POST['request_id']) ? (int) $_POST['request_id'] : 0;
                    $response = isset($_POST['response']) ? $_POST['response'] : '';
                    $newStatus = $response === 'accept' ? 'acceptee' : ($response === 'refuse' ? 'refusee' : '');
                    $success = $service->respondToRequest($requestId, $userId, $newStatus);
                    setFlash($success ? 'Votre réponse a été enregistrée.' : 'Cette demande n’est plus disponible.', $success ? 'success' : 'warning');
                } else {
                    setFlash('Action non autorisée.', 'danger');
                }
            } catch (PDOException $e) {
                error_log($e->getMessage());
                setFlash('Une erreur technique est survenue. Veuillez réessayer.', 'danger');
            } catch (RuntimeException $e) {
                setFlash($e->getMessage(), 'warning');
            } catch (Exception $e) {
                error_log($e->getMessage());
                setFlash('Une erreur est survenue. Veuillez réessayer.', 'danger');
            }

            AccessController::redirect('index.php?page=demandes');
        }

        $requests = $role === 'citoyen'
            ? $service->getRequestsForCitizen($userId)
            : $service->getRequestsForAgent($userId);

        $this->render('demandes', array(
            'role' => $role,
            'requests' => $requests,
            'csrfToken' => Csrf::token()
        ));
    }
}
