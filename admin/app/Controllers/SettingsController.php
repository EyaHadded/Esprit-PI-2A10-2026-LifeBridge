<?php
class SettingsController extends Controller {
    protected $page  = 'parametres';
    protected $title = 'Paramètres | LifeBridge';
    public function index(): void { $this->render('settings'); }
}
