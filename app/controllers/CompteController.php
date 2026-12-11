<?php

class CompteController
{
    public static function liste()
    {
        Auth::exigerRole('admin');
        $recherche = $_GET['q'] ?? '';
        $recherche = is_string($recherche) ? trim($recherche) : '';
        $etat = $_GET['etat'] ?? 'actifs';
        $etat = is_string($etat) && in_array($etat, array('actifs', 'supprimes', 'tous'), true) ? $etat : 'actifs';
        $page = max(1, (int) (is_scalar($_GET['page'] ?? null) ? $_GET['page'] : 1));
        $resultat = Utilisateur::listerComptes($recherche, $page, 20, $etat);
        $resultat['recherche'] = $recherche;
        $resultat['roles'] = Utilisateur::roles();

        Vue::afficher('comptes/index', $resultat, 'Comptes du personnel');
    }

    public static function formNouveau()
    {
        Auth::exigerRole('admin');
        Vue::afficher('comptes/formulaire', array(
            'compte' => null,
            'roles' => Utilisateur::roles(),
            'cleIdempotence' => Idempotence::nouveauJeton(),
        ), 'Créer un compte');
    }

    public static function creer()
    {
        Auth::exigerRole('admin');
        $donnees = self::donneesPost();
        $cleIdempotence = $_POST['_idempotence'] ?? '';
        try {
            $existant = Idempotence::resultatExistant($cleIdempotence, 'compte.creation', $donnees);
            if ($existant) {
                Flight::redirect('/comptes');
                return;
            }
        } catch (Throwable $exception) {
            Flash::erreur('Ce formulaire ne peut plus être utilisé. Rechargez-le avant de réessayer.');
            Flight::redirect('/comptes/nouveau');
            return;
        }

        $role = Utilisateur::trouverRoleParId($donnees['id_role']);

        if (!self::donneesValides($donnees, true) || !$role || Utilisateur::existeParEmail($donnees['email'])) {
            Flash::garderSaisie(self::saisieSansMotDePasse($donnees));
            Flash::erreur('Vérifiez les champs, l’adresse e-mail et le mot de passe : 6 caractères minimum, avec majuscule, minuscule, chiffre et caractère spécial.');
            Flight::redirect('/comptes/nouveau');
            return;
        }

        try {
            $resultat = Idempotence::executer($cleIdempotence, 'compte.creation', $donnees, function () use ($donnees) {
                $donnees['mdp'] = password_hash($donnees['password'], PASSWORD_DEFAULT);
                $idCompte = Utilisateur::creer($donnees);
                Journal::ajouter('creation', 'utilisateur', (int) $idCompte);
                return $idCompte;
            });
        } catch (PDOException $exception) {
            Flash::garderSaisie(self::saisieSansMotDePasse($donnees));
            Flash::erreur('Impossible de créer le compte. Vérifiez l’adresse e-mail.');
            Flight::redirect('/comptes/nouveau');
            return;
        } catch (Throwable $exception) {
            Flash::erreur('La création du compte n’a pas pu être confirmée. Rechargez la page avant de réessayer.');
            Flight::redirect('/comptes/nouveau');
            return;
        }

        Flash::garderSaisie(array());
        Flash::succes($resultat['rejoue'] ? 'Cette création avait déjà été effectuée.' : 'Compte créé.');
        Flight::redirect('/comptes');
    }

    public static function formModifier($id)
    {
        Auth::exigerRole('admin');
        $compte = Utilisateur::trouverParId((int) $id);
        if (!$compte) {
            Flight::notFound();
            return;
        }

        Vue::afficher('comptes/formulaire', array(
            'compte' => $compte,
            'roles' => Utilisateur::roles(),
        ), 'Modifier un compte');
    }

    public static function modifier($id)
    {
        Auth::exigerRole('admin');
        $id = (int) $id;
        $donnees = self::donneesPost();

        if (!self::donneesValides($donnees, false) || Utilisateur::existeParEmail($donnees['email'], $id)) {
            Flash::garderSaisie(self::saisieSansMotDePasse($donnees));
            Flash::erreur('Vérifiez le nom, le prénom et l’adresse e-mail.');
            Flight::redirect('/comptes/' . $id . '/modifier');
            return;
        }

        try {
            $modifie = Utilisateur::modifier($id, $donnees);
        } catch (PDOException $exception) {
            $modifie = false;
        }

        if (!$modifie) {
            Flash::erreur('Compte introuvable ou impossible à modifier.');
            Flight::redirect('/comptes');
            return;
        }

        Flash::garderSaisie(array());
        Flash::succes('Compte modifié.');
        Journal::ajouter('modification', 'utilisateur', $id);
        Flight::redirect('/comptes');
    }

