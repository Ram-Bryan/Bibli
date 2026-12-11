<?php

class Parametre
{
    private const DEFAUTS = array(
        'duree_pret_jours' => '14',
        'max_livres_client' => '3',
        'max_echecs_connexion' => '5',
        'blocage_minutes' => '15',
        'max_demandes_reinitialisation' => '3',
        'fenetre_demandes_reinitialisation_minutes' => '15',
    );

    public static function get($cle, $defaut = null)
    {
        $requete = Flight::db()->prepare('SELECT valeur FROM parametre WHERE cle = :cle');
        $requete->execute(array('cle' => $cle));
        $valeur = $requete->fetchColumn();

        return $valeur === false ? $defaut : $valeur;
    }

    public static function tous()
    {
        $valeurs = self::DEFAUTS;
        $requete = Flight::db()->query('SELECT cle, valeur FROM parametre');

        foreach ($requete->fetchAll() as $parametre) {
            if (array_key_exists($parametre['cle'], $valeurs)) {
                $valeurs[$parametre['cle']] = $parametre['valeur'];
            }
        }

        return $valeurs;
    }

    public static function enregistrerTous($valeurs)
    {
        $pdo = Flight::db();
        $requete = $pdo->prepare('INSERT INTO parametre (cle, valeur)
                                  VALUES (:cle, :valeur)
                                  ON CONFLICT(cle) DO UPDATE SET valeur = excluded.valeur');
        $pdo->beginTransaction();

        try {
            foreach (self::DEFAUTS as $cle => $defaut) {
                $requete->execute(array('cle' => $cle, 'valeur' => (string) $valeurs[$cle]));
            }
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }
}
