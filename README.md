# MediaLink
Sujet 4 du PFE Challenge EMC 2026 : gestion d’un réseau de médiathèques.
Application Symfony dans medialink/. Références officielles dans references/, exclues du dépôt.

## Démarrage
Installation existante, depuis medialink/ :
~~~powershell
docker compose --env-file .env.local up -d
docker compose --env-file .env.local exec -T app php bin/console doctrine:migrations:migrate --no-interaction
~~~
Ne pas recharger ses fixtures.

Nouvelle installation autonome avec secrets générés localement :
~~~powershell
cd medialink
.\lancer-livraison.ps1 -Demonstration
~~~
Application neuve sur http://localhost:8089 ; projet Docker distinct medialink-livraison.
Sans -Demonstration, la base est vide après les migrations. Le chargement volontaire est refusé si des données existent déjà.

Installation actuelle : [Accueil](http://localhost:8088/) · [Catalogue](http://localhost:8088/catalogue) · [Connexion](http://localhost:8088/connexion) · [Administration](http://localhost:8088/admin) · [Mon espace](http://localhost:8088/mon-espace).

## Fonctionnalités
- Catalogue MySQL : titre/auteur/ISBN, filtres, tri, pagination, grille/liste, fiches et disponibilité réelle.
- Connexion/déconnexion POST, trois rôles, hachage, CSRF, refus des comptes désactivés, limitation 5 échecs / 15 minutes, voter contre les accès aux données d’autrui.
- EasyAdmin personnalisé anthracite/orange : œuvres, éditions, exemplaires, contributeurs/contributions, adhérents, formules, sites et utilisateurs selon permissions ; recherche, filtres, détails et pagination.
- Prêts et retours dédiés : recherches adhérent et exemplaire, aperçu abonnement/quota/échéance, contrôles transactionnels, retours et pénalités.
- Réservations FIFO, transfert intersite, 48 heures réelles de retrait à compter de la disponibilité, annulation, expiration automatique chaque minute, prolongation unique sous conditions.
- Pertes, dégradations justifiées, retards, enregistrement de paiements sans paiement bancaire.
- Espace personnel : cartes, motifs de refus de prolongation, réservations/position, historique recherchable et paginé, total impayé et modification des coordonnées autorisées.
- Statistiques : neuf KPI réels, période, rotation, vingt œuvres les plus empruntées, cent premières jamais empruntées, graphiques Chart.js et tableaux accessibles.
- Open Library : prévisualisation modifiable par ISBN, lot texte/CSV limité à vingt entrées, rapport réel, validation, cache, limite réseau et aucun écrasement.
- Design commun Inter, anthracite et orange. Photographies réelles créditées ; couverture locale si absente.

## Comptes de démonstration
adherent@medialink.test · bibliothecaire@medialink.test · admin@medialink.test.
Mot de passe : DEMO_PASSWORD dans medialink/.env.local pour l’installation actuelle, ou .env.livraison.local pour une installation autonome. Aucun secret dans le dépôt. Ces comptes sont créés uniquement par les fixtures.

## Architecture et vérification
Symfony 7.4, Doctrine ORM/DBAL, MySQL 8.4, Twig, Bootstrap 5, JavaScript natif, Lucide, EasyAdmin et Chart.js.
Treize entités ; migrations MySQL avec contraintes et index conditionnels. Les écritures de circulation verrouillent les sites dans l’ordre, puis les ressources concernées. Cette sérialisation convient au réseau de deux sites.

[Installation et tests](medialink/INSTALL.md) · [Validation détaillée](medialink/docs/VALIDATION.md) · [Utilisation](medialink/docs/UTILISATION.md) · [Modèle](medialink/docs/MODELE.md) · [Décisions](medialink/docs/DECISIONS.md).

## Livrables et limites
La note conceptuelle est proposée à validation personnelle, en Markdown et PDF. Les traces IA distinguent les vérifications exécutées des enseignements humains à compléter.
Le déploiement fourni est local : serveur PHP intégré, ports liés à localhost. Un hébergement Internet demande un serveur adapté, HTTPS, sauvegardes et supervision.
L’API Open Library peut être indisponible et ses métadonnées incomplètes. La langue n’est pas toujours fournie et reste modifiable.
La publication GitHub publique est préparée ; aucun dépôt n’a été publié sans compte/destination identifiés.

## Finalisation de l’espace adhérent — 1er décembre 2026
Six onglets complets, carte d’abonnement, résumés MySQL, historique détaillé, transferts liés aux réservations et changement sécurisé du mot de passe.
Suite complète exécutée : **62 tests, 447 assertions réussies**.
[Parcours, sécurité et validation de l’espace adhérent](medialink/docs/ESPACE_ADHERENT.md).
## Catalogue bibliographique authentique — 2 décembre 2026

La base active contient **300 œuvres authentiques : 200 livres, 60 BD et 40 DVD**, 300 éditions publiques et 900 nouveaux exemplaires. Les 300 anciennes œuvres synthétiques sont archivées ; leurs 400 éditions, 800 exemplaires et historiques sont conservés. Aucun volume ni aucune base existante n’a été réinitialisé.

**282 couvertures ont été validées (94 %). L’objectif de 95 % n’est pas atteint** : 18 DVD utilisent encore le secours MediaLink faute d’image dont la disponibilité et les droits aient été établis. Aucun visuel IA ni image d’un autre film ne remplace une couverture manquante. Les livres et BD ont tous une couverture validée.

Sources : [Open Library](https://openlibrary.org/developers/api) pour les livres/BD, [BnF SRU](https://api.bnf.fr/api-sru-catalogue-general) pour les éditions DVD, et [Wikimedia Commons](https://commons.wikimedia.org/) pour les affiches identifiées et attribuées. Chaque édition conserve sa référence, ses métadonnées sources et la preuve de contrôle de l’image. Les images restent sur les hébergeurs autorisés et ne sont pas ajoutées au dépôt.

Depuis medialink/, application Docker démarrée :
~~~powershell
# Sauvegarde SQL avec empreinte et copie dans le volume de l’application.
node scripts/backup-catalogue.mjs
# Facultatif : précontrôles réseau depuis Windows, puis transfert du cache.
node scripts/verify-catalogue-covers.mjs resources/catalogue/catalogue.json
node scripts/sync-catalogue-cache.mjs
# Examiner le plan : aucun changement SQL.
docker compose --env-file .env.local exec -T app php bin/console app:catalogue:import-real --dry-run --archive-synthetic
# Remplacer le nom ci-dessous par la sauvegarde réellement créée.
docker compose --env-file .env.local exec -T app php bin/console app:catalogue:import-real --archive-synthetic --backup var/catalogue/backup-DATE.sql
~~~

Le manifeste est dans [catalogue.json](medialink/resources/catalogue/catalogue.json). La commande est relançable sans doublons. L’option --demo-loans est volontaire : elle crée au plus cinq prêts retournés sur les nouveaux exemplaires, uniquement lors de leur création. Ces prêts et tous les comptes sont des données métier de démonstration, sans activité historique réelle revendiquée.

[Rapport, limites et procédure détaillée](medialink/docs/CATALOGUE_AUTHENTIQUE.md). Ne pas recharger les fixtures sur la base existante. Les futures installations utilisent désormais la même bibliographie authentique.
