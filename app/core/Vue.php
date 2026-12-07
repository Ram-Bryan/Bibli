<?php

class Vue
{
    public static function afficher($vue, $donnees = array(), $titre = 'Bibliothèque')
    {
        $donnees = is_array($donnees) ? $donnees : array();
        ob_start();
        Flight::render($vue, $donnees);
        $contenu = ob_get_clean();

        $layout = strpos($vue, 'auth/') === 0 || strpos($vue, 'errors/') === 0
            ? 'layout_auth'
            : 'layout';

        Flight::render($layout, array(
            'titre' => $titre,
            'contenu' => $contenu,
        ));
    }
}
