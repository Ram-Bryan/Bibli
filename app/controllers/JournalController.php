<?php

class JournalController
{
    public static function liste()
    {
        Auth::exigerRole('gestionnaire');
        Vue::afficher('a_faire/index', array('titre' => 'Journal'), 'Journal');
    }
}
