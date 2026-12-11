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

    public static function creer($idUtilisateur)
    {
        $pdo = Flight::db();
        $jeton = bin2hex(random_bytes(32));
        $pdo->beginTransaction();

        try {
            $invalider = $pdo->prepare("UPDATE jeton SET utilise_le = datetime('now') WHERE id_utilisateur = :id AND utilise_le IS NULL");
            $invalider->execute(array('id' => (int) $idUtilisateur));

            $ajouter = $pdo->prepare("INSERT INTO jeton (id_utilisateur, jeton_hash, expire_le) VALUES (:id, :hash, datetime('now', '+1 hour'))");
            $ajouter->execute(array(
                'id' => (int) $idUtilisateur,
                'hash' => hash('sha256', $jeton),
            ));

            $pdo->commit();
            return $jeton;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public static function verifier($jeton)
    {
        if (!is_string($jeton) || !preg_match('/\A[a-f0-9]{64}\z/', $jeton)) return null;

        $requete = Flight::db()->prepare("SELECT id, id_utilisateur FROM jeton WHERE jeton_hash = :hash AND utilise_le IS NULL AND expire_le > datetime('now') LIMIT 1");
        $requete->execute(array('hash' => hash('sha256', $jeton)));
        return $requete->fetch() ?: null;
    }

    public static function consommer($jeton)
    {
        if (!is_string($jeton) || !preg_match('/\A[a-f0-9]{64}\z/', $jeton)) return false;

        $requete = Flight::db()->prepare("UPDATE jeton SET utilise_le = datetime('now') WHERE jeton_hash = :hash AND utilise_le IS NULL AND expire_le > datetime('now')");
        $requete->execute(array('hash' => hash('sha256', $jeton)));
        return $requete->rowCount() === 1;
    }
}
