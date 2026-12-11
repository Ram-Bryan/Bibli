<?php

Flight::route('GET /', array('TableauBordController', 'index'));

Flight::route('GET /inscription', array('AuthController', 'formInscription'));
Flight::route('POST /inscription', array('AuthController', 'inscrire'));
Flight::route('GET /connexion', array('AuthController', 'formConnexion'));
Flight::route('POST /connexion', array('AuthController', 'connecter'));
Flight::route('POST /deconnexion', array('AuthController', 'deconnecter'));

Flight::route('GET /mot-de-passe-oublie', array('AuthController', 'formOubli'));
Flight::route('POST /mot-de-passe-oublie', array('AuthController', 'envoyerOubli'));
Flight::route('GET /reinitialisation/@jeton', array('AuthController', 'formReinit'));
Flight::route('POST /reinitialisation/@jeton', array('AuthController', 'reinitialiser'));

Flight::route('GET /profil', array('ProfilController', 'afficher'));
Flight::route('POST /profil', array('ProfilController', 'modifier'));
Flight::route('POST /profil/mot-de-passe', array('ProfilController', 'changerMotDePasse'));

Flight::route('GET /parametres', array('ParametreController', 'afficher'));
Flight::route('POST /parametres', array('ParametreController', 'enregistrer'));

Flight::route('GET /comptes', array('CompteController', 'liste'));
Flight::route('GET /comptes/nouveau', array('CompteController', 'formNouveau'));
Flight::route('POST /comptes/nouveau', array('CompteController', 'creer'));
Flight::route('GET /comptes/@id/modifier', array('CompteController', 'formModifier'));
Flight::route('POST /comptes/@id/modifier', array('CompteController', 'modifier'));
Flight::route('POST /comptes/@id/role', array('CompteController', 'changerRole'));
Flight::route('POST /comptes/@id/supprimer', array('CompteController', 'supprimer'));
Flight::route('POST /comptes/@id/restaurer', array('CompteController', 'restaurer'));
Flight::route('POST /comptes/@id/supprimer-definitivement', array('CompteController', 'supprimerDefinitivement'));

Flight::route('GET /clients', array('ClientController', 'liste'));
Flight::route('GET /clients/nouveau', array('ClientController', 'formNouveau'));
Flight::route('POST /clients/nouveau', array('ClientController', 'creer'));
Flight::route('GET /clients/@id', array('ClientController', 'detail'));
Flight::route('GET /clients/@id/modifier', array('ClientController', 'formModifier'));
Flight::route('POST /clients/@id/modifier', array('ClientController', 'modifier'));
Flight::route('POST /clients/@id/supprimer', array('ClientController', 'supprimer'));
Flight::route('POST /clients/@id/restaurer', array('ClientController', 'restaurer'));
Flight::route('POST /clients/@id/supprimer-definitivement', array('ClientController', 'supprimerDefinitivement'));

Flight::route('GET /livres', array('LivreController', 'liste'));
Flight::route('GET /livres/nouveau', array('LivreController', 'formNouveau'));
Flight::route('POST /livres/nouveau', array('LivreController', 'creer'));
Flight::route('GET /livres/@id', array('LivreController', 'detail'));
Flight::route('GET /livres/@id/modifier', array('LivreController', 'formModifier'));
Flight::route('POST /livres/@id/modifier', array('LivreController', 'modifier'));
Flight::route('POST /livres/@id/supprimer', array('LivreController', 'supprimer'));
Flight::route('POST /livres/@id/restaurer', array('LivreController', 'restaurer'));
Flight::route('POST /livres/@id/supprimer-definitivement', array('LivreController', 'supprimerDefinitivement'));

Flight::route('GET /emprunts', array('EmpruntController', 'liste'));
Flight::route('GET /emprunts/nouveau', array('EmpruntController', 'formNouveau'));
Flight::route('POST /emprunts/nouveau', array('EmpruntController', 'creer'));
Flight::route('GET /emprunts/@id', array('EmpruntController', 'detail'));
Flight::route('POST /emprunts/lignes/@id/rendre', array('EmpruntController', 'rendreLigne'));
Flight::route('POST /emprunts/@id/annuler', array('EmpruntController', 'annuler'));

Flight::route('GET /dev/connexion/@id', function ($id) {
    if (!APP_DEBUG) {
        http_response_code(404);
        Vue::afficher('errors/404', array(), 'Page introuvable');
        return;
    }

    Auth::connecter((int) $id);
    Flight::redirect('/');
});

Flight::route('GET /admin/journal', array('JournalController', 'liste'));

Flight::route('GET /verification-requise', array('AuthController', 'verificationRequise'));
Flight::route('GET /verification-demander', array('AuthController', 'formDemandeVerification'));
Flight::route('POST /verification-demander', array('AuthController', 'demanderVerification'));
Flight::route('GET /verification-etat', array('AuthController', 'verificationEtat'));
Flight::route('POST /verification-confirmer', array('AuthController', 'confirmerVerification'));
Flight::route('GET /verification/@jeton', array('AuthController', 'verifierEmail'));
Flight::route('POST /verification/renvoyer', array('AuthController', 'renvoyerVerification'));
