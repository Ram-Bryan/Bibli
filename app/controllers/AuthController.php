<?php

class AuthController
{
    public static function formInscription()
    {
        Vue::afficher('auth/inscription', array(), 'Inscription');
    }

    public static function inscrire()
    {
        $nom = self::postTexte('nom');
        $prenom = self::postTexte('prenom');
        $email = self::postTexte('email');
        $motDePasse = self::postTexte('password', false);
        $confirmation = self::postTexte('confirmation', false);
        $erreurs = array();

        if ($nom === '') {
            $erreurs[] = 'Le nom est obligatoire.';
        }
        if ($prenom === '') {
            $erreurs[] = 'Le prénom est obligatoire.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = 'Saisissez une adresse e-mail valide.';
        }
        if (!self::motDePasseSolide($motDePasse)) {
            $erreurs[] = 'Le mot de passe doit contenir au moins 6 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.';
        }
        if ($motDePasse !== $confirmation) {
            $erreurs[] = 'Les deux mots de passe ne correspondent pas.';
        }

        if (empty($erreurs) && Utilisateur::existeParEmail($email)) {
            $erreurs[] = 'Cette adresse e-mail est déjà utilisée.';
        }

        if (!empty($erreurs)) {
            Flash::garderSaisie(array('nom' => $nom, 'prenom' => $prenom, 'email' => $email));
            Flash::erreur(implode(' ', $erreurs));
            Flight::redirect('/inscription');
            return;
        }

        try {
            $idUtilisateur = Utilisateur::creer(array(
                'id_role' => 1,
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $email,
                'mdp' => password_hash($motDePasse, PASSWORD_DEFAULT),
            ));
            $jeton = Jeton::creer((int) $idUtilisateur, 'verif_email', null, '+24 hours');
            self::journaliserLien('Vérification de votre adresse e-mail', $email, '/verification/' . $jeton);
        } catch (Throwable $exception) {
            Flash::garderSaisie(array('nom' => $nom, 'prenom' => $prenom, 'email' => $email));
            Flash::erreur('Impossible de créer le compte. Vérifiez les informations saisies.');
            Flight::redirect('/inscription');
            return;
        }

        $_SESSION['_verification_user_id'] = (int) $idUtilisateur;
        $_SESSION['_verification_email'] = $email;
        Journal::ajouter('creation', 'utilisateur', (int) $idUtilisateur);
        Flash::garderSaisie(array());
        Flight::redirect('/verification-requise');
    }

    public static function formConnexion()
    {
        $email = $_SESSION['_auth_email'] ?? Flash::saisie('email');
        $etatTentative = TentativeConnexion::etat($email, $_SERVER['REMOTE_ADDR'] ?? '');
        $etat = $etatTentative['bloque'] ? 'bloque' : (!empty($_SESSION['_auth_erreur']) ? 'erreur' : 'normal');
        unset($_SESSION['_auth_erreur']);
        if ($etat === 'bloque') {
            http_response_code(429);
            header('Retry-After: ' . $etatTentative['secondes']);
        }
        Vue::afficher('auth/connexion', array(
            'maximumEchecs' => (int) Parametre::get('max_echecs_connexion', 5),
            'blocageMinutes' => (int) Parametre::get('blocage_minutes', 15),
            'etatConnexion' => $etat,
            'tentativesRestantes' => $etatTentative['tentatives_restantes'],
            'secondesRestantes' => $etatTentative['secondes'],
            'emailSaisi' => $email,
        ), 'Connexion');
    }

    public static function connecter()
    {
        $email = self::postTexte('email');
        $motDePasse = self::postTexte('password', false);
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $_SESSION['_auth_email'] = $email;

        $etat = TentativeConnexion::etat($email, $ip);
        if ($etat['bloque']) {
            self::afficherEtatBloque($email, $etat);
            return;
        }

        $utilisateur = Utilisateur::trouverParEmail($email);
        $hashFactice = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
        $motDePasseValide = $utilisateur
            ? password_verify($motDePasse, $utilisateur['mdp'])
            : password_verify($motDePasse, $hashFactice);
        $succes = (bool) ($utilisateur && $motDePasseValide);
        TentativeConnexion::ajouter($email, $ip, $succes);

        if (!$succes) {
            Flash::garderSaisie(array('email' => $email));
            $_SESSION['_auth_erreur'] = true;
            $etat = TentativeConnexion::etat($email, $ip);
            if ($etat['bloque']) {
                self::afficherEtatBloque($email, $etat);
                return;
            }
            Flash::erreur('E-mail ou mot de passe incorrect');
            Flight::redirect('/connexion');
            return;
        }

        unset($_SESSION['_auth_email'], $_SESSION['_auth_erreur']);
        Flash::garderSaisie(array());

        if (empty($utilisateur['email_verifie_le'])) {
            $_SESSION['_verification_user_id'] = (int) $utilisateur['id'];
            $_SESSION['_verification_email'] = (string) $utilisateur['email'];
            Flight::redirect('/verification-requise');
            return;
        }

        Auth::connecter($utilisateur['id']);
        Journal::ajouter('connexion', 'connexion', (int) $utilisateur['id']);
        Flash::succes('Connexion réussie.');
        Flight::redirect('/');
    }

