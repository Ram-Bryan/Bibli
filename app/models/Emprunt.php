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
        $requete->execute(array('id_client' => (int) $idClient));

        return (int) $requete->fetchColumn();
    }
}
