<?php

class EmpruntControllerV2{
    private const STATUTS = ['en_cours', 'en_retard', 'rendu'];

    public static function lister(): void {
        if (self::exigerRoleApi('utilisateur') === null) return;

        $requete = Flight::request();
        $page = self::entierQuery($requete->query->page ?? 1);
        $limite = self::entierQuery($requete->query->limite ?? 10);
        $statut = $requete->query->statut ?? null;

        if ($page === null || $page < 1 || $limite === null || $limite < 1) {
            Reponse::erreurV2(
                'PARAMETRE_INVALIDE',
                'Les paramètres page et limite doivent être des entiers positifs.'
            );
            return;
        }

        $limite = min($limite, 100);
        if ($statut !== null && (!is_string($statut) || !in_array($statut, self::STATUTS, true))) {
            Reponse::erreurV2(
                'PARAMETRE_INVALIDE',
                'Le statut doit être en_cours, en_retard ou rendu.',
                ['statut' => 'Valeur inconnue.']
            );
            return;
        }

        $resultat = Emprunt::lister(
            $statut ?? 'tous',
            '',
            $page,
            'date',
            'DESC',
            $limite,
            null
        );
        $emprunts = array_map(
            static function (array $emprunt): array {
                return EmpruntPresenterV2::presenter($emprunt, false);
            },
            $resultat['elements']
        );

        Reponse::ok([
            'data' => $emprunts,
            'meta' => [
                'page' => $resultat['page'],
                'limite' => $limite,
                'total' => $resultat['total'],
            ],
        ]);
    }

    public static function lire($id): void {
        if (self::exigerRoleApi('utilisateur') === null) return;

        $emprunt = Emprunt::trouver($id);
        if (!$emprunt) {
            Reponse::erreurV2('INTROUVABLE', 'Emprunt introuvable.', [], 404);
            return;
        }

        Reponse::ok(EmpruntPresenterV2::presenter($emprunt, true));
    }

    public static function creer(): void {
        $utilisateur = self::exigerRoleApi('utilisateur');
        if ($utilisateur === null) return;

        $donnees = self::lireDonneesJson();
        if ($donnees === null) return;

        $erreurs = Emprunt::valider($donnees);
        if ($erreurs) {
            Reponse::erreurV2('VALIDATION', 'Les données de l’emprunt sont invalides.', $erreurs);
            return;
        }

        try {
            $id = Emprunt::creer(
                $donnees['id_client'],
                $donnees['livres'],
                (int) $utilisateur['id']
            );
        } catch (InvalidArgumentException $exception) {
            Reponse::erreurV2('VALIDATION', $exception->getMessage());
            return;
        } catch (DomainException $exception) {
            Reponse::erreurV2('CONFLIT', $exception->getMessage(), [], 409);
            return;
        } catch (PDOException $exception) {
            $messageSql = $exception->getMessage();
            $erreurSqlite = (int) ($exception->errorInfo[1] ?? 0);
            if (strpos($messageSql, 'idx_un_emprunt_en_cours') !== false
                || (strpos($messageSql, 'emprunt_fille.id_livre') !== false && $erreurSqlite === 19)) {
                Reponse::erreurV2(
                    'CONFLIT',
                    'Un livre vient d’être emprunté par un autre utilisateur.',
                    [],
                    409
                );
                return;
            }
            throw $exception;
        }

        $emprunt = Emprunt::trouver($id);
        Flight::response()->header('Location', '/api/v2/emprunts/' . $id);
        Reponse::ok(EmpruntPresenterV2::presenter($emprunt, true), 201);
    }

