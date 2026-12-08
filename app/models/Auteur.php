<?php

class Auteur
{
    public static function trouverOuCreer($nom)
    {
        $nom = trim((string) $nom);
        $pdo = Flight::db();
        $requete = $pdo->prepare('SELECT id FROM auteur WHERE nom = :nom COLLATE NOCASE');
        $requete->execute(array('nom' => $nom));
        $id = $requete->fetchColumn();
        if ($id !== false) return (int) $id;

        try {
            $requete = $pdo->prepare('INSERT INTO auteur (nom) VALUES (:nom)');
            $requete->execute(array('nom' => $nom));
            return (int) $pdo->lastInsertId();
        } catch (PDOException $exception) {
            $requete = $pdo->prepare('SELECT id FROM auteur WHERE nom = :nom COLLATE NOCASE');
            $requete->execute(array('nom' => $nom));
            $id = $requete->fetchColumn();
            if ($id === false) throw $exception;
            return (int) $id;
        }
    }

    public static function trouverParId($id)
    {
        $requete = Flight::db()->prepare('SELECT id, nom FROM auteur WHERE id = :id');
        $requete->execute(array('id' => (int) $id));
        return $requete->fetch() ?: null;
    }
}
