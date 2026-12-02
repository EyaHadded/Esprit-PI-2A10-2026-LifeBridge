<?php
/**
 * Connexion indépendante à la base du module de don d'organes.
 * Les comptes et les mots de passe restent dans la base lifebridge.
 */
class OrganDatabase
{
    private static $pdo = null;

    public static function getConnexion()
    {
        if (self::$pdo === null) {
            try {
                self::$pdo = new PDO(
                    'mysql:host=localhost;dbname=lifebridge_organes;charset=utf8mb4',
                    'root',
                    '',
                    array(
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false
                    )
                );
            } catch (PDOException $e) {
                error_log($e->getMessage());
                die('Impossible de se connecter à la base du don d’organes. Importez database_organes.sql et vérifiez config/organ_database.php.');
            }
        }

        return self::$pdo;
    }
}
