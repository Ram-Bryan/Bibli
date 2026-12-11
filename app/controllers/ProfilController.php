<?php

class ProfilController
{
    public static function afficher()
    {
        Auth::exigerRole('utilisateur');
        $utilisateur = Auth::utilisateur();
        Vue::afficher('profil/index', array(
            'utilisateur' => $utilisateur,
            'emailChangeEnAttente' => Jeton::emailChangeEnAttente((int) $utilisateur['id']),
            'preferences' => PreferenceUtilisateur::obtenir((int) $utilisateur['id']),
        ), 'Mon profil');
    }

    public static function modifier()
    {
        Auth::exigerRole('utilisateur');
        $utilisateur = Auth::utilisateur();
        $id = (int) $utilisateur['id'];
        $donnees = array(
            'nom' => self::post('nom'), 'prenom' => self::post('prenom'),
            'langue' => self::post('langue'), 'email' => self::post('email'),
        );
        $erreurs = array();
        if ($donnees['nom'] === '') $erreurs['nom'] = 'Le nom est obligatoire.';
        if ($donnees['prenom'] === '') $erreurs['prenom'] = 'Le prénom est obligatoire.';
        if (!filter_var($donnees['email'], FILTER_VALIDATE_EMAIL)) $erreurs['email'] = 'Saisissez une adresse e-mail valide.';
        if (!in_array($donnees['langue'], array('fr', 'en'), true)) $erreurs['langue'] = 'Choisissez une langue valide.';
        if (Utilisateur::existeParEmail($donnees['email'], $id)) $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
        if (strcasecmp(trim($donnees['email']), $utilisateur['email']) !== 0
            && !Utilisateur::verifierMotDePasse($id, self::post('mot_de_passe_actuel', false))) {
            $erreurs['mot_de_passe_actuel'] = 'Le mot de passe actuel est requis pour changer l’adresse e-mail.';
        }

        if ($erreurs) {
            Flash::erreursChamps($erreurs);
            Flash::garderSaisie($donnees);
            Flash::erreur('Vérifiez les informations saisies.');
            Flight::redirect('/profil');
            return;
        }

        try {
            if (strcasecmp(trim($donnees['email']), $utilisateur['email']) !== 0) {
                $jeton = Jeton::creer($id, 'changement_email', $donnees['email'], '+24 hours');
                $cheminData = __DIR__ . '/../../data';
                if (!is_dir($cheminData)) mkdir($cheminData, 0775, true);
                $ligne = gmdate('Y-m-d H:i:s') . " UTC\tChangement d'adresse e-mail\t"
                    . str_replace(array("\r", "\n", "\t"), '', $donnees['email'])
                    . "\thttp://localhost:8000/verification/" . $jeton . PHP_EOL;
                file_put_contents($cheminData . '/emails.log', $ligne, FILE_APPEND | LOCK_EX);
                Utilisateur::modifierProfilSansEmail($id, $donnees);
                Flash::garderSaisie(array());
                Flash::succes('Changement demandé. Confirmez la nouvelle adresse depuis data/emails.log.');
                Flight::redirect('/profil');
                return;
            }

            Utilisateur::modifierProfilSansEmail($id, $donnees);
        } catch (Throwable $exception) {
            Flash::erreursChamps(array('email' => 'Impossible de préparer ce changement d’adresse.'));
            Flash::garderSaisie($donnees);
            Flash::erreur('Impossible de modifier le profil.');
            Flight::redirect('/profil');
            return;
        }
        Flash::garderSaisie(array());
        Flash::succes('Profil modifié.');
        Flight::redirect('/profil');
    }

    public static function changerMotDePasse()
    {
        Auth::exigerRole('utilisateur');
        $id = (int) Auth::utilisateur()['id'];
        $ancien = self::post('ancien_mot_de_passe', false);
        $nouveau = self::post('nouveau_mot_de_passe', false);
        $confirmation = self::post('confirmation_mot_de_passe', false);
        $erreurs = array();
        if (!Utilisateur::verifierMotDePasse($id, $ancien)) $erreurs['ancien_mot_de_passe'] = 'Le mot de passe actuel est incorrect.';
        if (!self::motDePasseSolide($nouveau)) $erreurs['nouveau_mot_de_passe'] = 'Le mot de passe doit contenir au moins 6 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.';
        if ($nouveau !== $confirmation) $erreurs['confirmation_mot_de_passe'] = 'Les deux mots de passe ne correspondent pas.';

        if ($erreurs) {
            Flash::erreursChamps($erreurs);
            Flash::erreur('Vérifiez les mots de passe saisis.');
            Flight::redirect('/profil');
            return;
        }

        Utilisateur::enregistrerMotDePasse($id, $nouveau);
        Flash::garderSaisie(array());
        Flash::succes('Mot de passe modifié.');
        Flight::redirect('/profil');
    }

    public static function modifierPreferences()
    {
        Auth::exigerRole('utilisateur');
        $valeur = $_POST['notifications_actives'] ?? null;
        if (!is_string($valeur) || !in_array($valeur, array('0', '1'), true)) {
            Flash::erreur('Choisissez une valeur valide pour les notifications.');
            Flight::redirect('/profil');
            return;
        }

        PreferenceUtilisateur::enregistrerNotifications(
            (int) Auth::utilisateur()['id'],
            $valeur === '1'
        );
        Flash::succes('Préférences enregistrées.');
        Flight::redirect('/profil');
    }

    private static function post($nom, $trim = true)
    {
        $valeur = $_POST[$nom] ?? '';
        if (!is_string($valeur)) return '';
        return $trim ? trim($valeur) : $valeur;
    }

    private static function motDePasseSolide($motDePasse)
    {
        $longueur = preg_match_all('/./us', $motDePasse);
        return $longueur !== false && $longueur >= 6
            && preg_match('/\p{Lu}/u', $motDePasse) === 1
            && preg_match('/\p{Ll}/u', $motDePasse) === 1
            && preg_match('/\d/u', $motDePasse) === 1
            && preg_match('/[^\p{L}\p{N}\s]/u', $motDePasse) === 1;
    }
}