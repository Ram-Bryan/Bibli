<?php

class Jeton
{
    public static function creer($idUtilisateur)
    {
        $pdo = Flight::db();
        $brut = bin2hex(random_bytes(32));
        $pdo->beginTransaction();
        try {
            $invalider = $pdo->prepare("UPDATE jeton SET utilise_le = datetime('now') WHERE id_utilisateur = :id AND utilise_le IS NULL");
            $invalider->execute(array('id' => (int) $idUtilisateur));
            $insert = $pdo->prepare("INSERT INTO jeton (id_utilisateur, jeton_hash, expire_le) VALUES (:id, :hash, datetime('now', '+1 hour'))");
            $insert->execute(array('id' => (int) $idUtilisateur, 'hash' => hash('sha256', $brut)));
            $pdo->commit();
            return $brut;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public static function verifier($brut)
    {
        if (!is_string($brut) || !preg_match('/\A[a-f0-9]{64}\z/', $brut)) return null;
        $requete = Flight::db()->prepare("SELECT id, id_utilisateur, expire_le FROM jeton WHERE jeton_hash = :hash AND utilise_le IS NULL AND expire_le > datetime('now') LIMIT 1");
        $requete->execute(array('hash' => hash('sha256', $brut)));
        return $requete->fetch() ?: null;
    }

    public static function consommer($brut)
    {
        if (!is_string($brut) || !preg_match('/\A[a-f0-9]{64}\z/', $brut)) return false;
        $requete = Flight::db()->prepare("UPDATE jeton SET utilise_le = datetime('now') WHERE jeton_hash = :hash AND utilise_le IS NULL AND expire_le > datetime('now')");
        $requete->execute(array('hash' => hash('sha256', $brut)));
        return $requete->rowCount() === 1;
    }
}
