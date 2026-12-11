<?php

class Jeton
{
    public static function demandeAutorisee($email)
    {
        $pdo = Flight::db();
        $empreinteEmail = hash('sha256', strtolower(trim((string) $email)));
        $maximum = max(1, (int) Parametre::get('max_demandes_reinitialisation', 3));
        $fenetreMinutes = max(1, (int) Parametre::get('fenetre_demandes_reinitialisation_minutes', 15));

        try {
            $pdo->beginTransaction();

            $nettoyer = $pdo->prepare("DELETE FROM demande_reinitialisation WHERE cree_le < datetime('now', '-1 day')");
            $nettoyer->execute();

            $ajouter = $pdo->prepare(
                'INSERT INTO demande_reinitialisation (email_hash) VALUES (:email_hash)'
            );
            $ajouter->execute(array('email_hash' => $empreinteEmail));
            $idDemande = (int) $pdo->lastInsertId();

            $compterEmail = $pdo->prepare(
                "SELECT COUNT(*) FROM demande_reinitialisation
                 WHERE email_hash = :email_hash AND cree_le >= datetime('now', :fenetre)"
            );
            $compterEmail->execute(array(
                'email_hash' => $empreinteEmail,
                'fenetre' => '-' . $fenetreMinutes . ' minutes',
            ));

            $autorisee = (int) $compterEmail->fetchColumn() <= $maximum;

            if (!$autorisee) {
                $supprimer = $pdo->prepare('DELETE FROM demande_reinitialisation WHERE id = :id');
                $supprimer->execute(array('id' => $idDemande));
            }

            $pdo->commit();
            return $autorisee;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public static function creer($idUtilisateur, $type = 'reset_mdp', $emailCible = null, $duree = '+1 hour')
    {
        if (!in_array($type, array('reset_mdp', 'verif_email', 'changement_email'), true)) {
            throw new InvalidArgumentException('Type de jeton invalide.');
        }

        $pdo = Flight::db();
        $jeton = bin2hex(random_bytes(32));
        $pdo->beginTransaction();

        try {
            $invalider = $pdo->prepare("UPDATE jeton SET utilise_le = datetime('now') WHERE id_utilisateur = :id AND type = :type AND utilise_le IS NULL");
            $invalider->execute(array('id' => (int) $idUtilisateur, 'type' => $type));

            $ajouter = $pdo->prepare("INSERT INTO jeton (id_utilisateur, type, email_cible, jeton_hash, cree_le, expire_le)
                                      VALUES (:id, :type, :email_cible, :hash, datetime('now'), datetime('now', :duree))");
            $ajouter->execute(array(
                'id' => (int) $idUtilisateur,
                'type' => $type,
                'email_cible' => $emailCible !== null ? trim($emailCible) : null,
                'hash' => hash('sha256', $jeton),
                'duree' => $duree,
            ));

            $pdo->commit();
            return $jeton;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public static function verifier($jeton, $type = null)
    {
        if (!is_string($jeton) || !preg_match('/\A[a-f0-9]{64}\z/', $jeton)) return null;

        $sql = "SELECT id, id_utilisateur, type, email_cible
                FROM jeton
                WHERE jeton_hash = :hash
                  AND utilise_le IS NULL
                  AND expire_le > datetime('now')";
        $parametres = array('hash' => hash('sha256', $jeton));
        if ($type !== null) {
            $sql .= ' AND type = :type';
            $parametres['type'] = $type;
        }
        $sql .= ' LIMIT 1';

        $requete = Flight::db()->prepare($sql);
        $requete->execute($parametres);
        return $requete->fetch() ?: null;
    }

    public static function consommer($jeton, $type = null)
    {
        if (!is_string($jeton) || !preg_match('/\A[a-f0-9]{64}\z/', $jeton)) return false;

        $sql = "UPDATE jeton SET utilise_le = datetime('now')
                WHERE jeton_hash = :hash
                  AND utilise_le IS NULL
                  AND expire_le > datetime('now')";
        $parametres = array('hash' => hash('sha256', $jeton));
        if ($type !== null) {
            $sql .= ' AND type = :type';
            $parametres['type'] = $type;
        }

        $requete = Flight::db()->prepare($sql);
        $requete->execute($parametres);
        return $requete->rowCount() === 1;
    }

    public static function demandesDerniereHeure($idUtilisateur, $type)
    {
        $requete = Flight::db()->prepare("SELECT COUNT(*) FROM jeton
                                           WHERE id_utilisateur = :id
                                             AND type = :type
                                             AND cree_le > datetime('now', '-1 hour')");
        $requete->execute(array('id' => (int) $idUtilisateur, 'type' => $type));
        return (int) $requete->fetchColumn();
    }

    public static function emailChangeEnAttente($idUtilisateur)
    {
        $requete = Flight::db()->prepare("SELECT email_cible FROM jeton
                                           WHERE id_utilisateur = :id
                                             AND type = 'changement_email'
                                             AND utilise_le IS NULL
                                             AND expire_le > datetime('now')
                                           ORDER BY cree_le DESC LIMIT 1");
        $requete->execute(array('id' => (int) $idUtilisateur));
        $email = $requete->fetchColumn();
        return $email !== false ? (string) $email : null;
    }
}