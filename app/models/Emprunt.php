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

    public static function lister($filtre = 'tous', $recherche = '', $page = 1)
    {
        $page = max(1, (int) $page);
        $parPage = 20;

        $conditions = [];
        $parametres = [];

        if ($filtre === 'cours') {
            $conditions[] = 'ef.rendu_le IS NULL';
        } elseif ($filtre === 'retard') {
            $conditions[] = 'ef.rendu_le IS NULL AND ef.retour_prevu_le < date("now")';
        } elseif ($filtre === 'rendus') {
            $conditions[] = 'ef.rendu_le IS NOT NULL';
        }

        if ($recherche !== '') {
            $conditions[] = '(c.nom LIKE :recherche OR c.prenom LIKE :recherche OR l.titre LIKE :recherche)';
            $parametres['recherche'] = '%' . $recherche . '%';
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $sql = 'SELECT COUNT(DISTINCT e.id)
                FROM emprunt e
                JOIN emprunt_fille ef ON ef.id_emprunt = e.id
                JOIN client c ON c.id = e.id_client
                JOIN livre l ON l.id = ef.id_livre
                ' . $where;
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
                       MIN(CASE WHEN ef.rendu_le IS NULL THEN ef.retour_prevu_le END) AS prochain_retour
                FROM emprunt e
                JOIN emprunt_fille ef ON ef.id_emprunt = e.id
                JOIN client c ON c.id = e.id_client
                JOIN livre l ON l.id = ef.id_livre
                ' . $where . '
                GROUP BY e.id, e.emprunte_le, c.nom, c.prenom
                ORDER BY e.emprunte_le DESC, e.id DESC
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
        $sql = 'SELECT e.id, e.emprunte_le,
                       c.id AS id_client, c.nom AS client_nom, c.prenom AS client_prenom,
                       u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom
                FROM emprunt e
                JOIN client c ON c.id = e.id_client
                JOIN utilisateur u ON u.id = e.id_utilisateur
                WHERE e.id = :id';
        $requete = Flight::db()->prepare($sql);
        $requete->execute(['id' => (int) $id]);
        $emprunt = $requete->fetch();

        if (!$emprunt) {
            return null;
        }

        $sql = 'SELECT ef.id, ef.retour_prevu_le, ef.rendu_le,
                       l.id AS id_livre, l.titre, l.isbn,
                       a.nom AS auteur
                FROM emprunt_fille ef
                JOIN livre l ON l.id = ef.id_livre
                JOIN auteur a ON a.id = l.id_auteur
                WHERE ef.id_emprunt = :id
                ORDER BY ef.id';
        $requete = Flight::db()->prepare($sql);
        $requete->execute(['id' => (int) $id]);

        $emprunt['lignes'] = $requete->fetchAll();
        return $emprunt;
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

        $pdo->beginTransaction();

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
                $livre = $pdo->prepare('SELECT id FROM livre
                                        WHERE id = :id AND supprime_le IS NULL
                                          AND NOT EXISTS (
                                              SELECT 1 FROM emprunt_fille
                                              WHERE id_livre = :id AND rendu_le IS NULL
                                          )');
                $livre->execute(['id' => (int) $idLivre]);
                if (!$livre->fetch()) {
                    throw new Exception('Un des livres sélectionnés n’est plus disponible.');
                }

                $requete->execute([
                    'emprunt' => $idEmprunt,
                    'livre' => (int) $idLivre,
                    'duree' => '+' . $duree . ' days',
                ]);
            }

            $pdo->commit();
            return $idEmprunt;
        } catch (Exception $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }

    public static function rendre($idLigne)
    {
        $pdo = Flight::db();

        $requete = $pdo->prepare('SELECT id_emprunt FROM emprunt_fille
                                  WHERE id = :id AND rendu_le IS NULL');
        $requete->execute(['id' => (int) $idLigne]);
        $ligne = $requete->fetch();

        if (!$ligne) {
            return false;
        }

        $requete = $pdo->prepare('UPDATE emprunt_fille
                                  SET rendu_le = datetime("now")
                                  WHERE id = :id AND rendu_le IS NULL');
        $requete->execute(['id' => (int) $idLigne]);

        return $requete->rowCount() === 1 ? (int) $ligne['id_emprunt'] : false;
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
