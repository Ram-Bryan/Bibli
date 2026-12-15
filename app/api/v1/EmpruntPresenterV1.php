<?php

class EmpruntPresenterV1
{
    public static function presenter(array $emprunt, bool $avecLignes = false): array
    {
        $client = trim(($emprunt['client_prenom'] ?? '') . ' ' . ($emprunt['client_nom'] ?? ''));

        $resultat = [
            'id' => (int) $emprunt['id'],
            'client' => $client,
            'utilisateur' => $emprunt['utilisateur'],
            'statut' => $emprunt['statut'],
            'nb_livres' => (int) $emprunt['nb_livres'],
            'emprunte_le' => $emprunt['emprunte_le'],
            'echeance' => $emprunt['echeance'],
        ];

        if ($avecLignes) {
            $resultat['lignes'] = array_map(function ($ligne) {
                return [
                    'id' => (int) $ligne['id'],
                    'livre' => $ligne['titre'],
                    'retour_prevu_le' => $ligne['retour_prevu_le'],
                    'rendu_le' => $ligne['rendu_le'],
                ];
            }, $emprunt['lignes'] ?? []);
        }

        return $resultat;
    }
}
