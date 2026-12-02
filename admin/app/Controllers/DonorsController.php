<?php
require_once __DIR__ . '/../Models/Model.php';
class DonorsController extends Controller {
    protected $page  = 'donneurs';
    protected $title = 'Donneurs | LifeBridge';
    public function index(): void {
        $this->render('table', [
            'heading' => 'Donneurs',
            'columns' => ['Nom','Email','Date','Statut'],
            'rows'    => Model::users(),
        ]);
    }
}
