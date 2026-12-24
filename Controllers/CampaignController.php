<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../Models/Campaign.php';
require_once __DIR__ . '/../config/database.php';

class CampaignController extends Controller
{
    public function index()
    {
        $data = array('campagnes' => Campaign::all());
        $this->render('campagnes', $data);
    }

    public function participer()
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $campagne = Campaign::findById($id);

        if (!$campagne) {
            header('Location: index.php?page=campagnes');
            exit;
        }

        $success = false;
        $error = '';
        $placesRestantes = isset($campagne['places_restantes']) ? (int)$campagne['places_restantes'] : 0;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom = trim($_POST['nom'] ?? '');
            $email = trim($_POST['email'] ?? '');

            if ($placesRestantes <= 0) {
                $error = 'Cette campagne est complète, aucune place restante.';
            } elseif ($nom === '' || $email === '') {
                $error = 'Tous les champs sont obligatoires.';
            } else {
                $db = Database::getConnexion();
                $stmt = $db->prepare("INSERT INTO participants (id_campagne, nom, email, created_at) VALUES (:id_campagne, :nom, :email, NOW())");
                if ($stmt->execute(['id_campagne' => $id, 'nom' => $nom, 'email' => $email])) {
                    $success = true;
                    $campagne = Campaign::findById($id);
                } else {
                    $error = "Erreur lors de l'inscription à la campagne.";
                }
            }
        }

        $this->render('participer', [
            'campagne' => $campagne,
            'success' => $success,
            'error' => $error
        ]);
    }

    // --- BACK-OFFICE (ADMIN) ---
    public function admin()
    {
        // S'assurer que la session est bien démarrée
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Sécurité flexible pour accepter toutes les structures de session possibles de l'admin
        $isAdmin = false;
        if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin') {
            $isAdmin = true;
        } elseif (!empty($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin') {
            $isAdmin = true;
        } elseif (!empty($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
            $isAdmin = true;
        }

        // Si l'utilisateur n'est pas admin, on le redirige vers la connexion
        if (!$isAdmin) {
            header('Location: index.php?page=connexion');
            exit;
        }

        $success = '';
        $error = '';
        $editCampagne = null;

        // 1. Suppression d'une campagne
        if (isset($_GET['delete_campagne'])) {
            $id = (int)$_GET['delete_campagne'];
            if (Campaign::deleteCampaign($id)) {
                header('Location: index.php?page=admin_campagnes&msg=deleted');
                exit;
            }
        }

        // 2. Suppression d'un participant
        if (isset($_GET['delete_participant'])) {
            $id = (int)$_GET['delete_participant'];
            if (Campaign::deleteParticipant($id)) {
                header('Location: index.php?page=admin_campagnes&msg=part_deleted');
                exit;
            }
        }

        // 3. Charger une campagne pour modification
        if (isset($_GET['edit'])) {
            $editCampagne = Campaign::findById((int)$_GET['edit']);
        }

        // 4. Traitement du formulaire (Ajout ou Modification)
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
            $jour = trim($_POST['jour'] ?? '');
            $mois = trim($_POST['mois'] ?? '');
            $titre = trim($_POST['titre'] ?? '');
            $ville = trim($_POST['ville'] ?? '');
            $capacite = isset($_POST['capacite']) && $_POST['capacite'] !== '' ? (int)$_POST['capacite'] : 50;

            if ($jour === '' || $mois === '' || $titre === '' || $ville === '') {
                $error = 'Tous les champs sont obligatoires.';
            } elseif ($capacite < 1) {
                $error = 'La capacité doit être au moins égale à 1.';
            } else {
                if ($id > 0) {
                    // Modification
                    if (Campaign::updateCampaign($id, $jour, $mois, $titre, $ville, $capacite)) {
                        header('Location: index.php?page=admin_campagnes&msg=updated');
                        exit;
                    } else {
                        $error = 'Erreur lors de la modification.';
                    }
                } else {
                    // Ajout
                    if (Campaign::addCampaign($jour, $mois, $titre, $ville, $capacite)) {
                        header('Location: index.php?page=admin_campagnes&msg=added');
                        exit;
                    } else {
                        $error = "Erreur lors de l'ajout.";
                    }
                }
            }
        }

        // Messages de confirmation après redirection
        if (isset($_GET['msg'])) {
            if ($_GET['msg'] === 'added') $success = 'Campagne ajoutée avec succès !';
            if ($_GET['msg'] === 'updated') $success = 'Campagne modifiée avec succès !';
            if ($_GET['msg'] === 'deleted') $success = 'Campagne supprimée avec succès !';
            if ($_GET['msg'] === 'part_deleted') $success = 'Participant supprimé avec succès !';
        }

        // Envoi des données à la vue Back-Office
        $this->render('admin_campagnes', [
            'campagnes' => Campaign::all(),
            'participants' => Campaign::getAllParticipants(),
            'editCampagne' => $editCampagne,
            'success' => $success,
            'error' => $error
        ]);
    }
}