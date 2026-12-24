<?php
require_once __DIR__ . '/../config/database.php';

class Campaign
{
    public static function all()
    {
        $db = Database::getConnexion();
        $sql = "SELECT c.*,
                       COUNT(p.id) AS nb_inscrits
                FROM campagnes c
                LEFT JOIN participants p ON p.id_campagne = c.id
                GROUP BY c.id
                ORDER BY c.id DESC";
        $stmt = $db->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $campagnes = [];
        foreach ($rows as $row) {
            $capacite = isset($row['capacite']) ? (int)$row['capacite'] : 50;
            $nbInscrits = isset($row['nb_inscrits']) ? (int)$row['nb_inscrits'] : 0;
            $placesRestantes = max(0, $capacite - $nbInscrits);

            $campagnes[] = [
                'id' => $row['id'],
                'jour' => $row['jour'] ?? '01',
                'mois' => $row['mois'] ?? 'Jan.',
                'titre' => $row['titre'],
                'ville' => $row['ville'],
                'capacite' => $capacite,
                'nb_inscrits' => $nbInscrits,
                'places_restantes' => $placesRestantes
            ];
        }
        return $campagnes;
    }

    public static function findById($id)
    {
        $db = Database::getConnexion();
        $sql = "SELECT c.*,
                       COUNT(p.id) AS nb_inscrits
                FROM campagnes c
                LEFT JOIN participants p ON p.id_campagne = c.id
                WHERE c.id = :id
                GROUP BY c.id
                LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return false;
        }

        $capacite = isset($row['capacite']) ? (int)$row['capacite'] : 50;
        $nbInscrits = isset($row['nb_inscrits']) ? (int)$row['nb_inscrits'] : 0;
        $row['capacite'] = $capacite;
        $row['nb_inscrits'] = $nbInscrits;
        $row['places_restantes'] = max(0, $capacite - $nbInscrits);

        return $row;
    }

    // --- METHODES BACK-OFFICE (ADMIN) ---

    // 1. Ajouter une campagne
    public static function addCampaign($jour, $mois, $titre, $ville, $capacite = 50)
    {
        $db = Database::getConnexion();
        $sql = "INSERT INTO campagnes (jour, mois, titre, ville, capacite) VALUES (:jour, :mois, :titre, :ville, :capacite)";
        $stmt = $db->prepare($sql);
        return $stmt->execute([
            ':jour' => $jour,
            ':mois' => $mois,
            ':titre' => $titre,
            ':ville' => $ville,
            ':capacite' => max(1, (int)$capacite)
        ]);
    }

    // 2. Modifier une campagne
    public static function updateCampaign($id, $jour, $mois, $titre, $ville, $capacite = 50)
    {
        $db = Database::getConnexion();
        $sql = "UPDATE campagnes SET jour = :jour, mois = :mois, titre = :titre, ville = :ville, capacite = :capacite WHERE id = :id";
        $stmt = $db->prepare($sql);
        return $stmt->execute([
            ':id' => $id,
            ':jour' => $jour,
            ':mois' => $mois,
            ':titre' => $titre,
            ':ville' => $ville,
            ':capacite' => max(1, (int)$capacite)
        ]);
    }

    // 3. Supprimer une campagne
    public static function deleteCampaign($id)
    {
        $db = Database::getConnexion();
        $sql = "DELETE FROM campagnes WHERE id = :id";
        $stmt = $db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    // 4. Liste des participants avec titre, ville et date de leur campagne
    public static function getAllParticipants()
    {
        $db = Database::getConnexion();
        $sql = "SELECT p.*,
                       c.titre AS campagne_titre,
                       c.ville AS campagne_ville,
                       c.jour AS campagne_jour,
                       c.mois AS campagne_mois
                FROM participants p
                JOIN campagnes c ON p.id_campagne = c.id
                ORDER BY p.created_at DESC";
        $stmt = $db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 5. Supprimer un participant
    public static function deleteParticipant($id)
    {
        $db = Database::getConnexion();
        $sql = "DELETE FROM participants WHERE id = :id";
        $stmt = $db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
}