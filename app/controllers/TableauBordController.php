<?php

class TableauBordController
{
    public static function index()
    {
        Auth::exigerConnexion();
        Vue::afficher('a_faire/index', array('titre' => 'Tableau de bord'), 'Tableau de bord');
    }
}
