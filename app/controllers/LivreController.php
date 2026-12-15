<?php

class LivreController
{
    public static function liste()
    {
        $utilisateur = Auth::utilisateur();
        $gestionnaire = in_array($utilisateur['role_code'] ?? '', array('gestionnaire', 'admin'), true);
        $etat = self::get('etat') ?: 'actifs';
        if (!$gestionnaire || !in_array($etat, array('actifs', 'supprimes', 'tous'), true)) $etat = 'actifs';
        $filtres = array(
            'q' => self::get('q'), 'categorie' => self::get('categorie'), 'auteur' => self::get('auteur'),
            'statut' => self::get('statut'), 'etat' => $etat, 'tri' => self::get('tri') ?: 'titre',
            'sens' => self::get('sens') ?: 'ASC',
        );
        $page = max(1, (int) self::get('page'));
        $resultat = Livre::lister($filtres, $page);
        Vue::afficher('livres/liste', array_merge($resultat, array(
            'filtres' => $filtres,
            'categories' => Livre::categories(),
            'auteurs' => Livre::auteurs(),
        )), 'Livres');
    }

    public static function formNouveau()
    {
        Auth::exigerRole('gestionnaire');
        Vue::afficher('livres/formulaire', array(
            'livre' => null,
            'categories' => Livre::categories(),
            'auteurs' => Livre::auteurs(),
            'cleIdempotence' => Idempotence::nouveauJeton(),
        ), 'Nouveau livre');
    }

    public static function creer()
    {
        Auth::exigerRole('gestionnaire');
        $donnees = self::donneesPost();
        $cleIdempotence = $_POST['_idempotence'] ?? '';
        try {
            $existant = Idempotence::resultatExistant($cleIdempotence, 'livre.creation', $donnees);
            if ($existant) {
                Flight::redirect('/livres/' . $existant['id']);
                return;
            }
        } catch (Throwable $exception) {
            Flash::erreur('Ce formulaire ne peut plus être utilisé. Rechargez-le avant de réessayer.');
            Flight::redirect('/livres/nouveau');
            return;
        }

        $erreurs = self::valider($donnees);
        if ($donnees['isbn'] !== '' && Livre::isbnExiste($donnees['isbn'])) $erreurs['isbn'] = 'Cet ISBN est déjà utilisé.';
        if ($erreurs) {
            self::retourFormulaire($donnees, $erreurs, '/livres/nouveau');
            return;
        }
        try {
            $resultat = Idempotence::executer($cleIdempotence, 'livre.creation', $donnees, function () use ($donnees) {
                $id = Livre::creer($donnees);
                Journal::ajouter('creation', 'livre', $id);
                return $id;
            });
        } catch (PDOException $exception) {
            self::retourFormulaire($donnees, array('isbn' => 'Cet ISBN est déjà utilisé.'), '/livres/nouveau');
            return;
        } catch (Throwable $exception) {
            Flash::erreur('La création du livre n’a pas pu être confirmée. Rechargez la page avant de réessayer.');
            Flight::redirect('/livres/nouveau');
            return;
        }
        $id = $resultat['id'];
        Flash::garderSaisie(array());
        Flash::succes($resultat['rejoue'] ? 'Cette création avait déjà été effectuée.' : 'Livre créé.');
        Flight::redirect('/livres/' . $id);
    }

    public static function detail($id)
    {
        $livre = Livre::trouverParId((int) $id);
        if (!$livre) { Flight::notFound(); return; }
        $historiqueAccessible = Auth::utilisateur() !== null;
        Vue::afficher('livres/detail', array(
            'livre' => $livre,
            'historique' => $historiqueAccessible ? Emprunt::historiqueLivre((int) $id) : [],
            'historiqueAccessible' => $historiqueAccessible,
        ), $livre['titre']);
    }

    public static function formModifier($id)
    {
        Auth::exigerRole('gestionnaire');
        $livre = Livre::trouverParId((int) $id);
        if (!$livre) { Flight::notFound(); return; }
        Vue::afficher('livres/formulaire', array('livre' => $livre, 'categories' => Livre::categories(), 'auteurs' => Livre::auteurs()), 'Modifier le livre');
    }

    public static function modifier($id)
    {
        Auth::exigerRole('gestionnaire');
        $id = (int) $id;
        $livre = Livre::trouverParId($id);
        if (!$livre) { Flight::notFound(); return; }
        $donnees = self::donneesPost();
        $erreurs = self::valider($donnees);
        if ($donnees['isbn'] !== '' && Livre::isbnExiste($donnees['isbn'], $id)) $erreurs['isbn'] = 'Cet ISBN est déjà utilisé.';
        if ($erreurs) {
            self::retourFormulaire($donnees, $erreurs, '/livres/' . $id . '/modifier');
            return;
        }
        try {
            Livre::modifier($id, $donnees);
        } catch (PDOException $exception) {
            self::retourFormulaire($donnees, array('isbn' => 'Cet ISBN est déjà utilisé.'), '/livres/' . $id . '/modifier');
            return;
        }
        Flash::garderSaisie(array());
        Flash::succes('Livre modifié.');
        Journal::ajouter('modification', 'livre', $id);
        Flight::redirect('/livres/' . $id);
    }

