<?php

class TableauBordController
{
    public static function index()
    {
        Auth::exigerRole('utilisateur');

        $utilisateur = Auth::utilisateur();
        $dateCalcul = gmdate('d/m/Y H:i') . ' UTC';

        if (in_array($utilisateur['role_code'], ['gestionnaire', 'admin'], true)) {
            $periode = (int) ($_GET['jours'] ?? 30);
            if (!in_array($periode, [7, 30], true)) {
                $periode = 30;
            }

            $livres = Livre::compteurs();

            Vue::afficher('tableau_bord/index', [
                'titre_page' => 'Tableau de bord',
                'complet' => true,
                'donnees' => [
                    'dateCalcul' => $dateCalcul,
                    'jours' => $periode,
                    'livres' => $livres['total'],
                    'disponibles' => $livres['disponibles'],
                    'empruntes' => $livres['empruntes'],
                    'retards' => $livres['retards'],
                    'clients' => Client::compter(),
                    'empruntsPeriode' => Emprunt::compterPeriode($periode),
                    'listeRetards' => Emprunt::enRetard(),
                    'derniers' => Emprunt::derniers(6),
                    'parJour' => Emprunt::parJour($periode),
                    'maxLivres' => (int) Parametre::get('max_livres_client', 3),
                    'dureePret' => (int) Parametre::get('duree_pret_jours', 14),
                ],
            ], 'Tableau de bord');
            return;
        }

        $retards = Emprunt::enRetard();

        Vue::afficher('tableau_bord/index', [
            'titre_page' => 'Tableau de bord',
            'complet' => false,
            'donnees' => [
                'dateCalcul' => $dateCalcul,
                'retards' => count($retards),
                'listeRetards' => array_slice($retards, 0, 5),
                'derniers' => Emprunt::derniers(10),
                'maxLivres' => (int) Parametre::get('max_livres_client', 3),
                'dureePret' => (int) Parametre::get('duree_pret_jours', 14),
            ],
        ], 'Tableau de bord');
    }
}
