<?php

class ClientController
{
    public static function liste()
    {
        Auth::exigerRole('utilisateur');

        $utilisateur = Auth::utilisateur();
        $estGestionnaire = in_array($utilisateur['role_code'] ?? '', array('gestionnaire', 'admin'), true);
        $etat = (string) (Flight::request()->query->etat ?? 'actifs');
        if (!$estGestionnaire || !in_array($etat, array('actifs', 'supprimes', 'tous'), true)) {
            $etat = 'actifs';
        }
        $filtres = [
            'q' => trim((string) (Flight::request()->query->q ?? '')),
            'etat' => $etat,
            'tri' => (string) (Flight::request()->query->tri ?? 'nom'),
            'sens' => (string) (Flight::request()->query->sens ?? 'ASC'),
        ];
        $page = max(1, (int) (Flight::request()->query->page ?? 1));
        $resultat = Client::lister($filtres, $page);

        Vue::afficher('clients/liste', [
            'titre_page' => 'Clients',
            'clients' => $resultat['elements'],
            'page' => $resultat['page'],
            'totalPages' => $resultat['total_pages'],
            'total' => $resultat['total'],
            'filtres' => $filtres,
        ], 'Clients');
    }

    public static function formNouveau()
    {
        Auth::exigerRole('utilisateur');
        Vue::afficher('clients/formulaire', [
            'titre_page' => 'Nouveau client',
            'action' => '/clients/nouveau',
            'bouton' => 'Créer le client',
            'client' => null,
            'cleIdempotence' => Idempotence::nouveauJeton(),
        ], 'Nouveau client');
    }

    public static function creer()
    {
        Auth::exigerRole('utilisateur');

        $donnees = self::donneesFormulaire();
        $cleIdempotence = $_POST['_idempotence'] ?? '';
        try {
            $existant = Idempotence::resultatExistant($cleIdempotence, 'client.creation', $donnees);
            if ($existant) {
                Flight::redirect('/clients/' . $existant['id']);
                return;
            }
        } catch (Throwable $exception) {
            Flash::erreur('Ce formulaire ne peut plus être utilisé. Rechargez-le avant de réessayer.');
            Flight::redirect('/clients/nouveau');
            return;
        }

        $erreurs = self::valider($donnees);

        if (Client::emailExiste($donnees['email'])) {
            $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée par un client.';
        }

        if ($erreurs) {
            Flash::garderSaisie($donnees);
            Flash::erreursChamps($erreurs);
            Flash::erreur('Veuillez corriger les informations du client.');
            Flight::redirect('/clients/nouveau');
            return;
        }

        try {
            $resultat = Idempotence::executer($cleIdempotence, 'client.creation', $donnees, function () use ($donnees) {
                $id = Client::creer($donnees);
                Journal::ajouter('creation', 'client', (int) $id);
                return $id;
            });
        } catch (Throwable $exception) {
            Flash::garderSaisie($donnees);
            Flash::erreur('La création du client n’a pas pu être confirmée. Rechargez la page avant de réessayer.');
            Flight::redirect('/clients/nouveau');
            return;
        }

        $id = $resultat['id'];
        self::viderSaisie();
        Flash::succes($resultat['rejoue'] ? 'Cette création avait déjà été effectuée.' : 'Le client a été créé avec succès.');
        Flight::redirect('/clients/' . $id);
    }

    public static function detail($id)
    {
        Auth::exigerRole('utilisateur');

        $client = Client::trouverParId($id);
        if (!$client) {
            http_response_code(404);
            Vue::afficher('errors/404', ['detail' => 'Ce client est introuvable.'], 'Client introuvable');
            return;
        }

        Vue::afficher('clients/detail', [
            'titre_page' => $client['prenom'] . ' ' . $client['nom'],
            'client' => $client,
            'livres_en_cours' => Emprunt::compterLivresEnCours((int) $client['id']),
            'emprunts' => Emprunt::parClient((int) $client['id']),
        ], 'Fiche client');
    }

    public static function formModifier($id)
    {
        Auth::exigerRole('utilisateur');

        $client = Client::trouverParId($id);
        if (!$client) {
            http_response_code(404);
            Vue::afficher('errors/404', ['detail' => 'Ce client est introuvable.'], 'Client introuvable');
            return;
        }

        Vue::afficher('clients/formulaire', [
            'titre_page' => 'Modifier le client',
            'action' => '/clients/' . (int) $id . '/modifier',
            'bouton' => 'Enregistrer les modifications',
            'client' => $client,
        ], 'Modifier le client');
    }

