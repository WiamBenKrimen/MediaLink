# Installation et exploitation
Prérequis : Docker Desktop Linux, Docker Compose et PowerShell ; réseau pour télécharger images et dépendances. Commandes depuis medialink/.

## Installation existante — port 8088
~~~powershell
docker compose --env-file .env.local up -d
docker compose --env-file .env.local exec -T app php bin/console doctrine:migrations:migrate --no-interaction
~~~
Base déjà alimentée : ne pas recharger les fixtures ni supprimer les volumes. Secrets dans .env.local, exclu de Git.

## Installation autonome depuis zéro — port 8089
~~~powershell
.\lancer-livraison.ps1 -Demonstration
~~~
Secrets aléatoires distincts générés dans .env.livraison.local, image construite et services attendus en état sain.
Projet medialink-livraison avec ses propres volumes, sans montage du code ni vendor de l’hôte.
Démarrage : attente MySQL, migrations, assets EasyAdmin, cache puis serveur HTTP.
Le service expirations traite les réservations chaque minute.
-Demonstration charge volontairement les fixtures sur base vide uniquement ; sans cette option, seul le schéma est créé.
Réexécuter sans -Demonstration pour une mise à jour sans recharge des données.

Validation isolée exécutée :
~~~powershell
.\lancer-livraison.ps1 -Projet medialink-validation -Port 8089 -Demonstration
~~~
Choisir un port libre. Le fichier local est partagé entre projets autonomes de cette copie ; ne pas remplacer ses secrets après initialisation.

## Comptes
Après fixtures : adherent@medialink.test, bibliothecaire@medialink.test, admin@medialink.test.
Mot de passe : DEMO_PASSWORD du fichier local de l’installation. Aucun affichage dans les journaux.
Sans fixtures, aucun compte de démonstration.
Connexion /connexion, administration /admin, espace adhérent /mon-espace.

## Base MySQL de test distincte
Créer une fois les droits de mediatheque_db_test :
~~~powershell
Get-Content docker/creer-base-test.sql | docker compose --env-file .env.local exec -T database sh -c 'MYSQL_PWD=$MYSQL_ROOT_PASSWORD mysql -uroot'
docker compose --env-file .env.local exec -T -e APP_ENV=test app php bin/console doctrine:migrations:migrate --no-interaction
~~~
Seulement lors de la première initialisation de cette base de test vide :
~~~powershell
docker compose --env-file .env.local exec -T -e APP_ENV=test app php bin/console doctrine:fixtures:load --append --no-interaction
~~~
Puis, sans recharger les fixtures :
~~~powershell
docker compose --env-file .env.local exec -T -e APP_ENV=test -e APP_DEBUG=0 app php bin/console cache:clear
docker compose --env-file .env.local exec -T -e APP_ENV=test -e APP_DEBUG=0 app php vendor/bin/phpunit
~~~
Purger le cache test après modification des services ou templates avec APP_DEBUG=0.
Les tests transactionnels annulent leurs écritures ; les tests fonctionnels et concurrents nettoient leurs propres enregistrements.

## Contrôles
~~~powershell
docker compose --env-file .env.local exec -T app php bin/console doctrine:schema:validate
docker compose --env-file .env.local exec -T app php bin/console lint:twig templates
docker compose --env-file .env.local exec -T app php bin/console lint:container
docker compose --env-file .env.local exec -T app composer audit
~~~
Captures : Node 24 et Chrome headless avec profil isolé et débogage local 9223.
Scripts verifier-accueil.mjs, verifier-ui.mjs, verifier-gestion.mjs et verifier-final.mjs.
Captures dans var/captures/, hors Git. Résultats : docs/VALIDATION.md.
Les contrôles automatiques ne constituent pas une certification d’accessibilité.

## Exploitation
~~~powershell
docker compose --env-file .env.local logs --tail 20 expirations
docker compose --env-file .env.local exec -T app php bin/console app:reservations:expirer
~~~
En installation autonome, ajouter -f compose.livraison.yaml -p NOM_PROJET et utiliser .env.livraison.local.
Ne jamais utiliser down -v pour une mise à jour.
L’API Open Library est facultative ; elle est sollicitée seulement lors des recherches ISBN.
Limites : vingt notices par lot, CSV 64 Ko ; voir docs/STATISTIQUES_ET_IMPORT.md.

## Limites
Serveur PHP intégré destiné à la présentation locale, port lié à localhost.
Un hébergement Internet demande serveur adapté, HTTPS, sauvegardes, supervision et séparation des droits SQL migration/exécution.
Installation propre exécutée sur de nouveaux volumes Docker sur cette machine, pas sur un second ordinateur.

## Vérification ciblée de l’espace adhérent
node scripts/verifier-adherent.mjs vérifie les six onglets aux cinq résolutions, la grille 3/2/1 et la déconnexion, avec le même Chrome de développement sur 9223.
Les captures ne modifient ni les prêts ni les coordonnées du compte de démonstration.
Les scénarios métier et mots de passe sont testés uniquement sur mediatheque_db_test.

## Vérification avant publication du 2 décembre 2026

Les deux configurations Compose et la syntaxe PowerShell du lanceur sont valides ; les quatre migrations sont présentes, le schéma courant est synchronisé et les ressources Twig/services sont valides. Le lanceur autonome n’a pas été réexécuté à cette étape : aucune base existante ni aucun volume n’a été réinitialisé. Le garde des fixtures a été relu ; il refuse une base contenant des utilisateurs ou des œuvres.

Les comptes admin@medialink.test, bibliothecaire@medialink.test et adherent@medialink.test ont été contrôlés en lecture seule sur l’installation existante : actif, rôle attendu et correspondance du mot de passe configuré avec le hachage. Les mots de passe restent dans le fichier local propre à chaque installation. Une base sans fixtures ne contient pas ces comptes.

Résultats actuels : **91 tests, 3 478 assertions et 17 contrôles Chrome réussis** pour les collections publiques. Les preuves détaillées sont dans [docs/COLLECTIONS_PAR_MEDIATHEQUE.md](docs/COLLECTIONS_PAR_MEDIATHEQUE.md). Les images téléversées sont conservées dans /app/var/covers du volume app_var : sauvegarder ces fichiers en plus de MySQL, comme expliqué dans le README.
