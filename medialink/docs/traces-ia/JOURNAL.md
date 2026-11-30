# Journal de développement
## 2026-11-30
Demandes : développer MediaLink selon le challenge EMC, puis compléter les exigences front-end.
Vérifications exécutées : contenu du dossier, outils disponibles, état du moteur Docker, lecture des trois Markdown de l'archive, lecture du SQL et affichage des deux captures.
Blocage initial : références absentes, puis fournies par l'utilisatrice. Docker initialement arrêté, puis opérationnel.
Génération : squelette Symfony 7.4 avec Composer via Docker, premier commit Git, documents de conception.
Aucun test métier, rendu UI ou accès MySQL encore validé. Aucun niveau déclaré terminé.
Documentation technique consultée : https://symfony.com/doc/7.4/setup.html et référence des attributs Doctrine ORM.
### Développement réellement effectué
- Squelette vérifié : Symfony 7.4.25, PHP 8.5.13 dans le conteneur Composer.
- Dépendances Twig, Doctrine, Security, Forms, Validator, HttpClient et EasyAdmin installées.
- Erreur cache sur partage Windows corrigée en utilisant un volume Linux ; scripts Composer réussis.
- Treize entités initiales chargées ; validation des mappings réussie avant ajout des colonnes générées. Cette modification doit être revalidée.
- Accueil, catalogue et fiches écrits avec requêtes DBAL paramétrées ; six templates Twig validés syntaxiquement.
- Bootstrap 5.3.8 et Lucide 0.468.0 téléchargés dans public/vendor ; aucun CDN requis au lancement.
- Fixtures écrites ; elles ne sont pas encore annoncées comme chargées.
- Tests PHPUnit ajoutés, non encore exécutés.
- Docker : erreur initiale liée à l'installation séparée d'OPcache sur PHP 8.5 ; Dockerfile corrigé suivant la documentation officielle PHP.
- Plusieurs erreurs de commandes PowerShell ont été corrigées : syntaxe du générateur initial, longueur maximale d'une commande Windows et chemin du fichier local.
- Les secrets locaux ont été générés sans affichage et sont exclus de Git.
- Aucune validation humaine, publication GitHub ou vérification visuelle n'est inventée.
### Résultats vérifiés de cette étape
- Migration Doctrine Version20261130181748 appliquée sur les bases principale et test vides ; 43 requêtes chacune.
- Fixtures chargées sur les deux bases sans purge. Comptages réels : 300 œuvres, 400 éditions, 800 exemplaires, 205 utilisateurs, 500 emprunts.
- Schéma Doctrine/MySQL synchronisé après ajout des colonnes générées.
- PHPUnit exécuté deux fois, dont après correction du panneau mobile : 6 tests, 48 assertions, aucun échec.
- Catalogue, accueil, liste filtrée et fiche : réponses HTTP 200.
- Scripts Composer complets réussis après déplacement des assets EasyAdmin dans un volume Linux.
- Audit Composer : aucune vulnérabilité signalée.
- Captures Chrome aux cinq largeurs examinées ; le premier rendu mobile a conduit au remplacement des filtres par un panneau offcanvas. Contrôles CDP réussis sans débordement et sans exception JavaScript.
- Redémarrage du conteneur MySQL : comptages inchangés.
- Schéma exporté depuis la base réelle dans docs/schema.sql.
- La commande doctrine:query:sql n'existe plus dans les dépendances installées ; contrôle des comptages effectué ensuite avec le client MySQL.
- Restent non validés : authentification, back-office, espace adhérent, services métier, intégration externe et livraison finale.
## 2026-11-30 — Refonte de l'accueil
Demande : organisation académique inspirée du catalogue CERN, hero photographique unique avec titre/recherche/raccourcis superposés, sections de documents, collections, médiathèques et footer anthracite/orange.
Réalisé : template d'accueil remanié, CSS limité à la page d'accueil, blocs Twig d'extension dans le layout existant, compteurs MySQL en lecture seule. Les composants de notices ont été conservés.
Photographies Pexels téléchargées localement et sources documentées dans PHOTOGRAPHIES.md. Inter et licence stockés localement. Le premier cadrage trop vertical a été remplacé par une vue panoramique appropriée.
Contraintes respectées : aucune réinitialisation, aucun rechargement de fixtures, aucune modification d'entité ou de migration.
Vérifications : six templates Twig valides ; PHPUnit 6 tests/48 assertions ; captures Chrome desktop 1440x900 et mobile 390x844 examinées, capture complète desktop examinée ; contrôle additionnel à 768x1024.
Contrôles navigateur : fond photo chargé, quatre raccourcis, recherche/titre/sous-titre sur le hero, chevauchement 65 px, navigation fixe, menu mobile fonctionnel, aucune image cassée et aucun débordement horizontal.
Recherche du hero soumise réellement vers /catalogue?q=jardins avec résultats ; 22 liens locaux répondent correctement ; aucune exception JavaScript.
Limites explicites : les documents fictifs sans couverture conservent le remplacement local ; pas de bouton Connexion ni de lien Mon espace vers une route inexistante.