    private static function afficherEtatBloque($email, $etat)
    {
        http_response_code(429);
        header('Retry-After: ' . (int) $etat['secondes']);
        Vue::afficher('auth/connexion', array(
            'maximumEchecs' => (int) Parametre::get('max_echecs_connexion', 5),
            'blocageMinutes' => (int) Parametre::get('blocage_minutes', 15),
            'etatConnexion' => 'bloque',
            'tentativesRestantes' => 0,
            'secondesRestantes' => (int) $etat['secondes'],
            'emailSaisi' => $email,
        ), 'Connexion');
    }

    public static function deconnecter()
    {
        $utilisateur = Auth::utilisateur();
        if ($utilisateur) {
            Journal::ajouter('deconnexion', 'connexion', (int) $utilisateur['id']);
        }
        Auth::deconnecter();
        unset($_SESSION['_verification_user_id'], $_SESSION['_verification_email']);
        Flash::succes('Vous êtes déconnecté.');
        Flight::redirect('/connexion');
    }

    private static function motDePasseSolide($motDePasse)
    {
        $correspondances = array();
        $resultat = preg_match_all('/./us', $motDePasse, $correspondances);

        return $resultat !== false
            && $resultat >= 6
            && preg_match('/\p{Lu}/u', $motDePasse) === 1
            && preg_match('/\p{Ll}/u', $motDePasse) === 1
            && preg_match('/\d/u', $motDePasse) === 1
            && preg_match('/[^\p{L}\p{N}\s]/u', $motDePasse) === 1;
    }

    private static function postTexte($champ, $nettoyer = true)
    {
        $valeur = $_POST[$champ] ?? '';
        if (!is_string($valeur)) {
            return '';
        }

        return $nettoyer ? trim($valeur) : $valeur;
    }

    public static function formOubli()
    {
        Vue::afficher('auth/mot_de_passe_oublie', array(), 'Mot de passe oublié');
    }

    public static function envoyerOubli()
    {
        $email = self::postTexte('email');
        $utilisateur = filter_var($email, FILTER_VALIDATE_EMAIL) ? Utilisateur::trouverParEmail($email) : null;

        if ($utilisateur) {
            try {
                if (Jeton::demandesDerniereHeure((int) $utilisateur['id'], 'reset_mdp') < 3) {
                    $jeton = Jeton::creer((int) $utilisateur['id'], 'reset_mdp');
                    self::journaliserLien('Réinitialisation du mot de passe', $email, '/reinitialisation/' . $jeton);
                }
            } catch (Throwable $exception) {
                error_log('[auth] échec de création du lien de réinitialisation');
            }
        }

        Flash::garderSaisie(array());
        Flash::succes('Si un compte correspond à cette adresse, le lien de réinitialisation se trouve dans data/emails.log dans le projet');
        Flight::redirect('/mot-de-passe-oublie');
    }

    public static function formReinit($jeton)
    {
        $jeton = is_string($jeton) ? $jeton : '';
        Vue::afficher('auth/reinitialisation', array(
            'jeton' => $jeton,
            'valide' => Jeton::verifier($jeton, 'reset_mdp') !== null,
        ), 'Réinitialisation');
    }

