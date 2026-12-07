<?php

class LivreController
{
    public static function liste() { Auth::exigerRole('utilisateur'); Vue::afficher('a_faire/index', array('titre' => 'Livres'), 'Livres'); }
    public static function formNouveau() { Auth::exigerRole('gestionnaire'); Vue::afficher('a_faire/index', array('titre' => 'Nouveau livre'), 'Nouveau livre'); }
    public static function creer() { Auth::exigerRole('gestionnaire'); Flash::erreur('À faire'); Flight::redirect('/livres'); }
    public static function detail($id) { Auth::exigerRole('utilisateur'); Vue::afficher('a_faire/index', array('titre' => 'Fiche livre'), 'Fiche livre'); }
    public static function formModifier($id) { Auth::exigerRole('gestionnaire'); Vue::afficher('a_faire/index', array('titre' => 'Modifier le livre'), 'Modifier le livre'); }
    public static function modifier($id) { Auth::exigerRole('gestionnaire'); Flash::erreur('À faire'); Flight::redirect('/livres/' . (int) $id); }
    public static function supprimer($id) { Auth::exigerRole('gestionnaire'); Flash::erreur('À faire'); Flight::redirect('/livres'); }
    public static function restaurer($id) { Auth::exigerRole('gestionnaire'); Flash::erreur('À faire'); Flight::redirect('/livres'); }
}
