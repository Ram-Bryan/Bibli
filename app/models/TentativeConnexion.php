<?php

class TentativeConnexion
{
    const FENETRE_SECONDES = 900;
    const SEUIL_EMAIL = 5;
    const SEUIL_IP = 20;

    public static function ajouter($email, $ip, $succes)
    {
        $requete = Flight::db()->prepare(
            'INSERT INTO tentative_connexion (email, ip, succes) VALUES (:email, :ip, :succes)'
        );
        $requete->execute(array(
            'email' => self::normaliserEmail($email),
            'ip' => (string) $ip,
            'succes' => $succes ? 1 : 0,
        ));
    }

    public static function etat($email, $ip)
    {
        $email = self::normaliserEmail($email);
        $ip = (string) $ip;
        $echeanceEmail = self::echeanceBlocage('email', $email, self::SEUIL_EMAIL);
        $echeanceIp = self::echeanceBlocage('ip', $ip, self::SEUIL_IP);
        $echeance = max($echeanceEmail, $echeanceIp);
        $restantes = max(0, $echeance - time());
        $echecsEmail = self::compterEchecsEmail($email);

        return array(
            'bloque' => $restantes > 0,
            'secondes' => $restantes,
            'tentatives_restantes' => max(0, self::SEUIL_EMAIL - $echecsEmail),
        );
    }

    public static function estBloque($email)
    {
        return self::etat($email, '')['bloque'];
    }

    private static function echeanceBlocage($colonne, $valeur, $seuil)
    {
        if ($valeur === '') {
            return 0;
        }
        $comparaison = $colonne === 'ip' ? 'ip = :valeur' : 'email = :valeur COLLATE NOCASE';
        $reussiteRecente = $colonne === 'email'
            ? "AND date > COALESCE((SELECT MAX(date) FROM tentative_connexion WHERE email = :email COLLATE NOCASE AND succes = 1), '0000-01-01')"
            : '';
        $sql = "SELECT date FROM tentative_connexion
                WHERE $comparaison AND succes = 0
                  AND date >= datetime('now', '-15 minutes') $reussiteRecente
                ORDER BY date DESC LIMIT " . (int) $seuil;
        $requete = Flight::db()->prepare($sql);
        $parametres = array('valeur' => $valeur);
        if ($colonne === 'email') {
            $parametres['email'] = $valeur;
        }
        $requete->execute($parametres);
        $dates = $requete->fetchAll(PDO::FETCH_COLUMN);
        if (count($dates) < $seuil) {
            return 0;
        }
        $dateSeuil = strtotime($dates[$seuil - 1] . ' UTC');
        return $dateSeuil === false ? 0 : $dateSeuil + self::FENETRE_SECONDES;
    }

    private static function compterEchecsEmail($email)
    {
        $requete = Flight::db()->prepare(
            "SELECT COUNT(*) FROM tentative_connexion WHERE email = :email COLLATE NOCASE AND succes = 0
             AND date >= datetime('now', '-15 minutes') AND date > COALESCE(
                (SELECT MAX(date) FROM tentative_connexion WHERE email = :email_ok COLLATE NOCASE AND succes = 1),
                '0000-01-01')"
        );
        $requete->execute(array('email' => $email, 'email_ok' => $email));
        return (int) $requete->fetchColumn();
    }

    private static function normaliserEmail($email)
    {
        return function_exists('mb_strtolower')
            ? mb_strtolower(trim((string) $email), 'UTF-8')
            : strtolower(trim((string) $email));
    }
}