    public static function reinitialiser($jeton)
    {
        $jeton = is_string($jeton) ? $jeton : '';
        if (!Jeton::verifier($jeton, 'reset_mdp')) {
            Flash::erreur('Ce lien de réinitialisation est invalide ou a expiré.');
            Flight::redirect('/mot-de-passe-oublie');
            return;
        }

        $motDePasse = self::postTexte('password', false);
        $confirmation = self::postTexte('confirmation', false);
        if (!self::motDePasseSolide($motDePasse) || $motDePasse !== $confirmation) {
            Flash::erreur($motDePasse !== $confirmation
                ? 'Les deux mots de passe ne correspondent pas.'
                : 'Le mot de passe doit contenir au moins 6 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.');
            Flight::redirect('/reinitialisation/' . rawurlencode($jeton));
            return;
        }

        $pdo = Flight::db();
        try {
            $pdo->beginTransaction();
            $information = Jeton::verifier($jeton, 'reset_mdp');
            if (!$information
                || !Utilisateur::enregistrerMotDePasse((int) $information['id_utilisateur'], $motDePasse)
                || !Jeton::consommer($jeton, 'reset_mdp')) {
                throw new RuntimeException('Jeton invalide ou expiré.');
            }
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            Flash::erreur('Ce lien de réinitialisation est invalide ou a expiré.');
            Flight::redirect('/mot-de-passe-oublie');
            return;
        }

        Flash::succes('Mot de passe modifié. Vous pouvez vous connecter.');
        Flight::redirect('/connexion');
    }

    private static function journaliserLien($titre, $email, $chemin)
    {
        $cheminData = __DIR__ . '/../../data';
        if (!is_dir($cheminData)) {
            mkdir($cheminData, 0775, true);
        }

        $emailSecurise = str_replace(array("\r", "\n", "\t"), '', trim($email));
        $ligne = gmdate('Y-m-d H:i:s') . " UTC\t" . $titre
            . "\t" . $emailSecurise
            . "\thttp://localhost:8000" . $chemin . PHP_EOL;
        if (file_put_contents($cheminData . '/emails.log', $ligne, FILE_APPEND | LOCK_EX) === false) {
            error_log('[auth] impossible d’écrire dans data/emails.log');
        }
    }

    public static function formDemandeVerification()
    {
        Vue::afficher('auth/verification_demander', array(), 'Vérifier votre adresse e-mail');
    }

    public static function demanderVerification()
    {
        $email = self::postTexte('email');
        $utilisateur = filter_var($email, FILTER_VALIDATE_EMAIL)
            ? Utilisateur::trouverParEmail($email)
            : null;

        if ($utilisateur && empty($utilisateur['email_verifie_le'])) {
            if (Jeton::demandesDerniereHeure((int) $utilisateur['id'], 'verif_email') < 3) {
                try {
                    $jeton = Jeton::creer((int) $utilisateur['id'], 'verif_email', null, '+24 hours');
                    self::journaliserLien('Vérification de votre adresse e-mail', $utilisateur['email'], '/verification/' . $jeton);
                } catch (Throwable $exception) {
                    error_log('[auth] échec de la demande de vérification');
                }
            }

            $_SESSION['_verification_user_id'] = (int) $utilisateur['id'];
            $_SESSION['_verification_email'] = (string) $utilisateur['email'];
        }

        Flash::garderSaisie(array());
        Flash::succes('Si ce compte existe et n’est pas vérifié, un lien se trouve dans data/emails.log.');
        Flight::redirect('/verification-demander');
    }

    public static function verificationRequise()
    {
        $utilisateurConnecte = Auth::utilisateur();
        $idEnAttente = (int) ($_SESSION['_verification_user_id'] ?? 0);

        if ($utilisateurConnecte && empty($utilisateurConnecte['email_verifie_le'])) {
            $idEnAttente = (int) $utilisateurConnecte['id'];
            $_SESSION['_verification_user_id'] = $idEnAttente;
            $_SESSION['_verification_email'] = $utilisateurConnecte['email'];
        }

        if (!$idEnAttente) {
            Flight::redirect('/connexion');
            return;
        }

        $utilisateur = Utilisateur::trouverParId($idEnAttente);
        if (!$utilisateur) {
            unset($_SESSION['_verification_user_id'], $_SESSION['_verification_email']);
            Flight::redirect('/connexion');
            return;
        }

        if (!empty($utilisateur['email_verifie_le'])) {
            Vue::afficher('auth/verification_confirme', array(
                'email' => $utilisateur['email'],
            ), 'Adresse e-mail vérifiée');
            return;
        }

        Vue::afficher('auth/verification_requise', array(
            'email' => (string) ($_SESSION['_verification_email'] ?? $utilisateur['email']),
            'verifie' => !empty($utilisateur['email_verifie_le']),
        ), 'Vérifiez votre adresse e-mail');
    }

    public static function verificationEtat()
    {
        $idEnAttente = (int) ($_SESSION['_verification_user_id'] ?? 0);
        $utilisateur = $idEnAttente ? Utilisateur::trouverParId($idEnAttente) : null;
        Flight::json(array(
            'verifie' => (bool) ($utilisateur && !empty($utilisateur['email_verifie_le'])),
        ), 200);
    }

