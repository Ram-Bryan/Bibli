<?php

class Utilisateur
{
    public static function trouverParId($id)
    {
        $sql = 'SELECT u.id, u.nom, u.prenom, u.email, u.email_verifie_le, u.langue, u.id_role,
                       r.code AS role_code, r.libelle AS role_libelle
                FROM utilisateur u
                JOIN role r ON r.id = u.id_role
                WHERE u.id = :id AND u.supprime_le IS NULL';
        $requete = Flight::db()->prepare($sql);
        $requete->execute(array('id' => (int) $id));
        $utilisateur = $requete->fetch();

        return $utilisateur ?: null;
    }

    public static function trouverParEmail($email)
    {
        $sql = 'SELECT u.*, r.code AS role_code, r.libelle AS role_libelle
                FROM utilisateur u
                JOIN role r ON r.id = u.id_role
                WHERE u.email = :email COLLATE NOCASE AND u.supprime_le IS NULL';
        $requete = Flight::db()->prepare($sql);
        $requete->execute(array('email' => trim($email)));
        $utilisateur = $requete->fetch();

        return $utilisateur ?: null;
    }

    public static function existeParEmail($email, $idExclu = null)
    {
        $sql = 'SELECT COUNT(*) FROM utilisateur WHERE email = :email COLLATE NOCASE';
        $parametres = array('email' => trim($email));

        if ($idExclu !== null) {
            $sql .= ' AND id <> :id_exclu';
            $parametres['id_exclu'] = (int) $idExclu;
        }

        $requete = Flight::db()->prepare($sql);
        $requete->execute($parametres);

        return (int) $requete->fetchColumn() > 0;
    }

    public static function creer($donnees)
    {
        $sql = 'INSERT INTO utilisateur (id_role, nom, prenom, email, mdp)
                VALUES (:id_role, :nom, :prenom, :email, :mdp)';
        $requete = Flight::db()->prepare($sql);
        $requete->execute(array(
            'id_role' => (int) $donnees['id_role'],
            'nom' => trim($donnees['nom']),
            'prenom' => trim($donnees['prenom']),
            'email' => trim($donnees['email']),
            'mdp' => $donnees['mdp'],
        ));

        return (int) Flight::db()->lastInsertId();
    }

    public static function roles()
    {
        return Flight::db()->query('SELECT id, code, libelle FROM role ORDER BY id')->fetchAll();
    }

    public static function trouverRoleParId($idRole)
    {
        $requete = Flight::db()->prepare('SELECT id, code, libelle FROM role WHERE id = :id');
        $requete->execute(array('id' => (int) $idRole));
        $role = $requete->fetch();

        return $role ?: null;
    }

    public static function listerComptes($recherche, $page, $parPage = 20, $etat = 'actifs')
    {
        $recherche = trim($recherche);
        $like = '%' . $recherche . '%';
        $pdo = Flight::db();
        $etat = in_array($etat, array('actifs', 'supprimes', 'tous'), true) ? $etat : 'actifs';
        $conditionEtat = $etat === 'actifs' ? 'supprime_le IS NULL AND ' : ($etat === 'supprimes' ? 'supprime_le IS NOT NULL AND ' : '');

        $compte = $pdo->prepare(
            'SELECT COUNT(*) FROM utilisateur WHERE ' . $conditionEtat . '(:recherche_vide = 1 OR nom LIKE :like_nom OR prenom LIKE :like_prenom OR email LIKE :like_email)'
        );
        $compte->execute(array(
            'recherche_vide' => $recherche === '' ? 1 : 0,
            'like_nom' => $like,
            'like_prenom' => $like,
            'like_email' => $like,
        ));
        $total = (int) $compte->fetchColumn();
        $totalPages = max(1, (int) ceil($total / max(1, (int) $parPage)));
        $page = min(max(1, (int) $page), $totalPages);

        $sql = 'SELECT u.id, u.nom, u.prenom, u.email, u.id_role, u.cree_le, u.supprime_le,
                       r.code AS role_code, r.libelle AS role_libelle
                FROM utilisateur u JOIN role r ON r.id = u.id_role
                WHERE ' . str_replace('supprime_le', 'u.supprime_le', $conditionEtat) . '(:recherche_vide = 1 OR u.nom LIKE :like_nom OR u.prenom LIKE :like_prenom OR u.email LIKE :like_email)
                ORDER BY u.supprime_le IS NOT NULL, u.nom COLLATE NOCASE, u.prenom COLLATE NOCASE
                LIMIT :limite OFFSET :offset';
        $requete = $pdo->prepare($sql);
        $requete->bindValue(':recherche_vide', $recherche === '' ? 1 : 0, PDO::PARAM_INT);
        $requete->bindValue(':like_nom', $like, PDO::PARAM_STR);
        $requete->bindValue(':like_prenom', $like, PDO::PARAM_STR);
        $requete->bindValue(':like_email', $like, PDO::PARAM_STR);
        $requete->bindValue(':limite', (int) $parPage, PDO::PARAM_INT);
        $requete->bindValue(':offset', (int) (($page - 1) * $parPage), PDO::PARAM_INT);
        $requete->execute();

        return array(
            'comptes' => $requete->fetchAll(),
            'total' => $total,
            'page' => (int) $page,
            'etat' => $etat,
            'pages' => $totalPages,
            'par_page' => (int) $parPage,
        );
    }

