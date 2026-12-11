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
        $utilisateur = self::utilisateur();
        if (!$utilisateur) {
            Flight::redirect('/connexion');
            exit;
        }

        $verifie = !empty($utilisateur['email_verifie_le']);
        if ($verifie) {
            return;
        }

        $chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $methodes = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $exceptions = array('/profil', '/profil/mot-de-passe', '/verification-requise', '/deconnexion');
        $autorise = in_array($chemin, $exceptions, true);

        if (strpos($chemin, '/verification/') === 0 || strpos($chemin, '/verification-requise') === 0) {
            $autorise = true;
        }

        if (!$autorise) {
            Flight::redirect('/verification-requise');
            exit;
        }
    }

    public static function exigerRole($code)
    {
        $niveaux = array('utilisateur' => 1, 'gestionnaire' => 2, 'admin' => 3);
        $utilisateur = self::utilisateur();

        if (!$utilisateur) {
            Flight::redirect('/connexion');
            exit;
        }

        self::exigerConnexion();

        $niveauUtilisateur = $niveaux[$utilisateur['role_code']] ?? 0;
        $niveauRequis = $niveaux[$code] ?? PHP_INT_MAX;

        if ($niveauUtilisateur < $niveauRequis) {
            http_response_code(403);
            Flight::json(array('data' => null, 'error' => array('message' => 'Accès interdit.')), 403);
            exit;
        }
    }
}
