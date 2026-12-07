<?php

class Utilisateur
{
    public static function trouverParId($id)
    {
        $sql = 'SELECT u.id, u.nom, u.prenom, u.email, u.langue, u.id_role,
                       r.code AS role_code, r.libelle AS role_libelle
                FROM utilisateur u
                JOIN role r ON r.id = u.id_role
                WHERE u.id = :id AND u.supprime_le IS NULL';
        $requete = Flight::db()->prepare($sql);
        $requete->execute(array('id' => (int) $id));
        $utilisateur = $requete->fetch();

        return $utilisateur ?: null;
    }
}
