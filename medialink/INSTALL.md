# Installation et exploitation
## Prérequis
Docker Desktop avec conteneurs Linux, Docker Compose et Internet pour télécharger les images et dépendances.
Toutes les commandes suivantes sont exécutées depuis medialink/.

## Configuration
Copier .env.example vers .env.local. Définir APP_SECRET, MYSQL_PASSWORD, MYSQL_ROOT_PASSWORD et DEMO_PASSWORD avec des valeurs aléatoires distinctes.
Utiliser des secrets hexadécimaux ; DEMO_PASSWORD doit contenir au moins 16 caractères.
Ne jamais committer .env.local. Le mot de passe de démonstration est commun aux comptes fictifs et n'est pas affiché dans les journaux.

## Démarrage et initialisation
```powershell
docker compose --env-file .env.local up --build -d
docker compose --env-file .env.local exec -T app composer run-script post-update-cmd --no-interaction
docker compose --env-file .env.local exec -T app php bin/console doctrine:migrations:migrate --no-interaction
```
Sur une base neuve uniquement, charger les fixtures :
```powershell
docker compose --env-file .env.local exec -T app php bin/console doctrine:fixtures:load --append --no-interaction
```
Cette commande ne purge pas la base ; ne pas la répéter sur une base déjà alimentée.

Application : http://localhost:8088/catalogue. Le serveur PHP intégré est limité à localhost pour le développement.
Le compte applicatif MySQL est medialink ; root sert uniquement à l'initialisation des droits de test. La séparation des privilèges migration/exécution reste à compléter.
Ne pas importer le SQL de référence : le schéma provient des migrations Doctrine.

## Comptes fictifs
Les comptes adherent@medialink.test, bibliothecaire@medialink.test et admin@medialink.test sont présents dans la base.
Leur mot de passe est DEMO_PASSWORD. Connexion : http://localhost:8088/connexion. Les rôles et autorisations sont actifs.

## Base MySQL de test distincte
Créer une fois la base et ses droits :
```powershell
Get-Content docker/creer-base-test.sql | docker compose --env-file .env.local exec -T database sh -c 'MYSQL_PWD=$MYSQL_ROOT_PASSWORD mysql -uroot'
docker compose --env-file .env.local exec -T -e APP_ENV=test app php bin/console doctrine:migrations:migrate --no-interaction
docker compose --env-file .env.local exec -T -e APP_ENV=test app php bin/console doctrine:fixtures:load --append --no-interaction
```
La dernière commande concerne uniquement le premier chargement de la base de test.
Exécuter les tests autant que nécessaire sans recharger les fixtures :
```powershell
docker compose --env-file .env.local exec -T -e APP_ENV=test -e APP_DEBUG=0 app php vendor/bin/phpunit
```
Résultat exécuté : 40 tests, 235 assertions, dont deux tests réellement concurrents.

## Vérifications et persistance
```powershell
docker compose --env-file .env.local exec -T app php bin/console doctrine:schema:validate
docker compose --env-file .env.local exec -T app php bin/console lint:twig templates
docker compose --env-file .env.local exec -T app composer audit
```
Volumes persistants : database_data, app_var, app_vendor et app_bundles.
Le redémarrage de MySQL a été testé sans perte de données. Ne pas supprimer ces volumes pour corriger une erreur.

## Vérification visuelle
scripts/verifier-ui.mjs utilise Node 24 et un Chrome de développement lancé en mode headless avec débogage local sur le port 9223 et un profil isolé.
Il capture le catalogue à cinq largeurs, vérifie les débordements et les interactions mobiles. Captures dans var/captures/ (hors Git).
scripts/verifier-gestion.mjs vérifie aussi les connexions réelles des trois rôles et capture les espaces privés, y compris sur mobile, sans afficher le mot de passe local.

## Dépannage
- Docker indisponible : démarrer Docker Desktop.
- Variable manquante : vérifier .env.local et --env-file.
- Cache ou assets lents sur Windows : conserver les volumes Linux app_var, app_vendor et app_bundles.
- OPcache est intégré à PHP 8.5 : ne pas installer une extension séparée.
- Nouvelle dépendance : reconstruire l'image, puis exécuter composer install dans app pour synchroniser le volume app_vendor.
- Une migration en échec doit être corrigée sans désactiver les clés étrangères.

## Limites de livraison
L'installation a été exécutée sur cette machine avec deux bases neuves, pas sur une machine indépendante propre.
Les migrations et fixtures ne sont pas encore orchestrées automatiquement au premier démarrage.
Le service Docker expirations traite automatiquement les réservations chaque minute ; consulter docs/UTILISATION.md pour les parcours et règles.

## Mise à jour d'une installation existante
Ne pas recharger les fixtures. Appliquer uniquement la migration additive :
~~~powershell
docker compose --env-file .env.local up -d --build
docker compose --env-file .env.local exec -T app php bin/console doctrine:migrations:migrate --no-interaction
~~~
Le service expirations utilise l'image de l'application et sa base ; ses logs sont consultables avec :
~~~powershell
docker compose --env-file .env.local logs --tail 20 expirations
~~~
La migration Version20261130210000 ajoute seulement la justification des pénalités ; aucun historique n'est supprimé.
Pour la base de test existante, appliquer également cette migration avec -e APP_ENV=test, sans recharger les fixtures.
Les tests transactionnels annulent leurs écritures ; les tests concurrents et fonctionnels nettoient uniquement leurs propres enregistrements dans la base de test.