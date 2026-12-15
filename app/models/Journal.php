<?php

class Journal
{
    public static function ajouter($action, $entite, $idEntite = null, $idUtilisateur = null)
    {
        if ($idUtilisateur === null) {
            $utilisateur = Auth::utilisateur();
            $idUtilisateur = $utilisateur ? (int) $utilisateur['id'] : null;
        }

        $requete = Flight::db()->prepare(
            'INSERT INTO journal (id_utilisateur, action, entite, id_entite) '
            . 'VALUES (:utilisateur, :action, :entite, :entite_id)'
        );
        $requete->execute(array(
            'utilisateur' => $idUtilisateur,
            'action' => trim((string) $action),
            'entite' => trim((string) $entite),
            'entite_id' => $idEntite !== null ? (int) $idEntite : null,
        ));
    }

    public static function lister($filtres = array(), $page = 1, $parPage = 20)
    {
        $recherche = trim((string) ($filtres['q'] ?? ''));
        $action = trim((string) ($filtres['action'] ?? ''));
        $entite = trim((string) ($filtres['entite'] ?? ''));
        $dateDebut = trim((string) ($filtres['date_debut'] ?? ''));
        $dateFin = trim((string) ($filtres['date_fin'] ?? ''));

        $conditions = array();
        $params = array();

        if ($recherche !== '') {
            $conditions[] = '(u.nom LIKE :recherche OR u.prenom LIKE :recherche OR u.email LIKE :recherche OR j.action LIKE :recherche OR j.entite LIKE :recherche)';
            $params['recherche'] = '%' . $recherche . '%';
        }
        if ($action !== '') {
            $conditions[] = 'j.action = :action';
            $params['action'] = $action;
        }
        if ($entite !== '') {
            $conditions[] = 'j.entite = :entite';
            $params['entite'] = $entite;
        }
        if ($dateDebut !== '') {
            $conditions[] = 'date(j.cree_le) >= date(:date_debut)';
            $params['date_debut'] = $dateDebut;
        }
        if ($dateFin !== '') {
            $conditions[] = 'date(j.cree_le) <= date(:date_fin)';
            $params['date_fin'] = $dateFin;
        }

        $where = $conditions ? implode(' AND ', $conditions) : '1 = 1';
        $pdo = Flight::db();

        $requeteCount = $pdo->prepare('SELECT COUNT(*) FROM journal j LEFT JOIN utilisateur u ON u.id = j.id_utilisateur WHERE ' . $where);
        $requeteCount->execute($params);
        $total = (int) $requeteCount->fetchColumn();

        $parPage = max(1, (int) $parPage);
        $totalPages = max(1, (int) ceil($total / $parPage));
        $page = min(max(1, (int) $page), $totalPages);

        $sql = 'SELECT j.id, j.action, j.entite, j.id_entite, j.cree_le,
                       u.id AS utilisateur_id, u.nom AS utilisateur_nom,
                       u.prenom AS utilisateur_prenom, u.email AS utilisateur_email
                FROM journal j
                LEFT JOIN utilisateur u ON u.id = j.id_utilisateur
                WHERE ' . $where . '
                ORDER BY j.cree_le DESC, j.id DESC
                LIMIT :limite OFFSET :offset';
        $requete = $pdo->prepare($sql);
        foreach ($params as $cle => $valeur) {
            $requete->bindValue(':' . $cle, $valeur, PDO::PARAM_STR);
        }
        $requete->bindValue(':limite', $parPage, PDO::PARAM_INT);
        $requete->bindValue(':offset', ($page - 1) * $parPage, PDO::PARAM_INT);
        $requete->execute();

        return array(
            'elements' => $requete->fetchAll(),
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'parPage' => $parPage,
        );
    }

    public static function valeursFiltres()
    {
        $pdo = Flight::db();
        return array(
            'actions' => $pdo->query('SELECT DISTINCT action FROM journal ORDER BY action')->fetchAll(PDO::FETCH_COLUMN),
            'entites' => $pdo->query('SELECT DISTINCT entite FROM journal ORDER BY entite')->fetchAll(PDO::FETCH_COLUMN),
        );
    }
}
