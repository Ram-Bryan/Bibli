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

        Vue::afficher('emprunts/formulaire', [
            'titre_page' => 'Nouvel emprunt',
            'clients' => Emprunt::clients(),
            'livres' => Emprunt::livresDisponibles(),
            'cleIdempotence' => Idempotence::nouveauJeton(),
        ], 'Nouvel emprunt');
    }

    public static function creer()
    {
        Auth::exigerRole('utilisateur');

        $idClient = (int) ($_POST['id_client'] ?? 0);
        $idLivres = $_POST['livres'] ?? [];
        $idLivres = array_map('intval', is_array($idLivres) ? $idLivres : []);
        $idLivres = array_values(array_unique(array_filter($idLivres)));
        sort($idLivres, SORT_NUMERIC);
        $donnees = ['id_client' => $idClient, 'livres' => $idLivres];
        $cleIdempotence = $_POST['_idempotence'] ?? '';

        try {
            $existant = Idempotence::resultatExistant($cleIdempotence, 'emprunt.creation', $donnees);
            if ($existant) {
                Flight::redirect('/emprunts/' . $existant['id']);
                return;
            }
        } catch (Throwable $exception) {
            Flash::erreur('Ce formulaire ne peut plus être utilisé. Rechargez-le avant de réessayer.');
            Flight::redirect('/emprunts/nouveau');
            return;
        }

        if ($idClient === 0) {
            Flash::erreur('Choisissez un client.');
            Flight::redirect('/emprunts/nouveau');
            return;
        }

        if (!$idLivres) {
            Flash::erreur('Choisissez au moins un livre disponible.');
            Flight::redirect('/emprunts/nouveau');
            return;
        }

        try {
            $resultat = Idempotence::executer($cleIdempotence, 'emprunt.creation', $donnees, function () use ($idClient, $idLivres) {
                $idEmprunt = Emprunt::creer($idClient, $idLivres);
                Journal::ajouter('emprunt', 'emprunt', (int) $idEmprunt);
                return $idEmprunt;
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
        Journal::ajouter('retour', 'emprunt', (int) $idEmprunt);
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

        Journal::ajouter('annulation_emprunt', 'emprunt', (int) $id);
        Flash::succes('L’emprunt a été annulé et les livres sont de nouveau disponibles.');
        Flight::redirect('/emprunts');
    }
}
