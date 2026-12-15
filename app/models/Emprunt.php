<?php

class Emprunt
{
    public static function compterLivresEnCours($idClient)
    {
        $sql = 'SELECT COUNT(*)
                FROM emprunt_fille ef
                JOIN emprunt e ON e.id = ef.id_emprunt
                WHERE e.id_client = :id_client AND ef.rendu_le IS NULL';
        $requete = Flight::db()->prepare($sql);
        $requete->execute(['id_client' => (int) $idClient]);

        return (int) $requete->fetchColumn();
    }

    public static function lister($filtre = 'tous', $recherche = '', $page = 1, $tri = 'date', $sens = 'DESC')
    {
        self::synchroniserRetards();
        $page = max(1, (int) $page);
        $parPage = 20;
        $trisAutorises = [
            'date' => 'e.emprunte_le',
            'client' => 'c.nom COLLATE NOCASE',
            'livres' => 'nombre_livres',
            'echeance' => 'prochain_retour',
            'statut' => 'statut_tri',
        ];
        if (!isset($trisAutorises[$tri])) $tri = 'date';
        $sens = strtoupper($sens) === 'ASC' ? 'ASC' : 'DESC';

        $conditions = [];
        $parametres = [];

        if ($recherche !== '') {
            $conditions[] = '(c.nom LIKE :recherche OR c.prenom LIKE :recherche OR EXISTS (
                SELECT 1 FROM emprunt_fille ef_recherche
                JOIN livre l_recherche ON l_recherche.id = ef_recherche.id_livre
                WHERE ef_recherche.id_emprunt = e.id AND l_recherche.titre LIKE :recherche
            ))';
            $parametres['recherche'] = '%' . $recherche . '%';
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $having = '';
        if ($filtre === 'cours') {
            $having = 'HAVING SUM(CASE WHEN ef.rendu_le IS NULL THEN 1 ELSE 0 END) > 0
                      AND MIN(CASE WHEN ef.rendu_le IS NULL THEN ef.retour_prevu_le END) >= date("now")';
        } elseif ($filtre === 'retard') {
            $having = 'HAVING SUM(CASE WHEN ef.rendu_le IS NULL THEN 1 ELSE 0 END) > 0
                      AND MIN(CASE WHEN ef.rendu_le IS NULL THEN ef.retour_prevu_le END) < date("now")';
        } elseif ($filtre === 'rendus') {
            $having = 'HAVING SUM(CASE WHEN ef.rendu_le IS NULL THEN 1 ELSE 0 END) = 0';
        }

