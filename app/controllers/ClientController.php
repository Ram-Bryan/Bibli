<?php

class ClientController
{
    public static function liste() { Auth::exigerRole('utilisateur'); Vue::afficher('a_faire/index', array('titre' => 'Clients'), 'Clients'); }
    public static function formNouveau() { Auth::exigerRole('utilisateur'); Vue::afficher('a_faire/index', array('titre' => 'Nouveau client'), 'Nouveau client'); }
    public static function creer() { Auth::exigerRole('utilisateur'); Flash::erreur('À faire'); Flight::redirect('/clients'); }
    public static function detail($id) { Auth::exigerRole('utilisateur'); Vue::afficher('a_faire/index', array('titre' => 'Fiche client'), 'Fiche client'); }
    public static function formModifier($id) { Auth::exigerRole('utilisateur'); Vue::afficher('a_faire/index', array('titre' => 'Modifier le client'), 'Modifier le client'); }
    public static function modifier($id) { Auth::exigerRole('utilisateur'); Flash::erreur('À faire'); Flight::redirect('/clients/' . (int) $id); }
    public static function supprimer($id) { Auth::exigerRole('gestionnaire'); Flash::erreur('À faire'); Flight::redirect('/clients'); }
    public static function restaurer($id) { Auth::exigerRole('gestionnaire'); Flash::erreur('À faire'); Flight::redirect('/clients'); }
}
