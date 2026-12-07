<?php

class AuditLog
{
    private static function chemin()
    {
        return __DIR__ . '/../../data/journal.jsonl';
    }

    public static function ajouter($action, $entite, $idEntite)
    {
        $utilisateur = Auth::utilisateur();
        $ligne = array(
            'date' => gmdate('Y-m-d H:i:s'),
            'utilisateur_id' => $utilisateur ? (int) $utilisateur['id'] : null,
            'utilisateur' => $utilisateur ? trim($utilisateur['prenom'] . ' ' . $utilisateur['nom']) : 'Système',
            'action' => (string) $action,
            'entite' => (string) $entite,
            'entite_id' => (int) $idEntite,
        );
        $json = json_encode($ligne, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false || file_put_contents(self::chemin(), $json . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
            error_log('[audit] impossible d’écrire le journal applicatif');
        }
    }

    public static function lister($action = '', $page = 1, $parPage = 20)
    {
        $lignes = array();
        $chemin = self::chemin();
        if (is_file($chemin)) {
            $contenu = file($chemin, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($contenu ?: array() as $ligne) {
                $element = json_decode($ligne, true);
                if (is_array($element) && ($action === '' || ($element['action'] ?? '') === $action)) $lignes[] = $element;
            }
        }
        $lignes = array_reverse($lignes);
        $total = count($lignes);
        $totalPages = max(1, (int) ceil($total / $parPage));
        $page = min(max(1, (int) $page), $totalPages);
        return array(
            'lignes' => array_slice($lignes, ($page - 1) * $parPage, $parPage),
            'total' => $total, 'page' => $page, 'totalPages' => $totalPages,
        );
    }

    public static function actions()
    {
        $resultat = array();
        foreach (self::lister('', 1, PHP_INT_MAX)['lignes'] as $ligne) {
            $action = (string) ($ligne['action'] ?? '');
            if ($action !== '') $resultat[$action] = $action;
        }
        ksort($resultat, SORT_NATURAL | SORT_FLAG_CASE);
        return array_values($resultat);
    }
}
