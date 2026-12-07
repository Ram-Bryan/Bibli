<?php

class ProfilController
{
    public static function afficher() { Auth::exigerRole('utilisateur'); Vue::afficher('a_faire/index', array('titre' => 'Profil'), 'Profil'); }
    public static function modifier() { Auth::exigerRole('utilisateur'); Flash::erreur('À faire'); Flight::redirect('/profil'); }
    public static function changerMotDePasse() { Auth::exigerRole('utilisateur'); Flash::erreur('À faire'); Flight::redirect('/profil'); }
}
