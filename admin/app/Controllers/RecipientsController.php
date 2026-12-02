<?php
require_once __DIR__ . '/../Models/Model.php';
class RecipientsController extends Controller {
    protected $page  = 'receveurs';
    protected $title = 'Receveurs | LifeBridge';
    public function index(): void {
        $this->render('table', [
            'heading' => 'Receveurs',
            'columns' => ['Nom','Email','Date','Statut'],
            'rows'    => Model::users(),
        ]);
    }
}
