<?php

class ParametreController
{
    private const REGLES = array(
        'duree_pret_jours' => array('min' => 1, 'max' => 365),
        'max_livres_client' => array('min' => 1, 'max' => 20),
        'max_echecs_connexion' => array('min' => 1, 'max' => 20),
        'blocage_minutes' => array('min' => 1, 'max' => 1440),
        'max_demandes_reinitialisation' => array('min' => 1, 'max' => 20),
        'fenetre_demandes_reinitialisation_minutes' => array('min' => 1, 'max' => 1440),
    );

    public static function afficher()
    {
        Auth::exigerRole('admin');

        $valeurs = Parametre::tous();
        foreach ($valeurs as $cle => $valeur) {
            if (isset($_SESSION['_saisie_parametres'][$cle])) {
                $valeurs[$cle] = $_SESSION['_saisie_parametres'][$cle];
            }
        }
        unset($_SESSION['_saisie_parametres']);

        $erreurs = $_SESSION['_erreurs_parametres'] ?? array();
        unset($_SESSION['_erreurs_parametres']);

        Vue::afficher('parametres/index', array(
            'titre_page' => 'Paramètres',
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
        ), 'Paramètres');
    }

    public static function enregistrer()
    {
        Auth::exigerRole('admin');

        $valeurs = array();
        $erreurs = array();
        foreach (self::REGLES as $cle => $regle) {
            $saisie = $_POST[$cle] ?? '';
            $saisie = is_string($saisie) ? trim($saisie) : '';
            $entier = filter_var($saisie, FILTER_VALIDATE_INT);

            if ($entier === false || $entier < $regle['min'] || $entier > $regle['max']) {
                $erreurs[$cle] = 'Saisissez un nombre entier entre ' . $regle['min'] . ' et ' . $regle['max'] . '.';
                $valeurs[$cle] = $saisie;
            } else {
                $valeurs[$cle] = (string) $entier;
            }
        }

        if ($erreurs) {
            $_SESSION['_erreurs_parametres'] = $erreurs;
            $_SESSION['_saisie_parametres'] = $valeurs;
            Flash::erreur('Vérifiez les paramètres indiqués.');
            Flight::redirect('/parametres');
            return;
        }

        Parametre::enregistrerTous($valeurs);
        Flash::succes('Les paramètres ont été enregistrés.');
        Flight::redirect('/parametres');
    }
}
