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

        Reponse::ok($emprunts);
    }

    public static function lire($id): void
    {
        // Auth::exigerRole('utilisateur');

        $emprunt = Emprunt::trouver($id);
        if (!$emprunt) {
            Reponse::erreur('Emprunt introuvable', 404);
            return;
        }

        Reponse::ok(EmpruntPresenterV1::presenter($emprunt, true));
    }
    public static function creer(): void{
        // Auth::exigerRole('utilisateur');
        $donnees = Flight::request()->data->getData();
        $emprunt = Emprunt::creer($donnees);
        if (!$emprunt) {
            Reponse::erreur('Impossible de créer l\'emprunt', 400);
            return;
        }
        Reponse::ok(EmpruntPresenterV1::presenter($emprunt, true));
    }

    public static function modifier($id): void{
        // Auth::exigerRole('gestionnaire');
        $donnees = Flight::request()->data->getData();
        $emprunt = Emprunt::modifier($id, $donnees);
        if (!$emprunt) {
            Reponse::erreur('Impossible de modifier l\'emprunt', 400);
            return;
        }
        Reponse::ok(EmpruntPresenterV1::presenter($emprunt, true));
    }

    public static function supprimer($id): void{
        // Auth::exigerRole('gestionnaire');
        $resultat = Emprunt::supprimer($id);
        if (!$resultat) {
            Reponse::erreur('Impossible de supprimer l\'emprunt', 400);
            return;
        }
        Reponse::ok(['message' => 'Emprunt supprimé avec succès']);
    }
}
