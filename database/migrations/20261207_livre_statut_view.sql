CREATE VIEW IF NOT EXISTS v_livre_statut AS
SELECT l.id,
       l.titre,
       l.id_auteur,
       a.nom AS auteur,
       l.id_categorie,
       c.libelle AS categorie,
       l.isbn,
       l.annee,
       l.description,
       l.cree_le,
       l.supprime_le,
       CASE
           WHEN ef.id IS NULL THEN 'disponible'
           WHEN ef.retour_prevu_le < date('now') THEN 'en_retard'
           ELSE 'emprunte'
       END AS statut,
       CASE WHEN ef.id IS NULL THEN 0 ELSE 1 END AS est_emprunte,
       ef.retour_prevu_le AS echeance,
       cl.id AS id_client,
       cl.nom AS client_nom,
       cl.prenom AS client_prenom
FROM livre l
JOIN auteur a ON a.id = l.id_auteur
LEFT JOIN categorie c ON c.id = l.id_categorie
LEFT JOIN emprunt_fille ef ON ef.id_livre = l.id AND ef.rendu_le IS NULL
LEFT JOIN emprunt e ON e.id = ef.id_emprunt
LEFT JOIN client cl ON cl.id = e.id_client;
