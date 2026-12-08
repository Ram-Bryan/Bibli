<?php

class Client
{
    public static function lister($filtres = array(), $page = 1)
    {
        $page = max(1, (int) $page);
        $parPage = 20;
        $offset = ($page - 1) * $parPage;

        $recherche = trim((string) ($filtres['q'] ?? ''));
        $etat = (string) ($filtres['etat'] ?? 'actifs');
        $tri = (string) ($filtres['tri'] ?? 'nom');
        $sens = strtoupper((string) ($filtres['sens'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

        $trisAutorises = array('nom', 'prenom', 'telephone', 'email', 'cree_le');
        if (!in_array($tri, $trisAutorises, true)) {
            $tri = 'nom';
        }

        $conditions = array();
        $parametres = array();

        if ($etat === 'supprimes') {
            $conditions[] = 'supprime_le IS NOT NULL';
        } elseif ($etat === 'tous') {
            // Aucun filtre d'état.
        } else {
            $conditions[] = 'supprime_le IS NULL';
        }

        if ($recherche !== '') {
            $conditions[] = '(nom LIKE :recherche OR prenom LIKE :recherche OR telephone LIKE :recherche OR email LIKE :recherche)';
            $parametres['recherche'] = '%' . $recherche . '%';
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $sqlTotal = 'SELECT COUNT(*) FROM client ' . $where;
        $requeteTotal = Flight::db()->prepare($sqlTotal);
        $requeteTotal->execute($parametres);
        $total = (int) $requeteTotal->fetchColumn();

        $sql = 'SELECT id, nom, prenom, telephone, email, cree_le, supprime_le
                FROM client
                ' . $where . '
                ORDER BY ' . $tri . ' ' . $sens . ', nom ASC, prenom ASC
                LIMIT :limite OFFSET :decalage';

        $totalPages = max(1, (int) ceil($total / $parPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $parPage;

        $requete = Flight::db()->prepare($sql);
        foreach ($parametres as $nom => $valeur) {
            $requete->bindValue($nom, $valeur, PDO::PARAM_STR);
        }
        $requete->bindValue('limite', $parPage, PDO::PARAM_INT);
        $requete->bindValue('decalage', $offset, PDO::PARAM_INT);
        $requete->execute();

        return array(
            'elements' => $requete->fetchAll(),
            'page' => $page,
            'par_page' => $parPage,
            'total' => $total,
            'total_pages' => $totalPages,
        );
    }

    public static function trouverParId($id, $inclureSupprime = false)
    {
        $conditions = 'WHERE id = :id';
        if (!$inclureSupprime) {
            $conditions .= ' AND supprime_le IS NULL';
        }

        $requete = Flight::db()->prepare('SELECT id, nom, prenom, telephone, email, cree_le, supprime_le
                                          FROM client
                                          ' . $conditions);
        $requete->execute(array('id' => (int) $id));

        return $requete->fetch() ?: null;
    }

    public static function emailExiste($email, $idIgnore = null)
    {
        if ($email === '') {
            return false;
        }

        $sql = 'SELECT 1 FROM client WHERE email = :email';
        $parametres = array('email' => $email);

        if ($idIgnore !== null) {
            $sql .= ' AND id != :id';
            $parametres['id'] = (int) $idIgnore;
        }

        $requete = Flight::db()->prepare($sql);
        $requete->execute($parametres);

        return (bool) $requete->fetchColumn();
    }

    public static function creer($donnees)
    {
        $sql = 'INSERT INTO client (nom, prenom, telephone, email)
                VALUES (:nom, :prenom, :telephone, :email)';
        $requete = Flight::db()->prepare($sql);
        $requete->execute(array(
            'nom' => $donnees['nom'],
            'prenom' => $donnees['prenom'],
            'telephone' => $donnees['telephone'] !== '' ? $donnees['telephone'] : null,
            'email' => $donnees['email'] !== '' ? $donnees['email'] : null,
        ));

        return (int) Flight::db()->lastInsertId();
    }

    public static function modifier($id, $donnees)
    {
        $sql = 'UPDATE client
                SET nom = :nom,
                    prenom = :prenom,
                    telephone = :telephone,
                    email = :email
                WHERE id = :id AND supprime_le IS NULL';
        $requete = Flight::db()->prepare($sql);

        return $requete->execute(array(
            'id' => (int) $id,
            'nom' => $donnees['nom'],
            'prenom' => $donnees['prenom'],
            'telephone' => $donnees['telephone'] !== '' ? $donnees['telephone'] : null,
            'email' => $donnees['email'] !== '' ? $donnees['email'] : null,
        )) && $requete->rowCount() >= 0;
    }

    public static function supprimer($id)
    {
        $requete = Flight::db()->prepare('UPDATE client
                                          SET supprime_le = datetime("now")
                                          WHERE id = :id AND supprime_le IS NULL');
        $requete->execute(array('id' => (int) $id));

        return $requete->rowCount() === 1;
    }

    public static function restaurer($id)
    {
        $requete = Flight::db()->prepare('UPDATE client
                                          SET supprime_le = NULL
                                          WHERE id = :id AND supprime_le IS NOT NULL');
        $requete->execute(array('id' => (int) $id));

        return $requete->rowCount() === 1;
    }

    public static function supprimerDefinitivement($id)
    {
        $pdo = Flight::db();
        $requete = $pdo->prepare('DELETE FROM client
                                  WHERE id = :id AND supprime_le IS NOT NULL
                                    AND NOT EXISTS (SELECT 1 FROM emprunt WHERE id_client = :id_emprunt)');
        $requete->execute(array('id' => (int) $id, 'id_emprunt' => (int) $id));
        if ($requete->rowCount() === 1) return 'supprime';

        $requete = $pdo->prepare('SELECT 1 FROM client WHERE id = :id AND supprime_le IS NOT NULL');
        $requete->execute(array('id' => (int) $id));
        return $requete->fetchColumn() ? 'historique' : 'introuvable';
    }

    public static function compter()
    {
        $requete = Flight::db()->query('SELECT COUNT(*) FROM client WHERE supprime_le IS NULL');
        return (int) $requete->fetchColumn();
    }
}
