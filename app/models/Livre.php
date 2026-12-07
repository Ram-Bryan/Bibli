<?php

class Livre
{
    public static function compteurs()
    {
        $pdo = Flight::db();

        $total = (int) $pdo->query('SELECT COUNT(*) FROM livre WHERE supprime_le IS NULL')->fetchColumn();

        $disponibles = (int) $pdo->query('SELECT COUNT(*)
                                          FROM livre l
                                          WHERE l.supprime_le IS NULL
                                            AND NOT EXISTS (
                                                SELECT 1
                                                FROM emprunt_fille ef
                                                WHERE ef.id_livre = l.id AND ef.rendu_le IS NULL
                                            )')->fetchColumn();

        $empruntes = (int) $pdo->query('SELECT COUNT(DISTINCT id_livre)
                                        FROM emprunt_fille
                                        WHERE rendu_le IS NULL')->fetchColumn();

        $retards = (int) $pdo->query('SELECT COUNT(*)
                                      FROM emprunt_fille
                                      WHERE rendu_le IS NULL
                                        AND retour_prevu_le < date("now")')->fetchColumn();

        return [
            'total' => $total,
            'disponibles' => $disponibles,
            'empruntes' => $empruntes,
            'retards' => $retards,
        ];
    }
}
