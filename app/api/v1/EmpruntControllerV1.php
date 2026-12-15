<?php

class EmpruntControllerV1
{
    public static function lister(): void
    {
        // Auth::exigerRole('utilisateur');

        $resultat = Emprunt::lister('tous', '', 1, 'date', 'DESC', null, 0);
        $emprunts = array_map(
            [EmpruntPresenterV1::class, 'presenter'],
            $resultat['elements']
        );

        Flight::json($emprunts);
    }

    public static function lire($id): void
    {
        // Auth::exigerRole('utilisateur');

        $emprunt = Emprunt::trouver($id);
        if (!$emprunt) {
            Flight::json(['erreur' => 'Emprunt introuvable'], 404);
            return;
        }

        Flight::json(EmpruntPresenterV1::presenter($emprunt, true));
    }
}
