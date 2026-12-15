<?php

class EmpruntControllerV1
{
    public static function lister(): void
    {
        if (self::exigerRoleApi('utilisateur') === null) return;

        $resultat = Emprunt::lister('tous', '', 1, 'date', 'DESC', null, 0);
        $emprunts = array_map(
            [EmpruntPresenterV1::class, 'presenter'],
            $resultat['elements']
        );

        Reponse::ok($emprunts);
    }

    public static function lire($id): void
    {
        if (self::exigerRoleApi('utilisateur') === null) return;

        $emprunt = Emprunt::trouver($id);
        if (!$emprunt) {
            Reponse::erreur('Emprunt introuvable', 404);
            return;
        }

        Reponse::ok(EmpruntPresenterV1::presenter($emprunt, true));
    }

    public static function creer(): void
    {
        $utilisateur = self::exigerRoleApi('utilisateur');
        if ($utilisateur === null) return;

        $donnees = self::lireDonneesJson();
        if ($donnees === null) return;

        $erreurs = Emprunt::valider($donnees);
        if ($erreurs) {
            self::erreurValidation($erreurs);
            return;
        }

        try {
            $id = Emprunt::creer(
                $donnees['id_client'],
                $donnees['livres'],
                (int) $utilisateur['id']
            );
        } catch (InvalidArgumentException $exception) {
            Reponse::erreur($exception->getMessage(), 400);
            return;
        } catch (DomainException $exception) {
            Reponse::erreur($exception->getMessage(), 409);
            return;
        } catch (PDOException $exception) {
            $messageSql = $exception->getMessage();
            $erreurSqlite = (int) ($exception->errorInfo[1] ?? 0);
            if (strpos($messageSql, 'idx_un_emprunt_en_cours') !== false
                || (strpos($messageSql, 'emprunt_fille.id_livre') !== false && $erreurSqlite === 19)) {
                Reponse::erreur('Un livre vient d’être emprunté par un autre utilisateur.', 409);
                return;
            }
            throw $exception;
        }

        $emprunt = Emprunt::trouver($id);
        Flight::response()->header('Location', '/api/v1/emprunts/' . $id);
        Reponse::ok(EmpruntPresenterV1::presenter($emprunt, true), 201);
    }

    public static function modifier($id): void
    {
        $utilisateur = self::exigerRoleApi('gestionnaire');
        if ($utilisateur === null) return;

        $emprunt = Emprunt::trouver($id);
        if (!$emprunt) {
            Reponse::erreur('Emprunt introuvable', 404);
            return;
        }

        if (Emprunt::estTermine((int) $id)) {
            Reponse::erreur('Un emprunt terminé ne peut pas être modifié.', 409);
            return;
        }

        $donnees = self::lireDonneesJson();
        if ($donnees === null) return;

        $erreurs = Emprunt::valider($donnees, (int) $id);
        if ($erreurs) {
            self::erreurValidation($erreurs);
            return;
        }

        try {
            $modifie = Emprunt::modifier((int) $id, $donnees, (int) $utilisateur['id']);
        } catch (DomainException $exception) {
            Reponse::erreur($exception->getMessage(), 409);
            return;
        } catch (InvalidArgumentException $exception) {
            $erreurs = Emprunt::valider($donnees, (int) $id);
            if (isset($erreurs['emprunt'])) {
                $empruntExiste = Emprunt::trouver($id) !== null;
                Reponse::erreur($empruntExiste ? 'Un emprunt terminé ne peut pas être modifié.' : 'Emprunt introuvable', $empruntExiste ? 409 : 404);
                return;
            }
            self::erreurValidation($erreurs ?: ['emprunt' => $exception->getMessage()]);
            return;
        }
        if (!$modifie) {
            Reponse::erreur('Emprunt introuvable', 404);
            return;
        }

        $emprunt = Emprunt::trouver($id);
        Reponse::ok(EmpruntPresenterV1::presenter($emprunt, true));
    }

    public static function supprimer($id): void
    {
        $utilisateur = self::exigerRoleApi('gestionnaire');
        if ($utilisateur === null) return;

        $emprunt = Emprunt::trouver($id);
        if (!$emprunt) {
            Reponse::erreur('Emprunt introuvable', 404);
            return;
        }

        if (Emprunt::estTermine((int) $id)) {
            Reponse::erreur('Un emprunt terminé ne peut pas être annulé.', 409);
            return;
        }

        $resultat = Emprunt::annuler((int) $id, (int) $utilisateur['id']);
        if ($resultat === 'introuvable') {
            Reponse::erreur('Emprunt introuvable', 404);
            return;
        }
        if ($resultat !== 'annule') {
            Reponse::erreur('Cet emprunt ne peut pas être annulé dans son état actuel.', 409);
            return;
        }

        Flight::response()->status(204);
    }

    private static function lireDonneesJson(): ?array
    {
        $requete = Flight::request();
        if (stripos($requete->type, 'application/json') !== 0 || $requete->length > 65536) {
            Reponse::erreur('Corps JSON invalide', 400);
            return null;
        }

        $corps = $requete->getBody();
        if (strlen($corps) > 65536) {
            Reponse::erreur('Corps JSON invalide', 400);
            return null;
        }
        $donnees = json_decode($corps);
        if ($corps === '' || json_last_error() !== JSON_ERROR_NONE || !($donnees instanceof stdClass)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return null;
        }

        return get_object_vars($donnees);
    }

    private static function erreurValidation(array $erreurs): void
    {
        $champ = (string) array_key_first($erreurs);
        Reponse::erreur($champ . ' : ' . $erreurs[$champ], 400);
    }

    private static function exigerRoleApi(string $roleMinimum): ?array
    {
        $utilisateur = Auth::utilisateur();
        if (!$utilisateur) {
            Reponse::erreur('Authentification requise', 401);
            return null;
        }

        if (empty($utilisateur['email_verifie_le'])) {
            Reponse::erreur('Adresse e-mail non vérifiée', 403);
            return null;
        }

        $niveaux = ['utilisateur' => 1, 'gestionnaire' => 2, 'admin' => 3];
        $niveauUtilisateur = $niveaux[$utilisateur['role_code'] ?? ''] ?? 0;
        if ($niveauUtilisateur < ($niveaux[$roleMinimum] ?? PHP_INT_MAX)) {
            Reponse::erreur('Accès interdit', 403);
            return null;
        }

        return $utilisateur;
    }
}
