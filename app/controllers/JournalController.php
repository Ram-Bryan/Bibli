<?php

class JournalController
{
    public static function liste()
    {
        Auth::exigerRole('gestionnaire');
        $action = $_GET['action'] ?? '';
        $action = is_string($action) ? trim($action) : '';
        $page = $_GET['page'] ?? 1;
        $page = max(1, (int) (is_scalar($page) ? $page : 1));
        $resultat = AuditLog::lister($action, $page);
        Vue::afficher('journal/index', array_merge($resultat, array('action' => $action, 'actions' => AuditLog::actions())), 'Journal');
    }
}
