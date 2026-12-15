<?php

class EmpruntPresenterV2
{
    public static function presenter(array $emprunt, bool $avecLignes = false): array
    {
        $resultat = [
            'id' => (int) $emprunt['id'],
            'client' => [
                'id' => (int) $emprunt['id_client'],
                'nom' => $emprunt['client_nom'],
                'prenom' => $emprunt['client_prenom'],
            ],
            'utilisateur' => $emprunt['utilisateur'],
            'statut' => $emprunt['statut'],
            'nb_livres' => (int) $emprunt['nb_livres'],
            'date_emprunt' => $emprunt['emprunte_le'],
            'echeance' => $emprunt['echeance'],
        ];

        if ($avecLignes) {
            $resultat['lignes'] = array_map(static function (array $ligne): array {
                return [
                    'id' => (int) $ligne['id'],
                    'livre' => [
                        'id' => (int) $ligne['id_livre'],
                        'titre' => $ligne['titre'],
                    ],
                    'retour_prevu_le' => $ligne['retour_prevu_le'],
                    'rendu_le' => $ligne['rendu_le'],
                ];
            }, $emprunt['lignes'] ?? []);
        }

        return $resultat;
    }
}
