<?php

class Idempotence
{
    public static function nouveauJeton()
    {
        return bin2hex(random_bytes(32));
    }

    public static function jetonValide($jeton)
    {
        return is_string($jeton) && preg_match('/\A[a-f0-9]{64}\z/', $jeton) === 1;
    }

    public static function resultatExistant($jeton, $operation, $donnees)
    {
        self::validerJeton($jeton);
        $requete = Flight::db()->prepare(
            'SELECT operation, scope_hash, donnees_hash, resultat_id
             FROM requete_idempotente WHERE cle_hash = :cle_hash'
        );
        $requete->execute(['cle_hash' => hash('sha256', $jeton)]);
        $existant = $requete->fetch();

        if (!$existant) return null;
        self::verifierCorrespondance($existant, $operation, $donnees);

        return ['id' => (int) $existant['resultat_id'], 'rejoue' => true];
    }

    public static function executer($jeton, $operation, $donnees, $traitement)
    {
        self::validerJeton($jeton);
        $pdo = Flight::db();
        $cleHash = hash('sha256', $jeton);
        $scopeHash = self::scopeHash();
        $donneesHash = self::empreinte($donnees);
        $transactionLocale = !$pdo->inTransaction();

        if ($transactionLocale) $pdo->beginTransaction();

        try {
            $requete = $pdo->prepare(
                'INSERT OR IGNORE INTO requete_idempotente
                    (cle_hash, operation, scope_hash, donnees_hash, resultat_id)
                 VALUES (:cle_hash, :operation, :scope_hash, :donnees_hash, 0)'
            );
            $requete->execute([
                'cle_hash' => $cleHash,
                'operation' => $operation,
                'scope_hash' => $scopeHash,
                'donnees_hash' => $donneesHash,
            ]);

            $rejoue = $requete->rowCount() === 0;
            if ($rejoue) {
                $lecture = $pdo->prepare(
                    'SELECT operation, scope_hash, donnees_hash, resultat_id
                     FROM requete_idempotente WHERE cle_hash = :cle_hash'
                );
                $lecture->execute(['cle_hash' => $cleHash]);
                $existant = $lecture->fetch();
                if (!$existant) throw new RuntimeException('Impossible de vérifier cette demande.');
                self::verifierCorrespondance($existant, $operation, $donnees);
                $resultatId = (int) $existant['resultat_id'];
            } else {
                $resultatId = (int) $traitement();
                if ($resultatId < 1) throw new RuntimeException('La création n’a pas retourné d’identifiant valide.');

                $miseAJour = $pdo->prepare(
                    'UPDATE requete_idempotente SET resultat_id = :resultat_id WHERE cle_hash = :cle_hash'
                );
                $miseAJour->execute(['resultat_id' => $resultatId, 'cle_hash' => $cleHash]);
            }

            if ($transactionLocale) $pdo->commit();
            return ['id' => $resultatId, 'rejoue' => $rejoue];
        } catch (Throwable $exception) {
            if ($transactionLocale && $pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    private static function validerJeton($jeton)
    {
        if (!self::jetonValide($jeton)) {
            throw new InvalidArgumentException('Le formulaire a expiré. Rechargez-le avant de réessayer.');
        }
    }

    private static function verifierCorrespondance($existant, $operation, $donnees)
    {
        if ($existant['operation'] !== $operation
            || !hash_equals($existant['scope_hash'], self::scopeHash())
            || !hash_equals($existant['donnees_hash'], self::empreinte($donnees))) {
            throw new DomainException('Cette clé de demande a déjà été utilisée avec d’autres données.');
        }
    }

    private static function scopeHash()
    {
        return hash('sha256', 'session:' . session_id());
    }

    private static function empreinte($donnees)
    {
        $json = json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) throw new InvalidArgumentException('Les données du formulaire ne sont pas valides.');

        return hash('sha256', $json);
    }
}