<?php

class EmpruntController
{
    public static function liste() { Auth::exigerRole('utilisateur'); Vue::afficher('a_faire/index', array('titre' => 'Emprunts'), 'Emprunts'); }
    public static function formNouveau() { Auth::exigerRole('utilisateur'); Vue::afficher('a_faire/index', array('titre' => 'Nouvel emprunt'), 'Nouvel emprunt'); }
    public static function creer() { Auth::exigerRole('utilisateur'); Flash::erreur('À faire'); Flight::redirect('/emprunts'); }
    public static function detail($id) { Auth::exigerRole('utilisateur'); Vue::afficher('a_faire/index', array('titre' => 'Fiche emprunt'), 'Fiche emprunt'); }
    public static function rendreLigne($id) { Auth::exigerRole('utilisateur'); Flash::erreur('À faire'); Flight::redirect('/emprunts'); }
}
