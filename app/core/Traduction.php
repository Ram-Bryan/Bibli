<?php

class Traduction
{
    private static $textes = array(
        'fr' => array(
            'skip' => 'Aller au contenu', 'library' => 'Bibliothèque',
            'management_space' => 'Espace de gestion', 'public_catalog' => 'Catalogue public',
            'control' => 'Pilotage', 'discover' => 'Découvrir', 'dashboard' => 'Tableau de bord',
            'clients' => 'Clients', 'books' => 'Livres', 'loans' => 'Emprunts',
            'administration' => 'Administration', 'accounts' => 'Comptes', 'journal' => 'Journal',
            'settings' => 'Paramètres', 'loan_duration' => 'Durée de prêt', 'active_role' => 'Rôle actif',
            'reader' => 'Lecteur', 'consultation' => 'Consultation',
            'connect_to_manage' => 'Connectez-vous pour gérer les prêts.',
            'open_menu' => 'Ouvrir le menu', 'home' => 'Accueil', 'catalog' => 'Catalogue',
            'my_profile' => 'Mon profil', 'staff_accounts' => 'Comptes du personnel',
            'logout' => 'Déconnexion', 'login' => 'Se connecter',
            'confirm_action' => 'Confirmer l’action', 'irreversible' => 'Cette action est irréversible.',
            'cancel' => 'Annuler', 'confirm' => 'Confirmer',
            'general_view' => 'Vue générale', 'dashboard_subtitle_user' => 'Vos retards du jour et les derniers mouvements enregistrés.',
            'dashboard_subtitle_manager' => 'Vue d’ensemble de l’activité et des prêts de la bibliothèque.',
            'new_loan' => 'Nouvel emprunt', 'late_to_follow_up' => 'Retards à relancer',
            'due_passed_today' => 'Échéance dépassée aujourd’hui', 'reader_quota' => 'Quota par lecteur',
            'max_simultaneous_books' => 'Livres simultanés maximum', 'latest_loans' => 'Derniers emprunts',
            'latest_catalog_moves' => 'Les mouvements les plus récents du catalogue.', 'view_all' => 'Voir tout',
            'late_books' => 'Livres en retard', 'follow_up_priority' => 'À relancer en priorité.',
            'catalog_books' => 'Livres au catalogue', 'available_to_loan' => 'disponibles à l’emprunt',
            'active_clients' => 'Clients actifs', 'registered_readers' => 'Lecteurs inscrits dans la base',
            'loans_in_progress' => 'Emprunts en cours', 'activity' => 'Activité des emprunts',
            'follow_up' => 'Les relances à effectuer.', 'view_late_loans' => 'Voir les emprunts en retard',
            'no_late_loans' => 'Aucun retard enregistré. Tout est à jour.',
            'notification_preferences' => 'Préférences de notification',
            'notification_preferences_help' => 'Choisissez si vous souhaitez activer les notifications de l’application.',
            'receive_notifications' => 'Recevoir les notifications',
            'saved_to_account' => 'Cette préférence est enregistrée sur votre compte.',
            'profile_eyebrow' => 'Mon compte', 'profile_subtitle' => 'Modifiez vos informations personnelles et sécurisez votre accès.',
            'personal_information' => 'Informations personnelles',
            'personal_information_help' => 'Ces informations apparaissent dans l’interface et sur vos actions.',
            'change_password' => 'Changer le mot de passe', 'robust_password' => 'Choisissez un mot de passe robuste et unique.',
            'language' => 'Langue', 'save' => 'Enregistrer',
        ),
        'en' => array(
            'skip' => 'Skip to content', 'library' => 'Library',
            'management_space' => 'Management', 'public_catalog' => 'Public catalogue',
            'control' => 'Overview', 'discover' => 'Discover', 'dashboard' => 'Dashboard',
            'clients' => 'Customers', 'books' => 'Books', 'loans' => 'Loans',
            'administration' => 'Administration', 'accounts' => 'Accounts', 'journal' => 'Audit log',
            'settings' => 'Settings', 'loan_duration' => 'Loan period', 'active_role' => 'Active role',
            'reader' => 'Reader', 'consultation' => 'Browse',
            'connect_to_manage' => 'Sign in to manage loans.',
            'open_menu' => 'Open menu', 'home' => 'Home', 'catalog' => 'Catalogue',
            'my_profile' => 'My profile', 'staff_accounts' => 'Staff accounts',
            'logout' => 'Sign out', 'login' => 'Sign in',
            'confirm_action' => 'Confirm action', 'irreversible' => 'This action cannot be undone.',
            'cancel' => 'Cancel', 'confirm' => 'Confirm',
            'general_view' => 'Overview', 'dashboard_subtitle_user' => 'Your overdue loans and recent activity.',
            'dashboard_subtitle_manager' => 'An overview of library activity and loans.',
            'new_loan' => 'New loan', 'late_to_follow_up' => 'Overdue loans',
            'due_passed_today' => 'Past the due date', 'reader_quota' => 'Reader limit',
            'max_simultaneous_books' => 'Maximum books at once', 'latest_loans' => 'Latest loans',
            'latest_catalog_moves' => 'The most recent catalogue activity.', 'view_all' => 'View all',
            'late_books' => 'Overdue books', 'follow_up_priority' => 'Follow up on these first.',
            'catalog_books' => 'Books in catalogue', 'available_to_loan' => 'available to borrow',
            'active_clients' => 'Active customers', 'registered_readers' => 'Readers registered in the database',
            'loans_in_progress' => 'Current loans', 'activity' => 'Loan activity',
            'follow_up' => 'Follow-up required.', 'view_late_loans' => 'View overdue loans',
            'no_late_loans' => 'No overdue loans. Everything is up to date.',
            'notification_preferences' => 'Notification preferences',
            'notification_preferences_help' => 'Choose whether to enable application notifications.',
            'receive_notifications' => 'Receive notifications',
            'saved_to_account' => 'This preference is saved to your account.',
            'profile_eyebrow' => 'My account', 'profile_subtitle' => 'Update your personal details and secure your access.',
            'personal_information' => 'Personal information',
            'personal_information_help' => 'This information appears in the interface and your activity.',
            'change_password' => 'Change password', 'robust_password' => 'Choose a strong, unique password.',
            'language' => 'Language', 'save' => 'Save',
        ),
    );

    public static function langue()
    {
        $utilisateur = Auth::utilisateur();
        $langue = $utilisateur['langue'] ?? 'fr';
        return isset(self::$textes[$langue]) ? $langue : 'fr';
    }

    public static function texte($cle)
    {
        $langue = self::langue();
        return self::$textes[$langue][$cle] ?? self::$textes['fr'][$cle] ?? $cle;
    }
}