    public static function changerRole($id)
    {
        Auth::exigerRole('admin');
        $id = (int) $id;
        $rolePoste = $_POST['id_role'] ?? null;
        $idRole = is_scalar($rolePoste) ? filter_var($rolePoste, FILTER_VALIDATE_INT) : false;

        if (!$idRole || !Utilisateur::trouverRoleParId($idRole)) {
            Flash::erreur('Rôle invalide.');
            Flight::redirect('/comptes');
            return;
        }

        if (!Utilisateur::changerRole($id, $idRole)) {
            Flash::erreur('Rôle non modifié. Vérifiez le compte et conservez au moins un administrateur actif.');
            Flight::redirect('/comptes');
            return;
        }

        Flash::succes('Rôle modifié.');
        Journal::ajouter('changement_role', 'utilisateur', $id);
        Flight::redirect('/comptes');
    }

    public static function supprimer($id)
    {
        Auth::exigerRole('admin');
        $id = (int) $id;
        $administrateur = Auth::utilisateur();

        if ((int) $administrateur['id'] === $id) {
            Flash::erreur('Vous ne pouvez pas supprimer votre propre compte.');
            Flight::redirect('/comptes');
            return;
        }

        if (!Utilisateur::supprimerLogiquement($id, $administrateur['id'])) {
            Flash::erreur('Compte introuvable ou suppression refusée. Le dernier administrateur doit rester actif.');
            Flight::redirect('/comptes');
            return;
        }

        Flash::succes('Compte supprimé.');
        Journal::ajouter('suppression', 'utilisateur', $id);
        Flight::redirect('/comptes');
    }

    public static function restaurer($id)
    {
        Auth::exigerRole('admin');

        if (!Utilisateur::restaurer((int) $id)) {
            Flash::erreur('Compte introuvable ou déjà actif.');
        } else {
            Flash::succes('Compte restauré.');
            Journal::ajouter('restauration', 'utilisateur', (int) $id);
        }

        Flight::redirect('/comptes?etat=supprimes');
    }

    public static function supprimerDefinitivement($id)
    {
        Auth::exigerRole('admin');
        $resultat = Utilisateur::supprimerDefinitivement((int) $id);
        if ($resultat === 'supprime') {
            Flash::succes('Le compte a été supprimé définitivement.');
            Journal::ajouter('suppression_definitive', 'utilisateur', (int) $id);
        } elseif ($resultat === 'historique') {
            Flash::erreur('Ce compte est conservé, car il est associé à l’historique des emprunts.');
        } else {
            Flash::erreur('Compte introuvable dans la corbeille.');
        }
        Flight::redirect('/comptes?etat=supprimes');
    }

    private static function donneesPost()
    {
        $texte = function ($champ) {
            $valeur = $_POST[$champ] ?? '';
            return is_string($valeur) ? trim($valeur) : '';
        };
        $password = $_POST['password'] ?? '';
        $idRole = $_POST['id_role'] ?? null;
        return array(
            'nom' => $texte('nom'),
            'prenom' => $texte('prenom'),
            'email' => $texte('email'),
            'id_role' => is_scalar($idRole) ? (int) $idRole : 0,
            'password' => is_string($password) ? $password : '',
        );
    }

    private static function donneesValides($donnees, $avecMotDePasse)
    {
        $valide = $donnees['nom'] !== ''
            && $donnees['prenom'] !== ''
            && filter_var($donnees['email'], FILTER_VALIDATE_EMAIL);

        if ($avecMotDePasse) {
            $longueur = preg_match_all('/./us', $donnees['password']);
            $motDePasse = $donnees['password'];
            $valide = $valide
                && $longueur !== false
                && $longueur >= 6
                && preg_match('/\p{Lu}/u', $motDePasse) === 1
                && preg_match('/\p{Ll}/u', $motDePasse) === 1
                && preg_match('/\d/u', $motDePasse) === 1
                && preg_match('/[^\p{L}\p{N}\s]/u', $motDePasse) === 1;
        }

        return (bool) $valide;
    }

    private static function saisieSansMotDePasse($donnees)
    {
        return array(
            'nom' => $donnees['nom'],
            'prenom' => $donnees['prenom'],
            'email' => $donnees['email'],
            'id_role' => $donnees['id_role'],
        );
    }
}
