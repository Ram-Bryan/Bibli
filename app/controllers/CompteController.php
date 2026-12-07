<?php

class CompteController
{
    public static function liste() { Auth::exigerRole('admin'); Vue::afficher('a_faire/index', array('titre' => 'Comptes'), 'Comptes'); }
    public static function formNouveau() { Auth::exigerRole('admin'); Vue::afficher('a_faire/index', array('titre' => 'Nouveau compte'), 'Nouveau compte'); }
    public static function creer() { Auth::exigerRole('admin'); Flash::erreur('À faire'); Flight::redirect('/comptes'); }
    public static function formModifier($id) { Auth::exigerRole('admin'); Vue::afficher('a_faire/index', array('titre' => 'Modifier le compte'), 'Modifier le compte'); }
    public static function modifier($id) { Auth::exigerRole('admin'); Flash::erreur('À faire'); Flight::redirect('/comptes'); }
    public static function changerRole($id) { Auth::exigerRole('admin'); Flash::erreur('À faire'); Flight::redirect('/comptes'); }
    public static function supprimer($id) { Auth::exigerRole('admin'); Flash::erreur('À faire'); Flight::redirect('/comptes'); }
    public static function restaurer($id) { Auth::exigerRole('admin'); Flash::erreur('À faire'); Flight::redirect('/comptes'); }
}
