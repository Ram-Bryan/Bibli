<?php

class Auth
{
    private static $utilisateurCharge = false;
    private static $utilisateur = null;

    public static function utilisateur()
    {
        if (self::$utilisateurCharge) {
            return self::$utilisateur;
        }

        self::$utilisateurCharge = true;
        $id = $_SESSION['utilisateur_id'] ?? null;
        self::$utilisateur = $id ? Utilisateur::trouverParId($id) : null;

        if (!self::$utilisateur) {
            unset($_SESSION['utilisateur_id']);
        }

        return self::$utilisateur;
    }

    public static function connecter($id)
    {
        session_regenerate_id(true);
        unset($_SESSION['_csrf']);
        $_SESSION['utilisateur_id'] = (int) $id;
        self::$utilisateurCharge = false;
        self::$utilisateur = null;
    }

    public static function deconnecter()
    {
        $_SESSION = array();
        self::$utilisateurCharge = false;
        self::$utilisateur = null;
        session_regenerate_id(true);
    }

    public static function exigerConnexion()
    {
        if (!self::utilisateur()) {
            Flight::redirect('/connexion');
            exit;
        }
    }

    public static function exigerRole($code)
    {
        $niveaux = array('utilisateur' => 1, 'gestionnaire' => 2, 'admin' => 3);
        $utilisateur = self::utilisateur();

        if (!$utilisateur) {
            http_response_code(401);
            Flight::json(array('data' => null, 'error' => array('message' => 'Connexion requise.')), 401);
            exit;
        }

        $niveauUtilisateur = $niveaux[$utilisateur['role_code']] ?? 0;
        $niveauRequis = $niveaux[$code] ?? PHP_INT_MAX;

        if ($niveauUtilisateur < $niveauRequis) {
            http_response_code(403);
            Flight::json(array('data' => null, 'error' => array('message' => 'Accès interdit.')), 403);
            exit;
        }
    }
}
