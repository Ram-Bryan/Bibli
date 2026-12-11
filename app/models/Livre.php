<?php

class Livre
{
    public static function lister($filtres = array(), $page = 1)
    {
        $page = max(1, (int) $page);
        $parPage = 20;
        $recherche = trim((string) ($filtres['q'] ?? ''));
        $categorie = (int) ($filtres['categorie'] ?? 0);
        $auteur = (int) ($filtres['auteur'] ?? 0);
        $statut = (string) ($filtres['statut'] ?? '');
        $etat = $filtres['etat'] ?? 'actifs';
        $etat = in_array($etat, array('actifs', 'supprimes', 'tous'), true) ? $etat : 'actifs';
        $tri = (string) ($filtres['tri'] ?? 'titre');
        $sens = strtoupper((string) ($filtres['sens'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

        $tris = array('titre' => 'titre', 'auteur' => 'auteur', 'categorie' => 'categorie', 'echeance' => 'retour_prevu_le');
        if (!isset($tris[$tri])) $tri = 'titre';

        $conditions = array();
        if ($etat === 'actifs') $conditions[] = 'supprime_le IS NULL';
        elseif ($etat === 'supprimes') $conditions[] = 'supprime_le IS NOT NULL';
        $params = array();
        if ($recherche !== '') {
            $conditions[] = '(titre LIKE :recherche OR auteur LIKE :recherche)';
            $params['recherche'] = '%' . $recherche . '%';
        }
        if ($categorie > 0) {
            $conditions[] = 'id_categorie = :categorie';
            $params['categorie'] = $categorie;
        }
        if ($auteur > 0) {
            $conditions[] = 'id_auteur = :auteur';
            $params['auteur'] = $auteur;
        }
        if ($statut === 'disponible') {
            $conditions[] = 'est_emprunte = 0';
        } elseif ($statut === 'emprunte') {
            $conditions[] = 'est_emprunte = 1 AND en_retard = 0';
        } elseif ($statut === 'en_retard') {
            $conditions[] = 'en_retard = 1';
        }

        if (!$conditions) $conditions[] = '1 = 1';

        $where = implode(' AND ', $conditions);
        $pdo = Flight::db();
        $count = $pdo->prepare('SELECT COUNT(*) FROM v_livre_statut WHERE ' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $parPage));
        $page = min($page, $totalPages);

        $sql = 'SELECT * FROM v_livre_statut WHERE ' . $where
            . ' ORDER BY ' . $tris[$tri] . ' ' . $sens . ', id_livre DESC'
            . ' LIMIT :limite OFFSET :offset';
        $query = $pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $query->bindValue(':' . $key, $value, in_array($key, array('categorie', 'auteur'), true) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $query->bindValue(':limite', $parPage, PDO::PARAM_INT);
        $query->bindValue(':offset', ($page - 1) * $parPage, PDO::PARAM_INT);
        $query->execute();

        $livres = $query->fetchAll();
        foreach ($livres as &$livre) {
            self::normaliserStatut($livre);
        }

        return array('livres' => $livres, 'page' => $page, 'totalPages' => $totalPages, 'total' => $total);
    }

    public static function categories()
    {
        return Flight::db()->query('SELECT id, libelle FROM categorie ORDER BY libelle COLLATE NOCASE')->fetchAll();
    }

    public static function auteurs()
    {
        return Flight::db()->query('SELECT id, nom FROM auteur ORDER BY nom COLLATE NOCASE')->fetchAll();
    }

    public static function trouverParId($id)
    {
        $query = Flight::db()->prepare('SELECT v.*, l.description
                                        FROM v_livre_statut v
                                        JOIN livre l ON l.id = v.id_livre
                                        WHERE v.id_livre = :id AND v.supprime_le IS NULL');
        $query->execute(array('id' => (int) $id));
        $livre = $query->fetch();

        if (!$livre) return null;

        self::normaliserStatut($livre);
        return $livre;
    }

    private static function normaliserStatut(&$livre)
    {
        $livre['id'] = (int) $livre['id_livre'];
        $livre['echeance'] = $livre['retour_prevu_le'] ?? null;

        if (!empty($livre['en_retard'])) {
            $livre['statut'] = 'en_retard';
        } elseif (!empty($livre['est_emprunte'])) {
            $livre['statut'] = 'emprunte';
        } else {
            $livre['statut'] = 'disponible';
        }
    }

    public static function isbnExiste($isbn, $idExclu = null)
    {
        if ($isbn === null || $isbn === '') return false;
        $sql = 'SELECT COUNT(*) FROM livre WHERE isbn = :isbn';
        $params = array('isbn' => $isbn);
        if ($idExclu !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = (int) $idExclu;
        }
        $query = Flight::db()->prepare($sql);
        $query->execute($params);
        return (int) $query->fetchColumn() > 0;
    }

    public static function creer($donnees)
    {
        $pdo = Flight::db();
        $transactionLocale = !$pdo->inTransaction();
        if ($transactionLocale) $pdo->beginTransaction();
        try {
            $idAuteur = Auteur::trouverOuCreer($donnees['auteur']);
            $idCategorie = Categorie::trouverOuCreer($donnees['categorie']);
            $query = $pdo->prepare('INSERT INTO livre (titre, id_auteur, id_categorie, isbn, annee, description) VALUES (:titre, :auteur, :categorie, :isbn, :annee, :description)');
            $query->execute(array(
                'titre' => trim($donnees['titre']), 'auteur' => $idAuteur, 'categorie' => $idCategorie,
                'isbn' => $donnees['isbn'] !== '' ? $donnees['isbn'] : null,
                'annee' => $donnees['annee'] !== '' ? (int) $donnees['annee'] : null,
                'description' => trim($donnees['description']) !== '' ? trim($donnees['description']) : null,
            ));
            $id = (int) $pdo->lastInsertId();
            if ($transactionLocale) $pdo->commit();
            return $id;
        } catch (Throwable $exception) {
            if ($transactionLocale && $pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public static function modifier($id, $donnees)
    {
        $pdo = Flight::db();
        $pdo->beginTransaction();
        try {
            $idAuteur = Auteur::trouverOuCreer($donnees['auteur']);
            $idCategorie = Categorie::trouverOuCreer($donnees['categorie']);
            $query = $pdo->prepare('UPDATE livre SET titre = :titre, id_auteur = :auteur, id_categorie = :categorie, isbn = :isbn, annee = :annee, description = :description WHERE id = :id AND supprime_le IS NULL');
            $query->execute(array(
                'titre' => trim($donnees['titre']), 'auteur' => $idAuteur, 'categorie' => $idCategorie,
                'isbn' => $donnees['isbn'] !== '' ? $donnees['isbn'] : null,
                'annee' => $donnees['annee'] !== '' ? (int) $donnees['annee'] : null,
                'description' => trim($donnees['description']) !== '' ? trim($donnees['description']) : null,
                'id' => (int) $id,
            ));
            $changed = $query->rowCount() > 0;
            $pdo->commit();
            return $changed;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }

    public static function supprimer($id)
    {
        $query = Flight::db()->prepare("UPDATE livre SET supprime_le = datetime('now') WHERE id = :id AND supprime_le IS NULL AND NOT EXISTS (SELECT 1 FROM emprunt_fille WHERE id_livre = :id_livre AND rendu_le IS NULL)");
        $query->execute(array('id' => (int) $id, 'id_livre' => (int) $id));
        return $query->rowCount() > 0;
    }

    public static function restaurer($id)
    {
        $query = Flight::db()->prepare('UPDATE livre SET supprime_le = NULL WHERE id = :id AND supprime_le IS NOT NULL');
        $query->execute(array('id' => (int) $id));
        return $query->rowCount() === 1;
    }

    public static function supprimerDefinitivement($id)
    {
        $pdo = Flight::db();
        $query = $pdo->prepare('DELETE FROM livre
                                WHERE id = :id AND supprime_le IS NOT NULL
                                  AND NOT EXISTS (SELECT 1 FROM emprunt_fille WHERE id_livre = :id_livre)');
        $query->execute(array('id' => (int) $id, 'id_livre' => (int) $id));
        if ($query->rowCount() === 1) return 'supprime';

        $query = $pdo->prepare('SELECT 1 FROM livre WHERE id = :id AND supprime_le IS NOT NULL');
        $query->execute(array('id' => (int) $id));
        return $query->fetchColumn() ? 'historique' : 'introuvable';
    }

    public static function compteurs()
    {
        $row = Flight::db()->query("SELECT COUNT(*) AS total,
            SUM(CASE WHEN statut = 'disponible' THEN 1 ELSE 0 END) AS disponibles,
            SUM(CASE WHEN statut = 'emprunte' THEN 1 ELSE 0 END) AS empruntes,
            SUM(CASE WHEN statut = 'en_retard' THEN 1 ELSE 0 END) AS retards
            FROM v_livre_statut WHERE supprime_le IS NULL")->fetch();
        return array_map('intval', $row);
    }
}