    public static function supprimer($id)
    {
        Auth::exigerRole('gestionnaire');
        $livre = Livre::trouverParId((int) $id);
        if (!$livre) { Flight::notFound(); return; }
        if (!empty($livre['est_emprunte']) || !Livre::supprimer((int) $id)) {
            Flash::erreur('Le livre ne peut pas être supprimé tant qu’il est emprunté.');
            Flight::redirect('/livres/' . (int) $id);
            return;
        }
        Flash::succes('Livre supprimé.');
        Journal::ajouter('suppression', 'livre', (int) $id);
        Flight::redirect('/livres');
    }

    public static function restaurer($id)
    {
        Auth::exigerRole('gestionnaire');
        if (Livre::restaurer((int) $id)) {
            Flash::succes('Livre restauré.');
            Journal::ajouter('restauration', 'livre', (int) $id);
        } else {
            Flash::erreur('Livre introuvable ou déjà actif.');
        }
        Flight::redirect('/livres?etat=supprimes');
    }

    public static function supprimerDefinitivement($id)
    {
        Auth::exigerRole('admin');
        $resultat = Livre::supprimerDefinitivement((int) $id);
        if ($resultat === 'supprime') {
            Flash::succes('Le livre a été supprimé définitivement.');
            Journal::ajouter('suppression_definitive', 'livre', (int) $id);
        } elseif ($resultat === 'historique') {
            Flash::erreur('Ce livre est conservé, car il apparaît dans l’historique des emprunts.');
        } else {
            Flash::erreur('Livre introuvable dans la corbeille.');
        }
        Flight::redirect('/livres?etat=supprimes');
    }

    private static function donneesPost()
    {
        $texte = function ($champ) {
            $valeur = $_POST[$champ] ?? '';
            return is_string($valeur) ? trim($valeur) : '';
        };
        return array(
            'titre' => $texte('titre'), 'auteur' => $texte('auteur'),
            'auteur_existante' => $texte('auteur_existante'),
            'categorie' => $texte('categorie'), 'categorie_existante' => $texte('categorie_existante'),
            'isbn' => $texte('isbn'), 'annee' => $texte('annee'), 'description' => $texte('description'),
        );
    }

    private static function valider(&$donnees)
    {
        $erreurs = array();
        if ($donnees['titre'] === '') $erreurs['titre'] = 'Le titre est obligatoire.';
        if ($donnees['auteur_existante'] === '__nouveau__') {
            $donnees['auteur'] = trim($donnees['auteur']);
            if ($donnees['auteur'] === '') $erreurs['auteur'] = 'Le nom du nouvel auteur est obligatoire.';
        } elseif ($donnees['auteur_existante'] !== '') {
            $auteur = ctype_digit($donnees['auteur_existante'])
                ? Auteur::trouverParId((int) $donnees['auteur_existante'])
                : null;
            if (!$auteur) {
                $erreurs['auteur_existante'] = 'Choisissez un auteur valide.';
                $donnees['auteur'] = '';
            } else {
                $donnees['auteur'] = $auteur['nom'];
            }
        } else {
            $erreurs['auteur_existante'] = 'Choisissez un auteur.';
            $donnees['auteur'] = '';
        }
        if ($donnees['categorie_existante'] === '__nouvelle__') {
            $donnees['categorie'] = trim($donnees['categorie']);
            if ($donnees['categorie'] === '') $erreurs['categorie'] = 'Le nom de la nouvelle catégorie est obligatoire.';
        } elseif ($donnees['categorie_existante'] !== '') {
            $categorie = ctype_digit($donnees['categorie_existante'])
                ? Categorie::trouverParId((int) $donnees['categorie_existante'])
                : null;
            if (!$categorie) {
                $erreurs['categorie_existante'] = 'Choisissez une catégorie valide.';
                $donnees['categorie'] = '';
            } else {
                // Une catégorie existante est la seule source utilisée; une valeur libre envoyée en plus est ignorée.
                $donnees['categorie'] = $categorie['libelle'];
            }
        } else {
            $donnees['categorie'] = '';
        }
        if ($donnees['annee'] !== '' && (!ctype_digit($donnees['annee']) || (int) $donnees['annee'] < 0 || (int) $donnees['annee'] > (int) date('Y') + 1)) $erreurs['annee'] = 'Saisissez une année valide.';
        return $erreurs;
    }

    private static function retourFormulaire($donnees, $erreurs, $url)
    {
        Flash::garderSaisie($donnees);
        Flash::erreursChamps($erreurs);
        Flash::erreur('Vérifiez les champs signalés.');
        Flight::redirect($url);
    }

    private static function get($champ)
    {
        $valeur = $_GET[$champ] ?? '';
        return is_scalar($valeur) ? trim((string) $valeur) : '';
    }
}
