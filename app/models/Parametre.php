<?php

class Parametre
{
    public static function get($cle, $defaut = null)
    {
        $requete = Flight::db()->prepare('SELECT valeur FROM parametre WHERE cle = :cle');
        $requete->execute(array('cle' => $cle));
        $valeur = $requete->fetchColumn();

        return $valeur === false ? $defaut : $valeur;
    }
}
