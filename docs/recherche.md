# Note de recherche

Cette note relie les choix du projet aux recommandations consultées. Les recommandations donnent un cadre ; les valeurs propres au projet restent des réglages à valider selon le déploiement.

## Mot de passe

- Le projet utilise `password_hash()` et `password_verify()` ; PHP gère l’algorithme et le sel, plutôt que de stocker un mot de passe en clair ([documentation PHP](https://www.php.net/manual/fr/function.password-hash.php), [OWASP Password Storage](https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html)).
- La règle actuelle impose 6 caractères et des majuscules, minuscules, chiffres et caractères spéciaux. C’est le choix demandé pour le projet, mais NIST recommande au moins 15 caractères pour un mot de passe seul et déconseille les règles de composition : cette règle devra être réexaminée avant un usage réel ([NIST SP 800-63B-4](https://pages.nist.gov/800-63-4/sp800-63b/authenticators/)).
- L’application devrait aussi accepter les phrases de passe plus longues et comparer les nouveaux mots de passe à une liste de mots de passe compromis, comme le recommande NIST.

## Session et jeton de réinitialisation

- L’identifiant de session reste côté navigateur dans un cookie ; les informations de compte restent côté serveur. Après connexion, l’identifiant de session est renouvelé, ce qui réduit le risque de fixation de session ([OWASP Session Management](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html)).
- Le lien de réinitialisation contient un jeton aléatoire à usage unique ; seule son empreinte SHA-256 est enregistrée. Le projet le fait expirer après **1 heure** : c’est un réglage de sécurité du projet, pas une durée imposée par OWASP, qui demande un jeton aléatoire, expirant et à usage unique ([OWASP Forgot Password](https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html)).
- Point ouvert : les liens sont écrits dans `data/emails.log` pour le développement. En production, il faudra les envoyer par e-mail et protéger ce canal ainsi que les journaux.

## Authentification et autorisation

- L’authentification vérifie l’identité (connexion) ; l’autorisation décide si cette identité peut effectuer l’action demandée. Un bouton masqué dans l’interface ne protège pas une route.
- Le serveur vérifie donc le rôle au début de chaque action protégée ; les rôles utilisateur, gestionnaire et admin suivent les niveaux définis dans `todo.md`. OWASP recommande de vérifier les permissions à chaque requête et de refuser par défaut ([OWASP Authorization](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html)).
- L’inscription publique attribue le rôle utilisateur côté serveur. Point ouvert : garder l’inscription publique convient au projet scolaire, mais un vrai déploiement pourrait exiger une invitation ou une validation par un administrateur.

## Routes et organisation MVC

- Les routes Flight associent une méthode HTTP et un chemin à un contrôleur ; les chemins spécifiques comme `/livres/nouveau` doivent précéder une route paramétrée comme `/livres/@id` ([documentation Flight sur le routage](https://docs.flightphp.com/en/v3/learn/routing)).
- Le contrôleur vérifie l’accès et les données, le modèle exécute le SQL préparé, puis la vue présente le résultat. Cette séparation garde les règles métier hors du HTML et les requêtes SQL hors des vues, comme défini dans le contrat du projet.
- Les actions qui modifient les données utilisent POST et un jeton CSRF vérifié côté serveur ([OWASP CSRF Prevention](https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html)).

## Pagination : serveur plutôt que navigateur

- Les listes sont paginées côté serveur avec `LIMIT` et `OFFSET` : le navigateur ne reçoit que la page demandée, et recherche, filtres et tri s’appliquent avant la pagination ([SQLite SELECT](https://www.sqlite.org/lang_select.html)).
- Le projet affiche **20 lignes par page**, valeur de présentation choisie pour les écrans de gestion, et conserve les filtres dans l’URL pour permettre le partage et le retour à la même liste.
- Pour un très grand volume de données, une pagination par curseur pourrait mieux évoluer ; le volume attendu ici ne justifie pas cette complexité.

## Requêtes N+1

- Le problème N+1 apparaît quand une liste déclenche ensuite une requête supplémentaire pour chaque ligne. Les jointures et agrégations permettent de lire les données liées en lot ([Microsoft Learn, efficient querying](https://learn.microsoft.com/en-us/ef/core/performance/efficient-querying)).
- Les listes de livres et d’emprunts utilisent des requêtes SQL jointes ou agrégées ; la fiche d’un emprunt utilise deux requêtes fixes (en-tête puis lignes), et non une requête par livre.
- Les nouvelles listes devront conserver ce principe ; il reste à vérifier les requêtes de chaque écran lors de la revue de code.

## Validation des données

- Les validations JavaScript ou HTML aident l’utilisateur, mais peuvent être contournées ; chaque donnée doit donc être contrôlée aussi côté serveur ([OWASP Input Validation](https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html)).
- Les contrôleurs vérifient les champs obligatoires, formats, rôles et identifiants reçus ; le modèle utilise des requêtes préparées pour séparer les valeurs du SQL.
- Une contrainte en base (unicité, clé étrangère) complète la validation applicative pour les règles qui doivent rester vraies même lors de requêtes concurrentes.

## Double envoi et CSRF

- Le jeton CSRF empêche un autre site de forger une requête au nom de la session ; il ne bloque pas deux clics de l’utilisateur. Les formulaires POST vérifient le jeton côté serveur ([OWASP CSRF Prevention](https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html)).
- Le bouton peut être désactivé après le premier clic pour donner un retour immédiat, mais la protection réelle repose sur les transactions, contraintes uniques et vérifications métier côté serveur ([SQLite Transactions](https://www.sqlite.org/lang_transaction.html)).
- Pour créer un emprunt, le projet doit notamment vérifier dans une transaction qu’un livre n’est pas déjà emprunté ; les formulaires simples sans clé d’idempotence peuvent encore accepter une répétition si aucune contrainte ne l’empêche.

## Suppression logique et définitive

- La suppression logique renseigne `supprime_le` : l’élément disparaît des listes actives et peut être restauré. La suppression définitive efface la ligne et ne permet pas de récupérer ses données ; les deux actions ont donc des confirmations et des droits distincts.
- Le projet garde une corbeille restaurable et autorise la purge définitive seulement si l’élément n’est pas référencé par l’historique des emprunts. Ce compromis conserve les données utiles à l’historique tout en permettant une purge contrôlée.
- Les clés étrangères et les règles métier doivent empêcher la suppression d’éléments encore utilisés ; les cadres ORM documentent aussi le principe de filtres globaux et de restauration des suppressions logiques ([Laravel, Eloquent soft deletes](https://laravel.com/docs/12.x/eloquent#soft-deleting)).

## Indicateurs et graphique

- Les nombres du tableau de bord doivent provenir des mêmes requêtes et filtres que les listes : ainsi, « disponibles », « empruntés » et « en retard » gardent une définition cohérente. La date de calcul aide à interpréter les chiffres.
- Un graphique en barres convient pour comparer le nombre d’emprunts par jour ; Chart.js prend en charge ce type de série ([documentation Chart.js, bar chart](https://www.chartjs.org/docs/latest/charts/bar.html)).
- Le tableau de bord gestionnaire propose **7 ou 30 jours** : ce sont deux périodes de lecture choisies pour le projet, et non des seuils de sécurité. Le graphique doit garder un résumé accessible en texte.

## Vérification supplémentaire du profil

- Changer l’adresse e-mail ou le mot de passe est sensible : demander le mot de passe actuel réduit le risque qu’une personne profitant d’une session ouverte modifie le compte ([OWASP Authentication](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html)).
- Le profil demande le mot de passe actuel lors d’un changement d’e-mail et l’ancien mot de passe pour en choisir un nouveau. Le rôle n’est jamais modifiable depuis ce formulaire.
- Une notification envoyée à l’ancienne adresse après changement serait une amélioration utile, mais elle dépend de la mise en place d’un vrai envoi de courriels.

## États de l’écran et accessibilité

- Chaque page doit distinguer les états normal, chargement, succès, erreur et liste vide ; les messages d’état doivent être annoncés aux technologies d’assistance ([W3C, Status Messages](https://www.w3.org/WAI/WCAG22/Understanding/status-messages.html)).
- Pour le texte courant, WCAG 2.2 demande un contraste d’au moins **4,5:1** (et **3:1** pour le grand texte) ; il faut mesurer les couleurs du thème avant de déclarer la conformité ([W3C, Contrast Minimum](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html)).
- WCAG 2.2 fixe **24 × 24 pixels CSS** comme taille minimale de cible dans les cas concernés ; les boutons importants devraient être plus faciles à toucher et le focus clavier doit rester visible ([W3C, Target Size](https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html), [Focus Appearance](https://www.w3.org/WAI/WCAG22/Understanding/focus-appearance.html)).

## Erreurs sans détails techniques

- Les erreurs destinées aux utilisateurs doivent expliquer la prochaine étape sans afficher SQL, chemins locaux, traces PHP, jetons ou secrets ; les détails utiles au diagnostic restent dans des journaux protégés ([OWASP Error Handling](https://cheatsheetseries.owasp.org/cheatsheets/Error_Handling_Cheat_Sheet.html)).
- Le projet renvoie une page 500 générique hors mode debug et utilise un message identique pour un e-mail ou un mot de passe incorrect, afin de ne pas révéler si un compte existe.
- En développement, le mode debug peut afficher plus d’informations : il doit être désactivé avant tout déploiement.

## Décisions et points à revoir

- **À revoir avant production :** mot de passe minimum de 6 caractères avec règles de composition, inscription ouverte, liens de réinitialisation dans un fichier, configuration HTTPS et sécurité des cookies.
- **À vérifier par mesure ou revue :** contraste réel des couleurs, taille des cibles, protection contre les répétitions des actions sensibles et cohérence des indicateurs du tableau de bord.
- Ces points ne sont pas présentés comme conformes par le seul fait qu’une fonctionnalité existe ; ils demandent une vérification sur l’environnement de déploiement.