    public static function modifier($id, $donnees)
    {
        $sql = 'UPDATE utilisateur SET nom = :nom, prenom = :prenom, email = :email
                WHERE id = :id AND supprime_le IS NULL';
        $requete = Flight::db()->prepare($sql);

        $requete->execute(array(
            'nom' => trim($donnees['nom']),
            'prenom' => trim($donnees['prenom']),
            'email' => trim($donnees['email']),
            'id' => (int) $id,
        ));

        return $requete->rowCount() > 0;
    }

    public static function modifierProfil($id, $donnees)
    {
        $requete = Flight::db()->prepare('UPDATE utilisateur SET nom = :nom, prenom = :prenom, langue = :langue, email = :email WHERE id = :id AND supprime_le IS NULL');
        $requete->execute(array(
            'nom' => trim($donnees['nom']), 'prenom' => trim($donnees['prenom']),
            'langue' => $donnees['langue'], 'email' => trim($donnees['email']), 'id' => (int) $id,
        ));
        return $requete->rowCount() > 0;
    }

    public static function modifierProfilSansEmail($id, $donnees)
    {
        $requete = Flight::db()->prepare('UPDATE utilisateur SET nom = :nom, prenom = :prenom, langue = :langue WHERE id = :id AND supprime_le IS NULL');
        $requete->execute(array(
            'nom' => trim($donnees['nom']),
            'prenom' => trim($donnees['prenom']),
            'langue' => $donnees['langue'],
            'id' => (int) $id,
        ));
        return $requete->rowCount() > 0;
    }

    public static function verifierMotDePasse($id, $motDePasse)
    {
        $requete = Flight::db()->prepare('SELECT mdp FROM utilisateur WHERE id = :id AND supprime_le IS NULL');
        $requete->execute(array('id' => (int) $id));
        $hash = $requete->fetchColumn();
        return $hash !== false && password_verify((string) $motDePasse, $hash);
    }

    public static function enregistrerMotDePasse($id, $motDePasse)
    {
        $requete = Flight::db()->prepare('UPDATE utilisateur SET mdp = :mdp WHERE id = :id AND supprime_le IS NULL');
        $requete->execute(array('mdp' => password_hash($motDePasse, PASSWORD_DEFAULT), 'id' => (int) $id));
        return $requete->rowCount() > 0;
    }

    public static function changerRole($id, $idRole)
    {
        $sql = "UPDATE utilisateur SET id_role = :id_role
                WHERE id = :id AND supprime_le IS NULL
                AND (
                    id_role <> (SELECT id FROM role WHERE code = 'admin')
                    OR :id_role_admin = (SELECT id FROM role WHERE code = 'admin')
                    OR EXISTS (
                        SELECT 1 FROM utilisateur autre
                        WHERE autre.id_role = (SELECT id FROM role WHERE code = 'admin')
                          AND autre.supprime_le IS NULL AND autre.id <> :id_autre
                    )
                )";
        $requete = Flight::db()->prepare($sql);
        $requete->execute(array(
            'id_role' => (int) $idRole,
            'id' => (int) $id,
            'id_role_admin' => (int) $idRole,
            'id_autre' => (int) $id,
        ));

        return $requete->rowCount() > 0;
    }

    public static function supprimerLogiquement($id, $idAdminConnecte)
    {
        $sql = "UPDATE utilisateur SET supprime_le = datetime('now')
                WHERE id = :id AND id <> :id_connecte AND supprime_le IS NULL
                AND (
                    id_role <> (SELECT id FROM role WHERE code = 'admin')
                    OR EXISTS (
                        SELECT 1 FROM utilisateur autre
                        WHERE autre.id_role = (SELECT id FROM role WHERE code = 'admin')
                          AND autre.supprime_le IS NULL AND autre.id <> :id_autre
                    )
                )";
        $requete = Flight::db()->prepare($sql);
        $requete->execute(array(
            'id' => (int) $id,
            'id_connecte' => (int) $idAdminConnecte,
            'id_autre' => (int) $id,
        ));

        return $requete->rowCount() > 0;
    }

    public static function restaurer($id)
    {
        $requete = Flight::db()->prepare('UPDATE utilisateur SET supprime_le = NULL WHERE id = :id AND supprime_le IS NOT NULL');
        $requete->execute(array('id' => (int) $id));

        return $requete->rowCount() > 0;
    }

    public static function supprimerDefinitivement($id)
    {
        $pdo = Flight::db();
        $requete = $pdo->prepare('DELETE FROM utilisateur
                                  WHERE id = :id AND supprime_le IS NOT NULL
                                    AND NOT EXISTS (SELECT 1 FROM emprunt WHERE id_utilisateur = :id_emprunt)');
        $requete->execute(array('id' => (int) $id, 'id_emprunt' => (int) $id));
        if ($requete->rowCount() === 1) return 'supprime';

        $requete = $pdo->prepare('SELECT 1 FROM utilisateur WHERE id = :id AND supprime_le IS NOT NULL');
        $requete->execute(array('id' => (int) $id));
        return $requete->fetchColumn() ? 'historique' : 'introuvable';
    }

    public static function marquerEmailVerifie($id)
    {
        $requete = Flight::db()->prepare("UPDATE utilisateur SET email_verifie_le = datetime('now') WHERE id = :id AND supprime_le IS NULL");
        $requete->execute(array('id' => (int) $id));
        return $requete->rowCount() > 0;
    }

    public static function confirmerChangementEmail($id, $nouvelleEmail)
    {
        $requete = Flight::db()->prepare("UPDATE utilisateur SET email = :email, email_verifie_le = datetime('now') WHERE id = :id AND supprime_le IS NULL");
        $requete->execute(array('email' => trim($nouvelleEmail), 'id' => (int) $id));
        return $requete->rowCount() > 0;
    }
}