    public static function modifier($id): void {
        $utilisateur = self::exigerRoleApi('gestionnaire');
        if ($utilisateur === null) return;

        $emprunt = Emprunt::trouver($id);
        if (!$emprunt) {
            Reponse::erreurV2('INTROUVABLE', 'Emprunt introuvable.', [], 404);
            return;
        }
        if (Emprunt::estTermine((int) $id)) {
            Reponse::erreurV2('CONFLIT', 'Un emprunt terminé ne peut pas être modifié.', [], 409);
            return;
        }

        $donnees = self::lireDonneesJson();
        if ($donnees === null) return;

        $erreurs = Emprunt::valider($donnees, (int) $id);
        if ($erreurs) {
            Reponse::erreurV2('VALIDATION', 'Les données de l’emprunt sont invalides.', $erreurs);
            return;
        }

        try {
            $modifie = Emprunt::modifier((int) $id, $donnees, (int) $utilisateur['id']);
        } catch (DomainException $exception) {
            Reponse::erreurV2('CONFLIT', $exception->getMessage(), [], 409);
            return;
        } catch (InvalidArgumentException $exception) {
            $erreurs = Emprunt::valider($donnees, (int) $id);
            if (isset($erreurs['emprunt'])) {
                $empruntExiste = Emprunt::trouver($id) !== null;
                Reponse::erreurV2(
                    $empruntExiste ? 'CONFLIT' : 'INTROUVABLE',
                    $empruntExiste ? 'Un emprunt terminé ne peut pas être modifié.' : 'Emprunt introuvable.',
                    [],
                    $empruntExiste ? 409 : 404
                );
                return;
            }
            Reponse::erreurV2(
                'VALIDATION',
                'Les données de l’emprunt sont invalides.',
                $erreurs ?: ['emprunt' => $exception->getMessage()]
            );
            return;
        }
        if (!$modifie) {
            Reponse::erreurV2('INTROUVABLE', 'Emprunt introuvable.', [], 404);
            return;
        }

        $emprunt = Emprunt::trouver($id);
        Reponse::ok(EmpruntPresenterV2::presenter($emprunt, true));
    }

    public static function supprimer($id): void {
        $utilisateur = self::exigerRoleApi('gestionnaire');
        if ($utilisateur === null) return;

        $emprunt = Emprunt::trouver($id);
        if (!$emprunt) {
            Reponse::erreurV2('INTROUVABLE', 'Emprunt introuvable.', [], 404);
            return;
        }
        if (Emprunt::estTermine((int) $id)) {
            Reponse::erreurV2('CONFLIT', 'Un emprunt terminé ne peut pas être annulé.', [], 409);
            return;
        }

        $resultat = Emprunt::annuler((int) $id, (int) $utilisateur['id']);
        if ($resultat === 'introuvable') {
            Reponse::erreurV2('INTROUVABLE', 'Emprunt introuvable.', [], 404);
            return;
        }
        if ($resultat !== 'annule') {
            Reponse::erreurV2(
                'CONFLIT',
                'Cet emprunt ne peut pas être annulé dans son état actuel.',
                [],
                409
            );
            return;
        }

        Flight::response()->status(204);
    }

    private static function lireDonneesJson(): ?array {
        $requete = Flight::request();
        if (stripos($requete->type, 'application/json') !== 0 || $requete->length > 65536) {
            Reponse::erreurV2('VALIDATION', 'Corps JSON invalide.');
            return null;
        }

        $corps = $requete->getBody();
        if (strlen($corps) > 65536) {
            Reponse::erreurV2('VALIDATION', 'Corps JSON invalide.');
            return null;
        }

        $donnees = json_decode($corps);
        if ($corps === '' || json_last_error() !== JSON_ERROR_NONE || !($donnees instanceof stdClass)) {
            Reponse::erreurV2('VALIDATION', 'Corps JSON invalide.');
            return null;
        }

        return get_object_vars($donnees);
    }

    private static function entierQuery($valeur): ?int {
        if (!is_int($valeur) && !is_string($valeur)) return null;
        if (!preg_match('/\A[1-9][0-9]*\z/', (string) $valeur)) return null;

        $entier = filter_var($valeur, FILTER_VALIDATE_INT);
        return $entier === false ? null : (int) $entier;
    }

    private static function exigerRoleApi(string $roleMinimum): ?array {
        $utilisateur = Auth::utilisateur();
        if (!$utilisateur) {
            Reponse::erreurV2('NON_AUTHENTIFIE', 'Authentification requise.', [], 401);
            return null;
        }
        if (empty($utilisateur['email_verifie_le'])) {
            Reponse::erreurV2('EMAIL_NON_VERIFIE', 'Adresse e-mail non vérifiée.', [], 403);
            return null;
        }

        $niveaux = ['utilisateur' => 1, 'gestionnaire' => 2, 'admin' => 3];
        $niveauUtilisateur = $niveaux[$utilisateur['role_code'] ?? ''] ?? 0;
        if ($niveauUtilisateur < ($niveaux[$roleMinimum] ?? PHP_INT_MAX)) {
            Reponse::erreurV2('ACCES_INTERDIT', 'Accès interdit.', [], 403);
            return null;
        }

        return $utilisateur;
    }
}
