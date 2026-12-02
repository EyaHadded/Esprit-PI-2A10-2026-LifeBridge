<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../../Controllers/OrganDonationService.php';

class OrganDonationsController extends Controller
{
    protected $page = 'dons-organes';
    protected $title = "Suivi des dons d'organes vivants | LifeBridge";

    public function index(): void
    {
        $service = new OrganDonationService();
        $declarationFilters = array(
            'statut' => isset($_GET['declaration_statut']) && is_string($_GET['declaration_statut']) ? $_GET['declaration_statut'] : '',
            'gouvernorat' => isset($_GET['declaration_gouvernorat']) && is_string($_GET['declaration_gouvernorat']) ? trim($_GET['declaration_gouvernorat']) : ''
        );
        $requestFilters = array(
            'statut' => isset($_GET['demande_statut']) && is_string($_GET['demande_statut']) ? $_GET['demande_statut'] : '',
            'gouvernorat' => isset($_GET['demande_gouvernorat']) && is_string($_GET['demande_gouvernorat']) ? trim($_GET['demande_gouvernorat']) : ''
        );

        $this->render('organ_donations', array(
            'overview' => $service->getAdminOverview(),
            'declarations' => $service->getAllDeclarationsForAdmin($declarationFilters),
            'requests' => $service->getAllRequestsForAdmin($requestFilters),
            'activity' => $service->getRecentActivityForAdmin(100),
            'governorates' => $service->getGovernoratesForAdmin(),
            'declarationFilters' => $declarationFilters,
            'requestFilters' => $requestFilters
        ));
    }
}
