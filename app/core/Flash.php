<?php

class Flash
{
    public static function succes($texte)
    {
        $_SESSION['_flash']['success'][] = (string) $texte;
    }

    public static function erreur($texte)
    {
        $_SESSION['_flash']['error'][] = (string) $texte;
    }

    public static function afficher()
    {
        $messages = $_SESSION['_flash'] ?? array();
        unset($_SESSION['_flash']);
        return $messages;
    }

    public static function garderSaisie($tableau)
    {
        $_SESSION['_saisie'] = $tableau;
    }

    public static function saisie($champ)
    {
        $valeur = $_SESSION['_saisie'][$champ] ?? '';
        return $valeur;
    }

    public static function erreursChamps($tableau)
    {
        $_SESSION['_erreurs_champs'] = $tableau;
    }

    public static function erreurChamp($nom)
    {
        $erreurs = $_SESSION['_erreurs_champs'] ?? array();
        unset($_SESSION['_erreurs_champs'][$nom]);
        if (empty($_SESSION['_erreurs_champs'])) {
            unset($_SESSION['_erreurs_champs']);
        }
        return $erreurs[$nom] ?? null;
    }
}
