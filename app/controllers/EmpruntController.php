<?php

class EmpruntController
{
    public static function liste()
    {
        Auth::exigerRole('utilisateur');

        $filtre = (string) ($_GET['filtre'] ?? 'tous');
        if (!in_array($filtre, ['tous', 'cours', 'retard', 'rendus'], true)) {
            $filtre = 'tous';
        }

        $recherche = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $tri = is_string($_GET['tri'] ?? null) ? $_GET['tri'] : 'date';
        if (!in_array($tri, ['date', 'client', 'livres', 'echeance', 'statut'], true)) $tri = 'date';
        $sens = is_string($_GET['sens'] ?? null) ? $_GET['sens'] : 'DESC';
        $resultat = Emprunt::lister($filtre, $recherche, $page, $tri, $sens);

        Vue::afficher('emprunts/liste', [
            'titre_page' => 'Emprunts',
            'emprunts' => $resultat['elements'],
            'page' => $resultat['page'],
            'totalPages' => $resultat['totalPages'],
            'total' => $resultat['total'],
            'filtre' => $filtre,
            'recherche' => $recherche,
            'tri' => $tri,
            'sens' => strtoupper($sens) === 'ASC' ? 'ASC' : 'DESC',
        ], 'Emprunts');
    }

    public static function formNouveau()
    {
        Auth::exigerRole('utilisateur');

        $idsLivresSelectionnes = Flash::saisie('livres');
        if (!is_array($idsLivresSelectionnes)) $idsLivresSelectionnes = [];
        $idsLivresSelectionnes = array_values(array_map('strval', array_filter(
            $idsLivresSelectionnes,
            static function ($id): bool { return is_int($id) || is_string($id); }
        )));
        $saisieClient = Flash::saisie('id_client');
        $idClientSelectionne = is_int($saisieClient) || is_string($saisieClient) ? (string) $saisieClient : '';
        Flash::garderSaisie([]);

        Vue::afficher('emprunts/formulaire', [
            'titre_page' => 'Nouvel emprunt',
            'clients' => Emprunt::clients(),
            'livres' => Emprunt::livresDisponibles(),
            'cleIdempotence' => Idempotence::nouveauJeton(),
            'idClientSelectionne' => $idClientSelectionne,
            'idsLivresSelectionnes' => array_map('strval', $idsLivresSelectionnes),
            'erreurs' => [
                'id_client' => Flash::erreurChamp('id_client'),
                'livres' => Flash::erreurChamp('livres'),
            ],
        ], 'Nouvel emprunt');
    }

    public static function creer()
    {
        Auth::exigerRole('utilisateur');

        $donnees = [
            'id_client' => $_POST['id_client'] ?? null,
            'livres' => $_POST['livres'] ?? [],
        ];
        $livresPourEmpreinte = is_array($donnees['livres']) ? $donnees['livres'] : [];
        $livresPourEmpreinte = array_values(array_unique(array_filter(array_map(
            static function ($id): int { return (int) $id; },
            array_filter($livresPourEmpreinte, static function ($id): bool {
                return is_int($id) || is_string($id) || is_float($id);
            })
        ))));
        sort($livresPourEmpreinte, SORT_NUMERIC);
        $donneesIdempotence = [
            'id_client' => is_int($donnees['id_client']) || is_string($donnees['id_client'])
                ? (int) $donnees['id_client']
                : 0,
            'livres' => $livresPourEmpreinte,
        ];
        $cleIdempotence = $_POST['_idempotence'] ?? '';

        try {
            $existant = Idempotence::resultatExistant($cleIdempotence, 'emprunt.creation', $donneesIdempotence);
            if ($existant) {
                Flight::redirect('/emprunts/' . $existant['id']);
                return;
            }
        } catch (Throwable $exception) {
            Flash::erreur('Ce formulaire ne peut plus être utilisé. Rechargez-le avant de réessayer.');
            Flight::redirect('/emprunts/nouveau');
            return;
        }

        $erreurs = Emprunt::valider($donnees);
        if ($erreurs) {
            Flash::garderSaisie($donnees);
            Flash::erreursChamps($erreurs);
            Flash::erreur('Veuillez corriger les champs signalés avant de continuer.');
            Flight::redirect('/emprunts/nouveau');
            return;
        }

        $idClient = (int) $donnees['id_client'];
        $idLivres = array_map('intval', $donnees['livres']);
        sort($idLivres, SORT_NUMERIC);

        Flash::garderSaisie([]);

        try {
            $resultat = Idempotence::executer($cleIdempotence, 'emprunt.creation', $donneesIdempotence, function () use ($idClient, $idLivres) {
                return Emprunt::creer($idClient, $idLivres);
            });
            Flash::succes($resultat['rejoue'] ? 'Cette création avait déjà été effectuée.' : 'Emprunt créé avec succès.');
            Flight::redirect('/emprunts/' . $resultat['id']);
        } catch (PDOException $exception) {
            Flash::erreur('Un livre vient d’être emprunté par un autre utilisateur. Réessayez.');
            Flight::redirect('/emprunts/nouveau');
        } catch (Exception $exception) {
            Flash::erreur($exception->getMessage());
            Flight::redirect('/emprunts/nouveau');
        }
    }

    public static function detail($id)
    {
        Auth::exigerRole('utilisateur');

        $emprunt = Emprunt::trouverParId($id);
        if (!$emprunt) {
            http_response_code(404);
            Vue::afficher('errors/404', [], 'Emprunt introuvable');
            return;
        }

        Vue::afficher('emprunts/detail', [
            'titre_page' => 'Emprunt #' . str_pad((string) $emprunt['id'], 6, '0', STR_PAD_LEFT),
            'emprunt' => $emprunt,
            'historiqueStatuts' => Emprunt::historiqueStatuts((int) $id),
        ], 'Fiche emprunt');
    }

    public static function rendreLigne($id)
    {
        Auth::exigerRole('utilisateur');

        $idEmprunt = Emprunt::rendre($id);
        if (!$idEmprunt) {
            Flash::erreur('Ce livre est déjà rendu ou cette ligne est introuvable.');
            Flight::redirect('/emprunts');
            return;
        }

        Flash::succes('Le livre a été rendu avec succès.');
        Flight::redirect('/emprunts/' . $idEmprunt);
    }

    public static function annuler($id)
    {
        Auth::exigerRole('utilisateur');

        $resultat = Emprunt::annuler((int) $id);
        if ($resultat === 'deja_rendu') {
            Flash::erreur('Cet emprunt ne peut pas être annulé : au moins un livre a déjà été rendu.');
            Flight::redirect('/emprunts/' . (int) $id);
            return;
        }

        if ($resultat === 'en_retard') {
            Flash::erreur('Cet emprunt ne peut pas être annulé : au moins un livre est en retard. Enregistrez son retour.');
            Flight::redirect('/emprunts/' . (int) $id);
            return;
        }

        if ($resultat !== 'annule') {
            Flash::erreur('Cet emprunt est introuvable.');
            Flight::redirect('/emprunts');
            return;
        }

        Flash::succes('L’emprunt a été annulé et les livres sont de nouveau disponibles.');
        Flight::redirect('/emprunts');
    }
}
