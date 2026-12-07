<?php

class Categorie
{
    public static function trouverOuCreer($nom)
    {
        $nom = trim((string) $nom);
        if ($nom === '') return null;
        $pdo = Flight::db();
        $requete = $pdo->prepare('SELECT id FROM categorie WHERE lower(trim(libelle)) = lower(trim(:nom)) LIMIT 1');
        $requete->execute(array('nom' => $nom));
        $id = $requete->fetchColumn();
        if ($id !== false) return (int) $id;

        try {
            $requete = $pdo->prepare('INSERT INTO categorie (libelle) VALUES (:nom)');
            $requete->execute(array('nom' => $nom));
            return (int) $pdo->lastInsertId();
        } catch (PDOException $exception) {
            $requete = $pdo->prepare('SELECT id FROM categorie WHERE lower(trim(libelle)) = lower(trim(:nom)) LIMIT 1');
            $requete->execute(array('nom' => $nom));
            $id = $requete->fetchColumn();
            if ($id === false) throw $exception;
            return (int) $id;
        }
    }

    public static function trouverParId($id)
    {
        $requete = Flight::db()->prepare('SELECT id, libelle FROM categorie WHERE id = :id');
        $requete->execute(array('id' => (int) $id));
        return $requete->fetch() ?: null;
    }
}
