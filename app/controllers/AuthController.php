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
        } catch (PDOException $exception) {
            Flash::garderSaisie(array('nom' => $nom, 'prenom' => $prenom, 'email' => $email));
            Flash::erreur('Impossible de créer le compte. Vérifiez les informations saisies.');
            Flight::redirect('/inscription');
            return;
        }

        Flash::garderSaisie(array());
        Flash::succes('Compte créé. Vous pouvez vous connecter.');
        Journal::ajouter('creation', 'utilisateur', (int) $idUtilisateur);
        Flight::redirect('/connexion');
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
            Journal::ajouter('echec_connexion', 'connexion');
        }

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
        Auth::connecter($utilisateur['id']);
        Journal::ajouter('connexion', 'connexion', (int) $utilisateur['id']);
        Flash::garderSaisie(array());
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
        Auth::exigerRole('utilisateur');
        $utilisateur = Auth::utilisateur();
        Journal::ajouter('deconnexion', 'connexion', $utilisateur ? (int) $utilisateur['id'] : null);
        Auth::deconnecter();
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
        $emailValide = filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
        $limiteAtteinte = false;

        if ($emailValide) {
            try {
                $limiteAtteinte = !Jeton::demandeAutorisee($email);
            } catch (Throwable $exception) {
                error_log('[auth] échec de vérification de la limite de réinitialisation');
                $limiteAtteinte = true;
            }
        }

        $utilisateur = $emailValide && !$limiteAtteinte ? Utilisateur::trouverParEmail($email) : null;

        if ($utilisateur) {
            try {
                $jeton = Jeton::creer((int) $utilisateur['id']);
                self::journaliserLienReinitialisation($email, $jeton);
            } catch (Throwable $exception) {
                error_log('[auth] échec de création du lien de réinitialisation');
            }
        }

        Flash::garderSaisie(array());
        if ($limiteAtteinte) {
            $fenetreMinutes = max(1, (int) Parametre::get('fenetre_demandes_reinitialisation_minutes', 15));
            Flash::erreur('Trop de demandes ont été effectuées récemment. Veuillez attendre '
                . $fenetreMinutes . ' minutes avant de faire une nouvelle demande.');
        } else {
            Flash::succes('Si un compte correspond à cette adresse, le lien de réinitialisation se trouve dans data/emails.log dans le projet');
        }
        Flight::redirect('/mot-de-passe-oublie');
    }

    public static function formReinit($jeton)
    {
        $jeton = is_string($jeton) ? $jeton : '';
        Vue::afficher('auth/reinitialisation', array(
            'jeton' => $jeton,
            'valide' => Jeton::verifier($jeton) !== null,
        ), 'Réinitialisation');
    }

    public static function reinitialiser($jeton)
    {
        $jeton = is_string($jeton) ? $jeton : '';
        if (!Jeton::verifier($jeton)) {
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
            $information = Jeton::verifier($jeton);
            if (!$information
                || !Utilisateur::enregistrerMotDePasse((int) $information['id_utilisateur'], $motDePasse)
                || !Jeton::consommer($jeton)) {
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

    private static function journaliserLienReinitialisation($email, $jeton)
    {
        $chemin = __DIR__ . '/../../data/emails.log';
        $emailSecurise = str_replace(array("\r", "\n", "\t"), '', trim($email));
        $ligne = gmdate('Y-m-d H:i:s') . " UTC\t" . $emailSecurise
            . "\thttp://localhost:8000/reinitialisation/" . $jeton . PHP_EOL;
        if (file_put_contents($chemin, $ligne, FILE_APPEND | LOCK_EX) === false) {
            error_log('[auth] impossible d’écrire dans data/emails.log');
        }
    }
}