    public static function modifier($id)
    {
        Auth::exigerRole('utilisateur');

        $client = Client::trouverParId($id);
        if (!$client) {
            http_response_code(404);
            Vue::afficher('errors/404', [], 'Client introuvable');
            return;
        }

        $donnees = self::donneesFormulaire();
        $erreurs = self::valider($donnees);

        if (Client::emailExiste($donnees['email'], (int) $id)) {
            $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée par un autre client.';
        }

        if ($erreurs) {
            Flash::garderSaisie($donnees);
            Flash::erreursChamps($erreurs);
            Flash::erreur('Veuillez corriger les informations du client.');
            Flight::redirect('/clients/' . (int) $id . '/modifier');
            return;
        }

        Client::modifier((int) $id, $donnees);
        self::viderSaisie();
        Flash::succes('Le client a été modifié avec succès.');
        Journal::ajouter('modification', 'client', (int) $id);
        Flight::redirect('/clients/' . (int) $id);
    }

    public static function supprimer($id)
    {
        Auth::exigerRole('gestionnaire');

        $client = Client::trouverParId($id);
        if (!$client) {
            Flash::erreur('Ce client est introuvable ou déjà supprimé.');
            Flight::redirect('/clients');
            return;
        }

        if (Emprunt::compterLivresEnCours((int) $id) > 0) {
            Flash::erreur('Ce client ne peut pas être supprimé : des livres sont encore empruntés.');
            Flight::redirect('/clients/' . (int) $id);
            return;
        }

        if (Client::supprimer((int) $id)) {
            Flash::succes('Le client a été supprimé.');
            Journal::ajouter('suppression', 'client', (int) $id);
        } else {
            Flash::erreur('La suppression du client a échoué.');
        }

        Flight::redirect('/clients');
    }

    public static function restaurer($id)
    {
        Auth::exigerRole('gestionnaire');

        $client = Client::trouverParId($id, true);
        if (!$client || $client['supprime_le'] === null) {
            Flash::erreur('Ce client ne peut pas être restauré.');
            Flight::redirect('/clients?etat=supprimes');
            return;
        }

        if (Client::restaurer((int) $id)) {
            Flash::succes('Le client a été restauré.');
            Journal::ajouter('restauration', 'client', (int) $id);
        } else {
            Flash::erreur('La restauration du client a échoué.');
        }

        Flight::redirect('/clients');
    }

    public static function supprimerDefinitivement($id)
    {
        Auth::exigerRole('admin');
        $resultat = Client::supprimerDefinitivement((int) $id);
        if ($resultat === 'supprime') {
            Flash::succes('Le client a été supprimé définitivement.');
            Journal::ajouter('suppression_definitive', 'client', (int) $id);
        } elseif ($resultat === 'historique') {
            Flash::erreur('Ce client est conservé, car il est associé à l’historique des emprunts.');
        } else {
            Flash::erreur('Client introuvable dans la corbeille.');
        }
        Flight::redirect('/clients?etat=supprimes');
    }

    private static function donneesFormulaire()
    {
        $requete = Flight::request();

        return [
            'nom' => trim((string) ($requete->data->nom ?? '')),
            'prenom' => trim((string) ($requete->data->prenom ?? '')),
            'telephone' => trim((string) ($requete->data->telephone ?? '')),
            'email' => strtolower(trim((string) ($requete->data->email ?? ''))),
        ];
    }

    private static function valider($donnees)
    {
        $erreurs = [];

        if ($donnees['nom'] === '') {
            $erreurs['nom'] = 'Le nom est obligatoire.';
        } elseif (strlen($donnees['nom']) > 100) {
            $erreurs['nom'] = 'Le nom ne doit pas dépasser 100 caractères.';
        }

        if ($donnees['prenom'] === '') {
            $erreurs['prenom'] = 'Le prénom est obligatoire.';
        } elseif (strlen($donnees['prenom']) > 100) {
            $erreurs['prenom'] = 'Le prénom ne doit pas dépasser 100 caractères.';
        }

        if (strlen($donnees['telephone']) > 30) {
            $erreurs['telephone'] = 'Le téléphone ne doit pas dépasser 30 caractères.';
        }

        if ($donnees['email'] !== '' && !filter_var($donnees['email'], FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = 'Saisissez une adresse e-mail valide.';
        }

        return $erreurs;
    }

    private static function viderSaisie()
    {
        unset($_SESSION['_saisie'], $_SESSION['_erreurs_champs']);
    }
}
