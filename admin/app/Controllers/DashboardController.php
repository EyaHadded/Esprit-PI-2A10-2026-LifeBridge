<?php
/** Tableau de bord du backoffice. */
require_once __DIR__ . '/../../../Controllers/UserService.php';
require_once __DIR__ . '/../../../Controllers/OrganDonationService.php';
require_once __DIR__ . '/../../../Controllers/AccessController.php';

class DashboardController extends Controller
{
    protected $page = 'dashboard';
    protected $title = 'Tableau de bord | LifeBridge';

    public function index()
    {
        $service = new UserService();
        $organService = new OrganDonationService();
        $roles = array();

        foreach (AccessController::$LABELS as $role => $label) {
            $roles[$label] = $service->countByRole($role);
        }

        $latestUsers = $service->getLatest(5);
        $latest = array();
        foreach ($latestUsers as $user) {
            $date = strtotime($user->getCreatedAt());
            $latest[] = array(
                $user->getNom(),
                $user->getEmail(),
                $date ? date('d/m/Y', $date) : '',
                isset(AccessController::$LABELS[$user->getRole()]) ? AccessController::$LABELS[$user->getRole()] : $user->getRole()
            );
        }

        $organOverview = $organService->getAdminOverview();
        $this->render('dashboard', array(
            'stats' => array(
                'sang' => 12580,
                'organes' => $organOverview['declarations']['total'],
                'users' => $service->countAll(),
                'campagnes' => 8
            ),
            'roles' => $roles,
            'users' => $latest,
            'organOverview' => $organOverview,
            'organActivity' => $organService->getRecentActivityForAdmin(6)
        ), 'dashboard_scripts');
    }
}
