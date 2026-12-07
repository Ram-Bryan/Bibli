<?php

class AuthController
{
    public static function formInscription() { Vue::afficher('a_faire/index', array('titre' => 'Inscription'), 'Inscription'); }
    public static function inscrire() { Flash::erreur('À faire'); Flight::redirect('/inscription'); }
    public static function formConnexion() { Vue::afficher('a_faire/index', array('titre' => 'Connexion'), 'Connexion'); }
    public static function connecter() { Flash::erreur('À faire'); Flight::redirect('/connexion'); }
    public static function deconnecter() { Auth::exigerRole('utilisateur'); Auth::deconnecter(); Flight::redirect('/connexion'); }
    public static function formOubli() { Vue::afficher('a_faire/index', array('titre' => 'Mot de passe oublié'), 'Mot de passe oublié'); }
    public static function envoyerOubli() { Flash::succes('À faire'); Flight::redirect('/mot-de-passe-oublie'); }
    public static function formReinit($jeton) { Vue::afficher('a_faire/index', array('titre' => 'Réinitialisation'), 'Réinitialisation'); }
    public static function reinitialiser($jeton) { Flash::erreur('À faire'); Flight::redirect('/connexion'); }
}
