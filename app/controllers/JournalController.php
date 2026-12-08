<?php

class JournalController
{
    public static function liste()
    {
        Auth::exigerRole('admin');

        $filtres = array(
            'q' => self::texteGet('q'),
            'action' => self::texteGet('action'),
            'entite' => self::texteGet('entite'),
            'date_debut' => self::texteGet('date_debut'),
            'date_fin' => self::texteGet('date_fin'),
        );
        $page = max(1, (int) self::texteGet('page', '1'));
        $resultat = Journal::lister($filtres, $page, 20);
        $valeurs = Journal::valeursFiltres();

        Vue::afficher('journal/liste', array_merge($resultat, $valeurs, array('filtres' => $filtres)), 'Journal d’audit');
    }

    private static function texteGet($champ, $defaut = '')
    {
        $valeur = $_GET[$champ] ?? $defaut;
        return is_string($valeur) ? trim($valeur) : $defaut;
    }
}
