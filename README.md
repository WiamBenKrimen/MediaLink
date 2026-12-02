# MediaLink — gestion d’un réseau de médiathèques

Application du **sujet 4 du PFE Challenge EMC 2026**, destinée à un réseau de deux médiathèques. MediaLink gère le catalogue, les éditions, les exemplaires, les adhérents, les abonnements, les prêts, les réservations, les transferts et les pénalités.

Le projet Symfony est dans **`medialink/`**. Ce guide décrit la version présente dans l’espace de travail au **2 décembre 2026**.

## Sommaire

- [1. Démarrer le projet](#1-démarrer-le-projet)
- [2. Comptes et mots de passe](#2-comptes-et-mots-de-passe)
- [3. Nouvelle installation isolée](#3-nouvelle-installation-isolée)
- [4. Données réelles et connexion MySQL](#4-données-réelles-et-connexion-mysql)
- [5. Fonctionnalités et permissions](#5-fonctionnalités-et-permissions)
- [6. Catalogue et fiches professionnelles](#6-catalogue-et-fiches-professionnelles)
- [7. Circulation et règles métier](#7-circulation-et-règles-métier)
- [8. Import bibliographique](#8-import-bibliographique)
- [9. Architecture et modèle](#9-architecture-et-modèle)
- [10. Configuration et sauvegarde](#10-configuration-et-sauvegarde)
- [11. Tests et validation](#11-tests-et-validation)
- [12. Dépannage](#12-dépannage)
- [13. Limites](#13-limites)
- [14. Documentation](#14-documentation)

## Dépôt GitHub

Destination publique : [WiamBenKrimen/MediaLink](https://github.com/WiamBenKrimen/MediaLink).

Pour installer une copie du dépôt :

~~~powershell
git clone https://github.com/WiamBenKrimen/MediaLink.git
cd MediaLink/medialink
.\lancer-livraison.ps1 -Demonstration
~~~

Les fichiers de secrets et les bases MySQL ne sont pas livrés. Le script génère des secrets locaux pour la nouvelle installation. La publication GitHub ne déploie pas de serveur et ne transfère ni la base de données locale ni les secrets.

[Contrôles de publication et réserve historique](medialink/docs/PUBLICATION_GITHUB.md).

## 1. Démarrer le projet

### Prérequis

- Docker Desktop démarré, avec les conteneurs Linux et Docker Compose.
- PowerShell pour les commandes Windows et le script de livraison.
- Internet pour la construction initiale, les imports et les images externes.
- Node.js 24 pour les utilitaires de sauvegarde, contrôle d’images et vérification navigateur uniquement.
- Chrome pour les vérifications navigateur automatisées uniquement.

**PHP, Composer et MySQL sont fournis par Docker.** Aucun serveur Node ni `npm install` n’est nécessaire pour utiliser le site.

### Installation existante — port 8088

Depuis la racine du projet :

```powershell
cd medialink
docker compose --env-file .env.local up -d
docker compose --env-file .env.local exec -T app php bin/console doctrine:migrations:migrate --no-interaction
```

Si le terminal est déjà dans `medialink/`, ne pas refaire `cd medialink`.

**La base actuelle est déjà alimentée. Ne pas recharger les fixtures ni supprimer les volumes.** Les migrations font évoluer le schéma sans réinitialiser le jeu de données.

| Page | Adresse |
|---|---|
| Accueil | [localhost:8088](http://localhost:8088/) |
| Catalogue public | [localhost:8088/catalogue](http://localhost:8088/catalogue) |
| Connexion | [localhost:8088/connexion](http://localhost:8088/connexion) |
| Administration | [localhost:8088/admin](http://localhost:8088/admin) |
| Espace adhérent | [localhost:8088/mon-espace](http://localhost:8088/mon-espace) |
| Import ISBN | [localhost:8088/gestion/import-isbn](http://localhost:8088/gestion/import-isbn) |
| Statistiques | [localhost:8088/gestion/statistiques](http://localhost:8088/gestion/statistiques) |

Les pages professionnelles nécessitent une connexion avec les droits correspondants.

### Arrêt et reprise

Les commandes ci-dessous et, sauf indication contraire, toutes les commandes suivantes se lancent depuis **`medialink/`** :

```powershell
# État des services.
docker compose --env-file .env.local ps
# Arrêter sans supprimer les données.
docker compose --env-file .env.local stop
# Reprendre.
docker compose --env-file .env.local up -d
# Lire les journaux.
docker compose --env-file .env.local logs --tail 50 app database expirations
```

## 2. Comptes et mots de passe

| Profil | Identifiant | Accès principal |
|---|---|---|
| Administrateur | `admin@medialink.test` | Gestion complète, utilisateurs, rôles, sites et formules |
| Bibliothécaire | `bibliothecaire@medialink.test` | Catalogue, adhérents, abonnements et circulation |
| Adhérent | `adherent@medialink.test` | Espace personnel, emprunts et réservations |

Les trois comptes de l’installation actuelle sont actifs. Leur mot de passe commun a été vérifié par comparaison avec les hachages MySQL le 2 décembre 2026.

Le secret initial est la valeur **`DEMO_PASSWORD` dans `.env.local`**. Pour afficher uniquement cette valeur :

```powershell
(Select-String -LiteralPath .env.local -Pattern '^DEMO_PASSWORD=').Line -replace '^DEMO_PASSWORD=', ''
```

Pour une installation autonome, utiliser son fichier distinct :

```powershell
(Select-String -LiteralPath .env.livraison.local -Pattern '^DEMO_PASSWORD=').Line -replace '^DEMO_PASSWORD=', ''
```

Le mot de passe local n’est pas recopié dans ce README destiné au dépôt. Les fichiers de secrets sont exclus de Git.

Ces adresses et identités sont fictives. Les comptes sont créés par les fixtures ; une base vide ne les contient pas. **Modifier `DEMO_PASSWORD` ne change pas les mots de passe déjà hachés en base.** Un changement effectué depuis l’interface peut donc rendre le mot de passe d’un compte différent de la valeur initiale du fichier.

Le mot de passe du site et les mots de passe MySQL sont des secrets distincts. Après cinq échecs de connexion, patienter 15 minutes avant de réessayer.

## 3. Nouvelle installation isolée

Ce parcours crée un projet Docker distinct, **`medialink-livraison`**, avec ses propres volumes, par défaut sur **8089**. Il ne remplace pas la base du port 8088.

```powershell
.\lancer-livraison.ps1 -Demonstration
```

Le script :

1. Génère des secrets dans `.env.livraison.local` si le fichier n’existe pas.
2. Construit l’image et démarre les services.
3. Applique les migrations et installe les ressources nécessaires.
4. Charge volontairement les fixtures seulement si la base est vide.
5. Rend l’application accessible sur [localhost:8089](http://localhost:8089/).

La démonstration neuve comprend 300 œuvres bibliographiques, 300 éditions, 800 exemplaires, des comptes et abonnements fictifs, et 500 prêts de démonstration.

Sans données de démonstration ni comptes :

```powershell
.\lancer-livraison.ps1
```

Pour choisir un autre port :

```powershell
.\lancer-livraison.ps1 -Port 8090 -Demonstration
```

Pour une mise à jour, relancer sans `-Demonstration`, avec le même projet et le port souhaité. Ne pas remplacer les secrets d’une base déjà initialisée.

Pour gérer cette installation, ajouter son fichier Compose et son nom de projet :

```powershell
docker compose --env-file .env.livraison.local -f compose.livraison.yaml -p medialink-livraison ps
docker compose --env-file .env.livraison.local -f compose.livraison.yaml -p medialink-livraison logs --tail 50 app
```

L’installation autonome embarque le code dans son image : une modification du code exige une reconstruction, assurée par le script. L’installation de développement monte directement les fichiers Windows dans le conteneur.

## 4. Données réelles et connexion MySQL

### Références réelles, activité de démonstration

Les titres, auteurs, ISBN et références d’édition importés correspondent à des publications référencées dans **Open Library** ou à des éditions DVD décrites par la **Bibliothèque nationale de France**.

Les exemplaires physiques, comptes d’adhérents, abonnements, prêts, réservations et paiements forment un **scénario de démonstration**. Ils sont enregistrés en base, mais ne constituent pas la preuve d’une activité historique réelle de médiathèque.

La provenance d’une édition se consulte depuis sa fiche, via **« Source bibliographique → Consulter la notice originale »**. Les informations inconnues ne sont pas inventées. La déduplication technique ne remplace pas une expertise bibliographique exhaustive, notamment pour rapprocher les traductions entre catalogues externes.

### Comment les interfaces utilisent la base

Les entités Doctrine et les requêtes DBAL lisent et modifient MySQL. Les tableaux de relations, historiques et compteurs des fiches utilisent les enregistrements existants : ce ne sont pas des valeurs de maquette dans Twig.

- Une modification validée dans un formulaire autorisé est persistée en base.
- Un prêt ou une réservation actualise les enregistrements et disponibilités après les contrôles métier.
- Les dernières acquisitions de l’accueil utilisent les dates d’acquisition enregistrées.
- Les documents populaires sont classés depuis les emprunts enregistrés.
- Les URL et provenances des couvertures sont enregistrées dans les éditions. Les fichiers externes restent sur leurs hébergeurs ; les couvertures téléversées sont conservées dans le volume applicatif persistant.

### État constaté après l’import authentique

Ces chiffres sont un état de la démonstration, pas des limites de capacité du logiciel :

| Indicateur | Catalogue public actif | Total avec historique conservé |
|---|---:|---:|
| Œuvres | 300 | 600 |
| Livres publics | 200 | — |
| BD publiques | 60 | — |
| DVD publics | 40 | — |
| Éditions | 300 | 700 |
| Exemplaires | 900 | 1 700 |
| Anciennes œuvres synthétiques archivées | 0 dans le catalogue public | 300 |
| Emprunts | Classement calculé en base | 505 : 500 antérieurs + 5 prêts retournés ajoutés |
| Réservations préservées lors de l’import | — | 2 |

L’installation neuve contient 800 exemplaires et 500 prêts ; l’installation active conserve aussi l’ancien stock et ses historiques. Les statistiques de gestion peuvent inclure des données archivées, contrairement au catalogue public actif.

### Consulter directement MySQL

Le service `database` héberge **MySQL 8.4**, avec la base **`mediatheque_db`**. L’application se connecte à `database:3306` sur le réseau Docker. Le port MySQL n’est pas publié sur Windows dans la configuration actuelle.

Pour consulter les données avec la connexion Doctrine déjà configurée :

```powershell
docker compose --env-file .env.local exec -T app php bin/console dbal:run-sql "SELECT DATABASE() AS base_utilisee, VERSION() AS version_mysql"
docker compose --env-file .env.local exec -T app php bin/console dbal:run-sql "SHOW TABLES"
docker compose --env-file .env.local exec -T app php bin/console dbal:run-sql "SELECT type_document,COUNT(*) AS total FROM oeuvre WHERE archivee=0 GROUP BY type_document"
docker compose --env-file .env.local exec -T app php bin/console dbal:run-sql "SELECT o.titre,e.isbn,e.editeur,e.source_url FROM oeuvre o JOIN edition e ON e.oeuvre_id=o.id WHERE o.archivee=0 ORDER BY o.id LIMIT 10"
```

Ces exemples ne font que lire. `dbal:run-sql` permet également d’écrire : ne pas l’utiliser pour contourner les contrôles de circulation.

## 5. Fonctionnalités et permissions

| Fonction | Visiteur | Adhérent | Bibliothécaire | Administrateur |
|---|:---:|:---:|:---:|:---:|
| Catalogue public et recherche | Oui | Oui | Oui | Oui |
| Espace et opérations personnels | Non | Oui | Si rôle adhérent | Si rôle adhérent |
| Fiches bibliographiques de gestion | Non | Non | Oui | Oui |
| Adhérents, abonnements et circulation | Non | Non | Oui | Oui |
| Import ISBN et statistiques | Non | Non | Oui | Oui |
| Comptes du personnel et rôles | Non | Non | Non | Oui |
| Médiathèques et formules | Non | Non | Non | Oui |

L’administrateur hérite des droits bibliothécaire, mais pas automatiquement du rôle adhérent. Les autorisations sont contrôlées côté serveur.

Le catalogue propose recherche par titre, contributeur ou ISBN, filtres par type, site, disponibilité, langue et contributeur, tris, pagination et affichage grille/liste.

L’espace adhérent propose six onglets : emprunts, réservations, historique, pénalités, abonnement et profil. L’adhérent peut modifier ses coordonnées autorisées et son mot de passe. Changer un identifiant d’URL n’autorise pas l’accès au compte d’une autre personne.

## 6. Catalogue et fiches professionnelles

Après connexion, ouvrir **Administration → Catalogue**. Les fiches personnalisées conservent la sidebar MediaLink et affichent les relations MySQL :

| Fiche | Contenu |
|---|---|
| Œuvre | Couverture, titre, contributeurs, statut, description connue, compteurs, éditions, exemplaires, contributions et circulation |
| Édition | Couverture, œuvre cliquable, contributeurs concernés, ISBN éventuel, éditeur, langue, année, source et exemplaires |
| Exemplaire | Document, édition, code-barres, site, acquisition connue, état, disponibilité, remplacement, emprunts et transferts |
| Contributeur | Nom, rôles, œuvres et couvertures associées ; aucune biographie ou photographie inventée |

### Parcours de création

1. Créer ou sélectionner une œuvre.
2. Utiliser **« Associer un contributeur »** depuis sa fiche pour enregistrer une personne et son rôle.
3. Utiliser **« Ajouter une édition »** : l’œuvre est présélectionnée.
4. Depuis l’édition, choisir **« Ajouter un exemplaire »** : l’édition est présélectionnée.
5. Choisir la médiathèque et renseigner le code-barres ainsi que les informations nécessaires. Répéter pour les autres exemplaires.

L’import ISBN peut préparer les références bibliographiques avant la création des exemplaires. L’import ISBN à l’unité ne crée pas automatiquement de stock physique.

Une édition existante ne change pas librement d’œuvre. Un exemplaire ne change pas librement d’édition ou de localisation ; les déplacements passent par les transferts. Les statuts de circulation sont gérés par les opérations métier.

Archiver conserve les historiques. L’œuvre disparaît du catalogue public ; les anciennes fiches restent consultables par les personnes autorisées liées à leur historique et par le personnel habilité.

### Listes, filtres et couverture d’une édition

Les cinq listes professionnelles proposent des colonnes adaptées, des liens courts, une recherche combinable aux filtres serveur, le tri et la pagination. Le bouton Filtres ouvre les critères MySQL ; les filtres actifs sont visibles et réinitialisables. Les œuvres disposent aussi d’une vue grille et de compteurs du fonds complet, archives comprises.

Depuis une édition, ouvrir Modifier et choisir le mode de couverture : **Conserver**, **Téléverser**, **URL HTTPS** ou **Open Library par ISBN**. Le téléversement accepte JPG/JPEG, PNG et WEBP jusqu’à **5 Mo**, avec aperçu local. Le bouton Open Library prépare une prévisualisation ; l’enregistrement applique le choix. Sans nouvelle image, la couverture actuelle est conservée.

Les images locales sont validées côté serveur, nommées par empreinte de contenu et stockées dans **/app/var/covers**, au sein du volume Docker persistant **app_var**. Une même image binaire n’est pas dupliquée. Elles sont servies par une route Symfony en lecture seule, avec type MIME contrôlé et nosniff ; aucun fichier téléversé n’est exécuté. Les anciennes images ne sont pas supprimées automatiquement.

Le serveur PHP local utilise docker/router.php pour transmettre à Symfony les routes dynamiques d’images. La configuration PHP accepte les requêtes nécessaires et l’application impose la limite de 5 Mo. Le volume reste le même après redémarrage ou recréation du conteneur. **Une sauvegarde SQL seule ne contient pas les images locales** : sauvegarder aussi le dossier covers du volume applicatif.

[Rapport de refonte, tests et fichiers modifiés](medialink/docs/REFONTE_CATALOGUE_FINALE.md).

### Interface professionnelle modernisée

Les tableaux utilisent des lignes compactes et des actions par icônes : œil pour consulter, crayon pour modifier, archive lorsque disponible. Un texte coupé dans une liste reste complet dans la fiche ; le survol ou le focus affiche aussi sa valeur intégrale. Les actions secondaires de circulation sont accessibles par les trois points, dans un dialogue conservant les confirmations et les contrôles serveur.

Les messages réels apparaissent sous la topbar à droite : les succès disparaissent après cinq secondes, les erreurs restent visibles jusqu’à fermeture. Les formulaires affichent leur chargement et bloquent les doubles soumissions. Les longues listes de relations proposent une recherche, sans changer les données MySQL. Les tableaux peuvent défiler dans leur propre zone sur petit écran.

[Rapport de modernisation, fichiers modifiés et vérifications](medialink/docs/MODERNISATION_UI_UX.md).

### Collections de chaque médiathèque

Les boutons « Consulter les collections » de l’accueil appliquent automatiquement le site dans le catalogue public. Une œuvre doit posséder au moins un exemplaire dans ce site pour apparaître ; ses disponibilités sont calculées uniquement sur ses exemplaires locaux DISPONIBLE et BON. Les compteurs de l’accueil comptent les œuvres distinctes, sans multiplier une œuvre par ses exemplaires.

Recherche, filtres, tri, pagination et réinitialisation des critères conservent le site. Choisir « Tous les sites » permet de revenir au réseau entier. Après réception d’un transfert, les collections et disponibilités sont recalculées depuis MySQL au prochain affichage.

[Audit, scénarios exclusifs et résultats des tests](medialink/docs/COLLECTIONS_PAR_MEDIATHEQUE.md).

## 7. Circulation et règles métier

### Abonnements

Les formules initiales, administrables, sont :

| Formule | Prêts simultanés maximum | Durée du prêt |
|---|---:|---:|
| Standard | 3 | 14 jours |
| Premium | 5 | 21 jours |
| Famille | 8 | 30 jours |

Un emprunteur doit avoir un compte actif, le rôle adhérent et un abonnement valide. Les périodes d’abonnement ne peuvent pas se chevaucher. Un renouvellement crée une nouvelle période sans réécrire l’ancien contrat.

### Emprunter et retourner

Dans **Circulation → Emprunts et retours → Nouvelle opération**, sélectionner l’adhérent et l’exemplaire. Le serveur revérifie le quota, l’abonnement, les réservations prioritaires, la disponibilité et l’état physique, puis calcule l’échéance.

Dans **Retours**, rechercher le code-barres :

- **Bon état** : le document est libéré ou attribué à une réservation en attente.
- **Abîmé** : saisir un montant positif et une justification de 5 à 1 000 caractères ; l’exemplaire devient indisponible.
- **Perdu** : le prêt est clôturé comme perdu ; un remplacement est facturé si son prix est renseigné.

Le retard est calculé en jours calendaires dans le fuseau métier **Africa/Casablanca**, à **2 MAD/jour** par défaut. Les paiements enregistrent un règlement effectué auprès du personnel ; il n’y a pas de paiement bancaire en ligne.

### Réserver, prolonger et transférer

- Une réservation porte sur l’œuvre, sans garantie d’une édition précise, avec choix du site de retrait.
- L’attribution suit l’ordre FIFO : date de réservation, puis identifiant en cas d’égalité.
- Un transfert est créé si le document se trouve sur l’autre site.
- Le retrait dure **48 heures réelles à compter de la disponibilité sur le site de retrait**, pas pendant le transport.
- Une prolongation au maximum est possible avant échéance, sous conditions. Elle est refusée si un autre adhérent attend l’œuvre.
- Un transfert passe par demande, envoi et réception ; la localisation change à réception. Le document n’est pas prêtable pendant le transport.
- Les retours et retraits de réservations déjà acceptées restent possibles après archivage. Les nouvelles réservations sur une œuvre archivée sont refusées.

Le service Docker `expirations` traite les réservations chaque minute. Exécution manuelle :

```powershell
docker compose --env-file .env.local exec -T app php bin/console app:reservations:expirer
```

Les écritures sensibles utilisent des transactions et verrous MySQL. Des contraintes empêchent notamment plusieurs prêts actifs sur un même exemplaire ou des réservations actives en doublon.

## 8. Import bibliographique

### Import ISBN dans l’interface

Ouvrir [Gestion → Import ISBN](http://localhost:8088/gestion/import-isbn), saisir un ISBN, relire la prévisualisation, corriger ou compléter les informations connues, puis confirmer.

Le mode lot accepte jusqu’à **20 ISBN**, en texte ou CSV, avec une limite de **64 Ko**. Les ISBN sont contrôlés ; un ISBN-10 valide est converti en ISBN-13. Les doublons sont signalés sans écrasement automatique d’une édition existante.

### Sources et images

- [Open Library](https://openlibrary.org/developers/api) : livres, BD, références d’édition, auteurs et couvertures.
- [BnF SRU](https://api.bnf.fr/api-sru-catalogue-general) : éditions DVD, éditeurs, dates, langues, durée/support et identifiants commerciaux disponibles.
- [Wikimedia Commons](https://commons.wikimedia.org/) : affiches identifiées, avec page source, auteur et licence conservés.

Les références sont dans [le manifeste JSON](medialink/resources/catalogue/catalogue.json). Les images restent sur les hébergeurs autorisés et ne sont pas ajoutées au dépôt. Le secours MediaLink est utilisé lorsqu’une image utilisable n’a pas été établie.

**Bilan : 282 couvertures validées sur 300 éditions publiques, soit 94 %.** Les 200 livres et 60 BD ont une image validée ; 22 DVD sur 40 ont une affiche validée. L’objectif de 95 % n’est pas atteint. Le [rapport du catalogue](medialink/docs/CATALOGUE_AUTHENTIQUE.md) identifie les 18 DVD restants et les limites. Un contrôle HTTP ne remplace pas la vérification de la correspondance de l’image avec le document.

### Importer le manifeste en ligne de commande

`app:catalogue:import-real` contrôle les notices, ISBN, doublons, contributeurs, éditions et images, puis produit un rapport.

```powershell
# 1. Sauvegarde SQL réelle et empreinte SHA-256.
node scripts/backup-catalogue.mjs

# 2. Facultatif : précontrôle des images sous Windows et transfert du cache.
node scripts/verify-catalogue-covers.mjs resources/catalogue/catalogue.json
node scripts/sync-catalogue-cache.mjs

# 3. Examiner le plan, sans modification SQL.
docker compose --env-file .env.local exec -T app php bin/console app:catalogue:import-real --dry-run --archive-synthetic

# 4. Remplacer backup-DATE.sql par le nom réellement produit à l’étape 1.
docker compose --env-file .env.local exec -T app php bin/console app:catalogue:import-real --archive-synthetic --backup var/catalogue/backup-DATE.sql
```

`backup-DATE.sql` est un exemple de nom. L’import exige une sauvegarde récente avec son fichier `.sha256` correspondant.

| Option | Usage |
|---|---|
| `--dry-run` | Contrôler et produire le plan sans écriture SQL |
| `--source CHEMIN` | Utiliser un autre manifeste bibliographique vérifié |
| `--archive-synthetic` | Archiver uniquement les anciennes fixtures reconnues par leurs marqueurs |
| `--backup CHEMIN` | Fournir la sauvegarde SQL et son empreinte |
| `--refresh-covers` | Revérifier les images par le réseau plutôt que réutiliser le cache |
| `--demo-loans` | Ajouter volontairement au plus cinq prêts retournés sur les nouveaux exemplaires ; aucun ajout sans nouvelles créations |

L’import initial a créé 300 œuvres, 300 éditions et 900 exemplaires, puis archivé les 300 œuvres synthétiques. Une relance réelle a reconnu les 300 éditions et n’a rien recréé. Les anciennes éditions et exemplaires restent attachés à leurs historiques ; les titres empruntés n’ont pas été remplacés par ceux d’autres documents.

Les rapports JSON sont produits dans **`/app/var/catalogue/`**, dans le conteneur. Les utilitaires de sauvegarde et de cache ci-dessus ciblent l’environnement de développement du port 8088. Pour une autre installation, adapter les arguments Compose et le transfert des fichiers.

## 9. Architecture et modèle

### Technologies

| Couche | Technologies |
|---|---|
| Serveur | Symfony 7.4, PHP 8.5 dans l’image Docker |
| Persistance | MySQL 8.4, Doctrine ORM/DBAL et Doctrine Migrations |
| Interfaces | Twig, Bootstrap 5, JavaScript natif et EasyAdmin |
| Présentation | Inter, Lucide et Chart.js ; anthracite `#2B2F36`, orange `#F58220` |
| Tests | PHPUnit, Symfony BrowserKit et bases MySQL |
| Exécution | Trois services Compose : `app`, `database`, `expirations` |

### Œuvre, édition et exemplaire : trois objets distincts

L’**œuvre** décrit le contenu intellectuel. L’**édition** décrit une publication : ISBN éventuel, éditeur, langue, année et couverture. L’**exemplaire** décrit une copie physique : code-barres, site, état et disponibilité.

Une œuvre peut avoir plusieurs éditions, une édition plusieurs exemplaires. Un prêt porte sur un exemplaire précis ; une réservation porte sur l’œuvre. Cette séparation permet de suivre les différentes publications et les copies réparties sur les deux sites sans perdre leurs historiques.

### Les treize entités

| Entité | Responsabilité |
|---|---|
| `Oeuvre` | Titre, description disponible, type et archivage |
| `Edition` | Publication, ISBN, éditeur, langue, année, couverture et provenance |
| `Exemplaire` | Copie physique, code-barres, médiathèque, acquisition, état, statut et remplacement |
| `Contributeur` | Personne participant à une œuvre ou édition |
| `Contribution` | Personne, rôle, œuvre et éventuelle édition concernée |
| `Mediatheque` | Site du réseau |
| `Utilisateur` | Compte, email, rôles, activation et mot de passe haché |
| `FormuleAbonnement` | Quota et durée de prêt |
| `Abonnement` | Adhérent, formule et période de validité |
| `Emprunt` | Exemplaire, adhérent, dates, statut et prolongations |
| `Reservation` | Œuvre, demandeur, retrait, attribution et expiration |
| `Transfert` | Déplacement d’un exemplaire entre deux sites |
| `Penalite` | Motif, montant, justification et paiement associés à un emprunt |

### Organisation des fichiers

```text
MediaLink/
├── README.md
└── medialink/
    ├── src/Entity/            Entités Doctrine
    ├── src/Repository/        Lectures MySQL : catalogue, fiches, statistiques et espace personnel
    ├── src/Service/           Règles métier et intégrations
    ├── src/Controller/        Routes publiques, personnelles et professionnelles
    ├── src/Command/           Commandes d’import et d’expiration
    ├── src/DataFixtures/      Bibliographie authentique et scénario métier de démonstration
    ├── templates/            Interfaces Twig et composants réutilisables
    ├── public/               CSS, JavaScript, polices et ressources locales
    ├── resources/catalogue/  Manifeste bibliographique et bilan de sélection
    ├── migrations/           Évolutions du schéma MySQL
    ├── tests/                Tests unitaires, fonctionnels, métier et de concurrence
    ├── scripts/              Sauvegarde, contrôles et vérifications navigateur
    ├── docker/               Démarrage, expiration et préparation de la base de test
    ├── docs/                 Guides, décisions, validation et livrables
    └── var/                  Cache, logs, rapports et captures, hors Git
```

### Sécurité

Authentification par email, mots de passe hachés, CSRF, déconnexion POST, limitation des tentatives et contrôle des rôles et de la propriété des données. Les requêtes métier sont paramétrées et transactionnelles. Les suppressions destructives de gestion sont désactivées au profit de l’archivage ou de la désactivation.

## 10. Configuration et sauvegarde

### Variables

Les secrets de développement sont dans `.env.local`, ceux de la livraison dans `.env.livraison.local`. `.env.example` décrit les variables mais ne fournit pas de secrets utilisables.

| Variable | Rôle |
|---|---|
| `APP_ENV` | Environnement Symfony |
| `APP_SECRET` | Secret applicatif |
| `MYSQL_PASSWORD` | Secret de l’utilisateur applicatif MySQL |
| `MYSQL_ROOT_PASSWORD` | Secret d’administration MySQL |
| `DATABASE_URL` | Connexion Doctrine, fournie par Compose dans le conteneur |
| `DEMO_PASSWORD` | Secret initial des comptes de démonstration |
| `TARIF_RETARD_CENTIMES` | Retard quotidien en centimes de MAD ; 200 par défaut |
| `HTTP_PORT` | Port de la livraison autonome ; 8089 par défaut |

Ne pas publier les fichiers de secrets. MySQL conserve les mots de passe utilisateurs sous forme de hachages dans la table applicative ; ils ne sont pas lisibles en clair depuis cette table.

### Sauvegarder

```powershell
node scripts/backup-catalogue.mjs
```

Ce script utilise `mysqldump`, écrit la sauvegarde SQL dans `var/catalogue/`, calcule son SHA-256 et copie le fichier ainsi que son empreinte dans le volume applicatif. Les sauvegardes restent hors Git.

**Le volume `/app/var` est distinct du `var/` Windows.** Pour récupérer un rapport, remplacer le nom de fichier dans l’exemple :

```powershell
docker compose --env-file .env.local cp app:/app/var/catalogue/NOM-DU-RAPPORT.json var/catalogue/NOM-DU-RAPPORT.json
```

MySQL conserve ses données dans le volume `database_data` du projet Compose. **Ne pas utiliser `down -v` pour une mise à jour.** Un problème de cache ne justifie pas de supprimer la base.

Une restauration peut remplacer des données : elle doit être décidée et préparée explicitement, idéalement vérifiée d’abord sur une base isolée. Ni le lancement normal ni l’import ne restaurent ou ne purgent automatiquement la base.

## 11. Tests et validation

### Dernier résultat réellement exécuté

**91 tests, 3 478 assertions réussies**, après vérification des collections et disponibilités par médiathèque. Les **17 contrôles Chrome** du parcours public Centre/Nord ont réussi : boutons de l’accueil, filtres, recherche, tri, pagination et réinitialisation. Les contrôles Twig, du conteneur et du mapping Doctrine ont réussi. Les deux rôles, les filtres, les formulaires, les actions, les notifications réelles et les vues mobiles ont été vérifiés dans Chrome.

Les tests couvrent notamment quotas, prêts concurrents, FIFO, transferts, délais, pénalités, permissions, données personnelles, import sans doublons, sauvegarde obligatoire, conservation des historiques et relations préremplies.

Une nouvelle base isolée a également validé les fixtures authentiques : 300 œuvres, 300 éditions, 800 exemplaires et 500 prêts. La base de présentation existante n’a pas été rechargée.

### Préparer la base de test

Les tests utilisent **`mediatheque_db_test`**, distincte de la base applicative `mediatheque_db`. Lors de sa première préparation uniquement :

```powershell
Get-Content docker/creer-base-test.sql | docker compose --env-file .env.local exec -T database sh -c 'MYSQL_PWD=$MYSQL_ROOT_PASSWORD mysql -uroot'
docker compose --env-file .env.local exec -T -e APP_ENV=test app php bin/console doctrine:migrations:migrate --no-interaction
```

**Seulement si la base de test est vide**, charger son scénario initial :

```powershell
docker compose --env-file .env.local exec -T -e APP_ENV=test app php bin/console doctrine:fixtures:load --append --no-interaction
```

### Relancer les tests sans recharger les fixtures

```powershell
docker compose --env-file .env.local exec -T -e APP_ENV=test app php bin/console doctrine:migrations:migrate --no-interaction
docker compose --env-file .env.local exec -T -e APP_ENV=test -e APP_DEBUG=0 app php bin/console cache:clear
docker compose --env-file .env.local exec -T -e APP_ENV=test -e APP_DEBUG=0 app php vendor/bin/phpunit
```

Contrôles complémentaires :

```powershell
docker compose --env-file .env.local exec -T app php bin/console doctrine:schema:validate
docker compose --env-file .env.local exec -T app php bin/console lint:twig templates
docker compose --env-file .env.local exec -T app php bin/console lint:container
docker compose --env-file .env.local exec -T app composer audit
```

Les scripts `verifier-catalogue-authentique.mjs` et `verifier-fiches-bibliographiques.mjs` attendent un Chrome lancé avec un profil de vérification et le débogage local sur 9223. Les captures sont enregistrées dans `var/captures/`. Les contrôles d’images dépendent du réseau ; les tests automatisés ne constituent pas une certification d’accessibilité.

## 12. Dépannage

| Problème | Vérification ou solution |
|---|---|
| Le site ne répond pas | Démarrer Docker Desktop, lancer `up -d`, consulter `ps` et les logs |
| « env file not found » | Se placer dans `medialink/` ; pour une installation neuve sans secrets locaux, utiliser le script de livraison |
| Port occupé | Identifier le programme qui l’utilise ; choisir un autre port pour une nouvelle livraison avec `-Port` |
| Connexion MySQL refusée | Vérifier la santé de `database`, le bon projet Compose et ses secrets ; ne pas modifier au hasard le secret d’un volume initialisé |
| Mot de passe du site refusé | Vérifier le bon environnement ; changer la variable ne modifie pas le hachage existant. Après cinq échecs, patienter 15 minutes |
| Prêt refusé | Contrôler abonnement, dates, quota, état, disponibilité et réservation prioritaire ; un abonnement de démonstration peut avoir expiré |
| Couverture absente ou lente | Vérifier Internet et la source ; les fournisseurs peuvent ralentir ou répondre HTTP 429. Le secours local ne rend pas la référence fictive |
| Import sans créations | Lire le rapport : les références déjà présentes sont reconnues comme doublons |
| Rapport absent du dossier Windows | `/app/var` est un volume séparé ; utiliser `docker compose cp` |
| Migration manquante | Exécuter `doctrine:migrations:migrate` dans le bon environnement, sans recréer la base |
| Modification invisible en livraison | Reconstruire l’image avec le script ; vérifier le cache de l’environnement concerné |
| Totaux différents entre catalogue et statistiques | Comparer les périmètres : œuvres actives, stock total et historiques archivés |

## 13. Limites

- Le serveur PHP intégré et les ports liés à localhost servent à une présentation locale.
- Un hébergement Internet nécessite serveur adapté, HTTPS, sauvegardes, supervision et configuration des droits de base.
- Les activités et identités d’adhérents sont fictives ; les références bibliographiques sont sourcées.
- Le taux de couvertures validées reste de 94 %, avec 18 DVD à compléter.
- Les résumés, genres, biographies et années de sortie de film absents des sources ne sont pas inventés. Une année de publication de DVD n’est pas forcément l’année de sortie du film.
- Les API et images externes peuvent devenir indisponibles ; conserver les attributions et conditions d’utilisation.
- La sérialisation des écritures métier convient au réseau de deux sites ; une montée en charge demanderait une nouvelle analyse de concurrence.
- La présence de ce README n’implique ni publication GitHub ni déploiement Internet.

## 14. Documentation

| Document | Contenu |
|---|---|
| [Installation](medialink/INSTALL.md) | Exploitation, Docker et préparation des tests |
| [Utilisation](medialink/docs/UTILISATION.md) | Parcours métier du personnel et des adhérents |
| [Catalogue authentique](medialink/docs/CATALOGUE_AUTHENTIQUE.md) | Sources, sauvegarde, import, chiffres et limites |
| [Manifeste JSON](medialink/resources/catalogue/catalogue.json) | Références structurées des éditions |
| [Modèle](medialink/docs/MODELE.md) | Relations des treize entités et notes de conception datées |
| [Décisions](medialink/docs/DECISIONS.md) | Journal des choix et de leurs évolutions |
| [Espace adhérent](medialink/docs/ESPACE_ADHERENT.md) | Onglets, droits et validation |
| [Statistiques et import](medialink/docs/STATISTIQUES_ET_IMPORT.md) | Formules, périmètres et limites |
| [Validation](medialink/docs/VALIDATION.md) | Vérifications des étapes précédentes |
| [Sidebar](medialink/docs/SIDEBAR_ADMIN.md) | Organisation de la navigation professionnelle |
| [Photographies](medialink/docs/PHOTOGRAPHIES.md) | Crédits des images de présentation |
| [Note conceptuelle](medialink/docs/NOTE_CONCEPTUELLE.md) | Présentation et décisions à valider personnellement |
| [Publication GitHub](medialink/docs/PUBLICATION_GITHUB.md) | Préparation de la livraison publique |

Les journaux conservent des états historiques : leurs dates permettent de les distinguer de la version courante décrite ici. Les références officielles du challenge sont dans `references/`, exclu du dépôt.