        $sql = 'SELECT COUNT(*) FROM (
                SELECT e.id
                FROM emprunt e
                JOIN emprunt_fille ef ON ef.id_emprunt = e.id
                JOIN client c ON c.id = e.id_client
                ' . $where . '
                GROUP BY e.id ' . $having . '
                ) AS emprunts_filtres';
        $requete = Flight::db()->prepare($sql);
        $requete->execute($parametres);
        $total = (int) $requete->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $parPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $parPage;

        $sql = 'SELECT e.id, e.emprunte_le,
                       c.nom AS client_nom, c.prenom AS client_prenom,
                       COUNT(ef.id) AS nombre_livres,
                       SUM(CASE WHEN ef.rendu_le IS NULL THEN 1 ELSE 0 END) AS livres_en_cours,
                       MIN(CASE WHEN ef.rendu_le IS NULL THEN ef.retour_prevu_le END) AS prochain_retour,
                       CASE
                           WHEN SUM(CASE WHEN ef.rendu_le IS NULL THEN 1 ELSE 0 END) = 0 THEN 0
                           WHEN MIN(CASE WHEN ef.rendu_le IS NULL THEN ef.retour_prevu_le END) < date("now") THEN 1
                           ELSE 2
                       END AS statut_tri
                FROM emprunt e
                JOIN emprunt_fille ef ON ef.id_emprunt = e.id
                JOIN client c ON c.id = e.id_client
                JOIN livre l ON l.id = ef.id_livre
                ' . $where . '
                GROUP BY e.id, e.emprunte_le, c.nom, c.prenom
                ' . $having . '
                ORDER BY ' . $trisAutorises[$tri] . ' ' . $sens . ', e.id DESC
                LIMIT :limite OFFSET :decalage';

        $requete = Flight::db()->prepare($sql);
        foreach ($parametres as $nom => $valeur) {
            $requete->bindValue($nom, $valeur, PDO::PARAM_STR);
        }
        $requete->bindValue('limite', $parPage, PDO::PARAM_INT);
        $requete->bindValue('decalage', $offset, PDO::PARAM_INT);
        $requete->execute();

        return [
            'elements' => $requete->fetchAll(),
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
        ];
    }

    public static function trouverParId($id)
    {
        self::synchroniserRetards();
        $sql = 'SELECT e.id, e.emprunte_le,
                       c.id AS id_client, c.nom AS client_nom, c.prenom AS client_prenom,
                       u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom,
                       ef.id AS ligne_id, ef.retour_prevu_le, ef.rendu_le,
                       l.id AS id_livre, l.titre, l.isbn, a.nom AS auteur
                FROM emprunt e
                JOIN client c ON c.id = e.id_client
                JOIN utilisateur u ON u.id = e.id_utilisateur
                LEFT JOIN emprunt_fille ef ON ef.id_emprunt = e.id
                LEFT JOIN livre l ON l.id = ef.id_livre
                LEFT JOIN auteur a ON a.id = l.id_auteur
                WHERE e.id = :id
                ORDER BY ef.id';
        $requete = Flight::db()->prepare($sql);
        $requete->execute(['id' => (int) $id]);
        $resultats = $requete->fetchAll();

        if (!$resultats) return null;

        $emprunt = [
            'id' => (int) $resultats[0]['id'],
            'emprunte_le' => $resultats[0]['emprunte_le'],
            'id_client' => (int) $resultats[0]['id_client'],
            'client_nom' => $resultats[0]['client_nom'],
            'client_prenom' => $resultats[0]['client_prenom'],
            'utilisateur_nom' => $resultats[0]['utilisateur_nom'],
            'utilisateur_prenom' => $resultats[0]['utilisateur_prenom'],
            'lignes' => [],
        ];
        foreach ($resultats as $ligne) {
            if ($ligne['ligne_id'] === null) continue;
            $emprunt['lignes'][] = [
                'id' => (int) $ligne['ligne_id'],
                'retour_prevu_le' => $ligne['retour_prevu_le'],
                'rendu_le' => $ligne['rendu_le'],
                'id_livre' => (int) $ligne['id_livre'],
                'titre' => $ligne['titre'],
                'isbn' => $ligne['isbn'],
                'auteur' => $ligne['auteur'],
            ];
        }
        return $emprunt;
    }

    public static function historiqueStatuts($idEmprunt)
    {
        $requete = Flight::db()->prepare(
            'SELECT h.livre_titre, h.ancien_statut, h.nouveau_statut, h.cree_le,
                    u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom
             FROM historique_statut_emprunt h
             LEFT JOIN utilisateur u ON u.id = h.id_utilisateur
             WHERE h.id_emprunt = :id
             ORDER BY h.cree_le ASC, h.id ASC'
        );
        $requete->execute(['id' => (int) $idEmprunt]);
        return $requete->fetchAll();
    }

    public static function synchroniserRetards()
    {
        $pdo = Flight::db();
        $lignes = $pdo->query(
            "SELECT ef.id, ef.id_emprunt, ef.retour_prevu_le, l.titre,
                    datetime(ef.retour_prevu_le, '+1 day') AS date_retard
             FROM emprunt_fille ef
             JOIN livre l ON l.id = ef.id_livre
             WHERE ef.rendu_le IS NULL AND ef.retour_prevu_le < date('now')
               AND NOT EXISTS (
                   SELECT 1 FROM historique_statut_emprunt h
                   WHERE h.id_ligne_emprunt = ef.id AND h.nouveau_statut = 'en_retard'
               )"
        )->fetchAll();

        if (!$lignes) return;

        $pdo->beginTransaction();
        try {
            foreach ($lignes as $ligne) {
                self::enregistrerTransition(
                    (int) $ligne['id_emprunt'],
                    (int) $ligne['id'],
                    $ligne['titre'],
                    'en_cours',
                    'en_retard',
                    null,
                    $ligne['date_retard']
                );
            }
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    private static function enregistrerTransition($idEmprunt, $idLigne, $titre, $ancien, $nouveau, $idUtilisateur, $date = null)
    {
        $requete = Flight::db()->prepare(
            'INSERT INTO historique_statut_emprunt
                (id_emprunt, id_ligne_emprunt, livre_titre, ancien_statut, nouveau_statut, id_utilisateur, cree_le)
             VALUES (:emprunt, :ligne, :titre, :ancien, :nouveau, :utilisateur, COALESCE(:date, datetime("now")))'
        );
        $requete->execute([
            'emprunt' => (int) $idEmprunt,
            'ligne' => $idLigne !== null ? (int) $idLigne : null,
            'titre' => $titre,
            'ancien' => $ancien,
            'nouveau' => $nouveau,
            'utilisateur' => $idUtilisateur !== null ? (int) $idUtilisateur : null,
            'date' => $date,
        ]);
    }

    public static function historiqueLivre($idLivre)
    {
        $sql = 'SELECT ef.id, e.id AS id_emprunt, e.emprunte_le,
                       c.id AS id_client, c.nom AS client_nom, c.prenom AS client_prenom,
                       ef.retour_prevu_le, ef.rendu_le
                FROM emprunt_fille ef
                JOIN emprunt e ON e.id = ef.id_emprunt
                JOIN client c ON c.id = e.id_client
                WHERE ef.id_livre = :id_livre
                ORDER BY e.emprunte_le DESC, e.id DESC, ef.id DESC';
        $requete = Flight::db()->prepare($sql);
        $requete->execute(['id_livre' => (int) $idLivre]);

        return $requete->fetchAll();
    }

    public static function clients()
    {
        $sql = 'SELECT id, nom, prenom
                FROM client
                WHERE supprime_le IS NULL
                ORDER BY nom, prenom';
        return Flight::db()->query($sql)->fetchAll();
    }

    public static function livresDisponibles()
    {
        $sql = 'SELECT l.id, l.titre, l.isbn, a.nom AS auteur
                FROM livre l
                JOIN auteur a ON a.id = l.id_auteur
                WHERE l.supprime_le IS NULL
                  AND NOT EXISTS (
                      SELECT 1
                      FROM emprunt_fille ef
                      WHERE ef.id_livre = l.id AND ef.rendu_le IS NULL
                  )
                ORDER BY l.titre';
        return Flight::db()->query($sql)->fetchAll();
    }

    public static function creer($idClient, $idLivres)
    {
        $pdo = Flight::db();
        $transactionLocale = !$pdo->inTransaction();
        if ($transactionLocale) $pdo->beginTransaction();

        try {
            $requete = $pdo->prepare('SELECT id FROM client WHERE id = :id AND supprime_le IS NULL');
            $requete->execute(['id' => (int) $idClient]);
            if (!$requete->fetch()) {
                throw new Exception('Client introuvable.');
            }

            $dejaEnCours = self::compterLivresEnCours($idClient);
            $maximum = (int) Parametre::get('max_livres_client', 3);

            if ($dejaEnCours + count($idLivres) > $maximum) {
                throw new Exception('Ce client a atteint le nombre maximum de livres empruntés.');
            }

            $utilisateur = Auth::utilisateur();
            $requete = $pdo->prepare('INSERT INTO emprunt (id_client, id_utilisateur) VALUES (:client, :utilisateur)');
            $requete->execute([
                'client' => (int) $idClient,
                'utilisateur' => (int) $utilisateur['id'],
            ]);
            $idEmprunt = (int) $pdo->lastInsertId();

            $duree = (int) Parametre::get('duree_pret_jours', 14);
            $requete = $pdo->prepare('INSERT INTO emprunt_fille
                                      (id_emprunt, id_livre, retour_prevu_le)
                                      VALUES (:emprunt, :livre, date("now", :duree))');

            foreach ($idLivres as $idLivre) {
                $livre = $pdo->prepare('SELECT id, titre FROM livre
                                        WHERE id = :id AND supprime_le IS NULL
                                          AND NOT EXISTS (
                                              SELECT 1 FROM emprunt_fille
                                              WHERE id_livre = :id AND rendu_le IS NULL
                                          )');
                $livre->execute(['id' => (int) $idLivre]);
                $informationLivre = $livre->fetch();
                if (!$informationLivre) {
                    throw new Exception('Un des livres sélectionnés n’est plus disponible.');
                }

                $requete->execute([
                    'emprunt' => $idEmprunt,
                    'livre' => (int) $idLivre,
                    'duree' => '+' . $duree . ' days',
                ]);
                self::enregistrerTransition(
                    $idEmprunt,
                    (int) $pdo->lastInsertId(),
                    $informationLivre['titre'],
                    null,
                    'en_cours',
                    (int) $utilisateur['id']
                );
            }

            if ($transactionLocale) $pdo->commit();
            return $idEmprunt;
        } catch (Exception $exception) {
            if ($transactionLocale && $pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public static function rendre($idLigne)
    {
        self::synchroniserRetards();
        $pdo = Flight::db();
        $pdo->beginTransaction();
        try {
            $requete = $pdo->prepare('SELECT ef.id_emprunt, ef.retour_prevu_le, l.titre
                                      FROM emprunt_fille ef JOIN livre l ON l.id = ef.id_livre
                                      WHERE ef.id = :id AND ef.rendu_le IS NULL');
            $requete->execute(['id' => (int) $idLigne]);
            $ligne = $requete->fetch();
            if (!$ligne) {
                $pdo->rollBack();
                return false;
            }

            $requete = $pdo->prepare('UPDATE emprunt_fille
                                      SET rendu_le = datetime("now")
                                      WHERE id = :id AND rendu_le IS NULL');
            $requete->execute(['id' => (int) $idLigne]);
            if ($requete->rowCount() !== 1) {
                $pdo->rollBack();
                return false;
            }

            $ancienStatut = $ligne['retour_prevu_le'] < date('Y-m-d') ? 'en_retard' : 'en_cours';
            $utilisateur = Auth::utilisateur();
            self::enregistrerTransition(
                (int) $ligne['id_emprunt'],
                (int) $idLigne,
                $ligne['titre'],
                $ancienStatut,
                'rendu',
                $utilisateur ? (int) $utilisateur['id'] : null
            );
            $pdo->commit();
            return (int) $ligne['id_emprunt'];
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public static function annuler($idEmprunt)
    {
        self::synchroniserRetards();
        $pdo = Flight::db();
        $pdo->beginTransaction();
        try {
            $lignes = $pdo->prepare('SELECT ef.id, l.titre
                                     FROM emprunt_fille ef JOIN livre l ON l.id = ef.id_livre
                                     WHERE ef.id_emprunt = :id');
            $lignes->execute(['id' => (int) $idEmprunt]);
            $lignes = $lignes->fetchAll();

            $requete = $pdo->prepare('DELETE FROM emprunt
                                      WHERE id = :id
                                        AND NOT EXISTS (
                                            SELECT 1 FROM emprunt_fille ef
                                            WHERE ef.id_emprunt = emprunt.id AND ef.rendu_le IS NOT NULL
                                        )
                                        AND NOT EXISTS (
                                            SELECT 1 FROM emprunt_fille ef
                                            WHERE ef.id_emprunt = emprunt.id
                                              AND ef.rendu_le IS NULL AND ef.retour_prevu_le < date("now")
                                        )');
            $requete->execute(['id' => (int) $idEmprunt]);

            if ($requete->rowCount() === 1) {
                $utilisateur = Auth::utilisateur();
                foreach ($lignes as $ligne) {
                    self::enregistrerTransition(
                        (int) $idEmprunt,
                        (int) $ligne['id'],
                        $ligne['titre'],
                        'en_cours',
                        'annule',
                        $utilisateur ? (int) $utilisateur['id'] : null
                    );
                }
                $pdo->commit();
                return 'annule';
            }
            $pdo->rollBack();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }

        $requete = $pdo->prepare('SELECT CASE
                                      WHEN EXISTS (
                                          SELECT 1 FROM emprunt_fille
                                          WHERE id_emprunt = emprunt.id AND rendu_le IS NOT NULL
                                      ) THEN \'deja_rendu\'
                                      WHEN EXISTS (
                                          SELECT 1 FROM emprunt_fille
                                          WHERE id_emprunt = emprunt.id
                                            AND rendu_le IS NULL
                                            AND retour_prevu_le < date("now")
                                      ) THEN \'en_retard\'
                                      ELSE \'introuvable\'
                                  END
                                  FROM emprunt
                                  WHERE id = :id');
        $requete->execute(['id' => (int) $idEmprunt]);

        return $requete->fetchColumn() ?: 'introuvable';
    }

    public static function enRetard()
    {
        $sql = 'SELECT ef.id, ef.retour_prevu_le,
                       l.titre,
                       c.nom AS client_nom, c.prenom AS client_prenom
                FROM emprunt_fille ef
                JOIN emprunt e ON e.id = ef.id_emprunt
                JOIN client c ON c.id = e.id_client
                JOIN livre l ON l.id = ef.id_livre
                WHERE ef.rendu_le IS NULL
                  AND ef.retour_prevu_le < date("now")
                ORDER BY ef.retour_prevu_le';

        return Flight::db()->query($sql)->fetchAll();
    }

    public static function derniers($nombre = 10)
    {
        $requete = Flight::db()->prepare('SELECT e.id, e.emprunte_le,
                                                 c.nom AS client_nom,
                                                 c.prenom AS client_prenom
                                          FROM emprunt e
                                          JOIN client c ON c.id = e.id_client
                                          ORDER BY e.emprunte_le DESC, e.id DESC
                                          LIMIT :nombre');
        $requete->bindValue('nombre', max(1, (int) $nombre), PDO::PARAM_INT);
        $requete->execute();

        return $requete->fetchAll();
    }

    public static function compterPeriode($jours = 30)
    {
        $jours = in_array((int) $jours, [7, 30], true) ? (int) $jours : 30;

        $requete = Flight::db()->prepare('SELECT COUNT(*)
                                          FROM emprunt
                                          WHERE emprunte_le >= datetime("now", :periode)');
        $requete->execute(['periode' => '-' . $jours . ' days']);

        return (int) $requete->fetchColumn();
    }

    public static function parJour($jours = 30)
    {
        $jours = in_array((int) $jours, [7, 30], true) ? (int) $jours : 30;

        $requete = Flight::db()->prepare('SELECT date(emprunte_le) AS jour, COUNT(*) AS total
                                          FROM emprunt
                                          WHERE emprunte_le >= datetime("now", :periode)
                                          GROUP BY date(emprunte_le)
                                          ORDER BY jour');
        $requete->execute(['periode' => '-' . $jours . ' days']);

        return $requete->fetchAll();
    }

    public static function parClient($idClient)
    {
        $sql = 'SELECT e.id, e.emprunte_le,
                       ef.id AS ligne_id,
                       ef.retour_prevu_le,
                       ef.rendu_le,
                       l.id AS livre_id,
                       l.titre
                FROM emprunt e
                JOIN emprunt_fille ef ON ef.id_emprunt = e.id
                JOIN livre l ON l.id = ef.id_livre
                WHERE e.id_client = :id_client
                ORDER BY e.emprunte_le DESC, e.id DESC, ef.id ASC';

        $requete = Flight::db()->prepare($sql);
        $requete->execute(['id_client' => (int) $idClient]);

        return $requete->fetchAll();
    }
}
