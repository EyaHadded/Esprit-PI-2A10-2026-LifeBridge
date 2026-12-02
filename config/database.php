<?php
/**
 * Connexion à la base lifebridge, réservée aux comptes et à l'authentification.
 * Les données du module Don d'organes utilisent config/organ_database.php.
 */
class Database
{
    private static $pdo = null;

    public static function getConnexion()
    {
        if (self::$pdo === null) {
            try {
                self::$pdo = new PDO(
                    'mysql:host=localhost;dbname=lifebridge;charset=utf8mb4',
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
                die('Impossible de se connecter à la base de données. Vérifiez la configuration MySQL.');
            }
        }

        return self::$pdo;
    }
}
