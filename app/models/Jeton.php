<?php

class Jeton
{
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
