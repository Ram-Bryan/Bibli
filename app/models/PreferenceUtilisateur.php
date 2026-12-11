<?php

class PreferenceUtilisateur
{
    public static function obtenir($idUtilisateur)
    {
        $pdo = Flight::db();
        $pdo->prepare(
            'INSERT OR IGNORE INTO preference_utilisateur (id_utilisateur)
             SELECT id FROM utilisateur WHERE id = :id AND supprime_le IS NULL'
        )->execute(array('id' => (int) $idUtilisateur));

        $requete = $pdo->prepare(
            'SELECT id_utilisateur, notifications_actives, modifie_le
             FROM preference_utilisateur WHERE id_utilisateur = :id'
        );
        $requete->execute(array('id' => (int) $idUtilisateur));
        $preferences = $requete->fetch();

        return $preferences ?: array(
            'id_utilisateur' => (int) $idUtilisateur,
            'notifications_actives' => 1,
            'modifie_le' => null,
        );
    }

    public static function enregistrerNotifications($idUtilisateur, $actives)
    {
        $requete = Flight::db()->prepare(
            'INSERT INTO preference_utilisateur (id_utilisateur, notifications_actives, modifie_le)
             VALUES (:id, :actives, CURRENT_TIMESTAMP)
             ON CONFLICT(id_utilisateur) DO UPDATE SET
                notifications_actives = excluded.notifications_actives,
                modifie_le = CURRENT_TIMESTAMP'
        );
        return $requete->execute(array(
            'id' => (int) $idUtilisateur,
            'actives' => $actives ? 1 : 0,
        ));
    }
}