    public static function confirmerVerification()
    {
        $idEnAttente = (int) ($_SESSION['_verification_user_id'] ?? 0);
        $utilisateur = $idEnAttente ? Utilisateur::trouverParId($idEnAttente) : null;

        if (!$utilisateur || empty($utilisateur['email_verifie_le'])) {
            Flash::erreur('Votre adresse e-mail n’est pas encore vérifiée.');
            Flight::redirect('/verification-requise');
            return;
        }

        unset($_SESSION['_verification_user_id'], $_SESSION['_verification_email']);
        Auth::connecter((int) $utilisateur['id']);
        Journal::ajouter('connexion', 'connexion', (int) $utilisateur['id']);
        Flash::succes('Adresse vérifiée. Vous êtes maintenant connecté.');
        Flight::redirect('/');
    }

    public static function verifierEmail($jeton)
    {
        $jeton = is_string($jeton) ? $jeton : '';
        $information = Jeton::verifier($jeton);
        if (!$information) {
            Vue::afficher('auth/verification_email_erreur', array(), 'Lien de vérification invalide');
            return;
        }

        $utilisateur = Utilisateur::trouverParId((int) $information['id_utilisateur']);
        if (!$utilisateur) {
            Vue::afficher('auth/verification_email_erreur', array(), 'Lien de vérification invalide');
            return;
        }

        if ($information['type'] === 'changement_email') {
            $nouvelleEmail = (string) ($information['email_cible'] ?? '');
            if (!filter_var($nouvelleEmail, FILTER_VALIDATE_EMAIL)
                || Utilisateur::existeParEmail($nouvelleEmail, (int) $utilisateur['id'])) {
                Jeton::consommer($jeton, 'changement_email');
                Flash::erreur('Cette adresse e-mail est déjà utilisée ou n’est plus disponible.');
                Flight::redirect('/profil');
                return;
            }

            if (Jeton::consommer($jeton, 'changement_email')
                && Utilisateur::confirmerChangementEmail((int) $utilisateur['id'], $nouvelleEmail)) {
                Auth::connecter((int) $utilisateur['id']);
                Journal::ajouter('changement_email', 'utilisateur', (int) $utilisateur['id']);
                Flash::succes('Adresse e-mail remplacée et vérifiée.');
                Flight::redirect('/profil');
                return;
            }

            Vue::afficher('auth/verification_email_erreur', array(), 'Lien de vérification invalide');
            return;
        }

        if ($information['type'] !== 'verif_email') {
            Vue::afficher('auth/verification_email_erreur', array(), 'Lien de vérification invalide');
            return;
        }

        if (!empty($utilisateur['email_verifie_le'])) {
            Jeton::consommer($jeton, 'verif_email');
        } else if (!Jeton::consommer($jeton, 'verif_email')
            || !Utilisateur::marquerEmailVerifie((int) $utilisateur['id'])) {
            Vue::afficher('auth/verification_email_erreur', array(), 'Lien de vérification invalide');
            return;
        }

        Journal::ajouter('verification_email', 'utilisateur', (int) $utilisateur['id']);
        $_SESSION['_verification_user_id'] = (int) $utilisateur['id'];
        $_SESSION['_verification_email'] = $utilisateur['email'];
        Vue::afficher('auth/verification_email_succes', array(
            'email' => $utilisateur['email'],
        ), 'Adresse e-mail vérifiée');
    }

    public static function renvoyerVerification()
    {
        $utilisateur = Auth::utilisateur();
        $idEnAttente = (int) ($_SESSION['_verification_user_id'] ?? 0);
        if (!$utilisateur && $idEnAttente) {
            $utilisateur = Utilisateur::trouverParId($idEnAttente);
        }

        if (!$utilisateur) {
            Flight::redirect('/connexion');
            return;
        }

        if (!empty($utilisateur['email_verifie_le'])) {
            Flight::redirect('/');
            return;
        }

        if (Jeton::demandesDerniereHeure((int) $utilisateur['id'], 'verif_email') < 3) {
            try {
                $jeton = Jeton::creer((int) $utilisateur['id'], 'verif_email', null, '+24 hours');
                self::journaliserLien('Vérification de votre adresse e-mail', $utilisateur['email'], '/verification/' . $jeton);
            } catch (Throwable $exception) {
                error_log('[auth] échec du renvoi du lien de vérification');
            }
        }

        Flash::succes('Si nécessaire, un nouveau lien de vérification se trouve dans data/emails.log.');
        Flight::redirect('/verification-requise');
    }
}
