<?php

class Jeton
{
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
