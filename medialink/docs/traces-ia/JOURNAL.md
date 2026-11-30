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

## 2026-11-30 — Cinq blocs de gestion demandés
Demande : finaliser connexion/sécurité, back-office, prêts/retours, FIFO/prolongations, pénalités/transferts.
Créations : authentification MySQL, user checker, voter, protections des routes/session/CSRF, tableaux EasyAdmin, interfaces de circulation, espace personnel, services transactionnels et commande périodique d'expiration.
Migration additive : justification des pénalités ; appliquée sur principale et test. Aucune purge ni recharge de fixtures.
Contrôles : schéma synchronisé, conteneur valide, templates valides et audit sans vulnérabilité signalée.
Tests réellement exécutés : 40 tests, 235 assertions ; métier, sécurité, formulaires, création de compte, horloge/changement d'heure et deux processus concurrents.
Parcours testés : connexion/déconnexion, rôles, compte désactivé, CSRF invalide, IDOR, injection de rôle, mot de passe manquant, hachage, prêt, retour, paiement, réservations, FIFO, expiration, prolongation, perte, dégradation, transport et annulation.
Erreurs corrigées pendant le développement : cache test obsolète ; assertions de redirection et de normalisation Cache-Control trop strictes ; remplacement d'un service horloge déjà initialisé ; mots de passe requis côté serveur ; redirection rapide perturbant une capture CDP.
Captures : connexions réelles des trois rôles, espaces personnels, gestion et formulaires EasyAdmin ; vérifications des débordements sur desktop/mobile. Mot de passe local utilisé sans affichage.
Les captures et résultats ont été examinés par l'agent ; aucune vérification personnelle de la candidate n'est inventée.
Hors de ce périmètre : Open Library, statistiques avancées et livraison de production.
Finition visuelle : contraste du logo EasyAdmin corrigé, tableaux de circulation défilants sur mobile ; capture après attente de la transition du menu, ouverture/fermeture du menu vérifiées. Derniers résultats conservés : 40 tests, 235 assertions. Les compteurs de la base principale ont été revérifiés sans rechargement.

## 2026-11-30 — Finalisation complète et harmonisation
Lecture du dernier prompt et des exigences officielles, examen des styles et des rendus réels. Accueil conservé, palette Inter/anthracite/orange centralisée, navbar/footer et composants partagés ; EasyAdmin harmonisé.
Ajout des écrans dédiés de prêt et retour, informations d’abonnement/quota/échéance, motifs de refus, badges, positions FIFO et dates des transferts.
Espace adhérent : auteurs/types, raisons réelles de refus de prolongation, abonnement actuellement valide, historique recherché, total impayé et formulaire de coordonnées limité à l’utilisateur.
Statistiques MySQL : neuf KPI, périodes, rotation, classements et trois Chart.js locaux avec tables lisibles.
Import Open Library : aperçu modifiable et petits lots texte/CSV, contrôle ISBN, cache et limite réseau, erreurs, doublons et transactions sans écrasement.
Exécution finale : 54 tests, 336 assertions, base MySQL distincte ; Twig 25 fichiers et conteneur valides ; Doctrine synchronisé ; Composer audit sans avis de vulnérabilité.
Chrome : dix-neuf pages aux cinq résolutions demandées, pas de débordement, aucune exception JavaScript ; trois graphiques initialisés. Captures inspectées notamment sur connexion, adhérent, administration, statistiques et import.
Appel réel Open Library : ISBN 9780140328721, Fantastic Mr. Fox affiché en prévisualisation. Aucun import dans la base principale.
Installation Docker isolée medialink-validation : volumes neufs, deux migrations depuis zéro, fixtures volontaires, trois services sains ; reconstruction sans recharge réussie, refus des fixtures sur base alimentée vérifié.
Base principale toujours 300 œuvres / 400 éditions / 800 exemplaires / 205 utilisateurs / 500 emprunts. Aucune purge ni suppression de volume.
PDF conceptuel d’une page proposé à validation. Guides et matrice de validation actualisés. Scan des secrets locaux dans les fichiers publiables et l’historique : aucune correspondance ; zéro référence officielle versionnée ; schéma SQL sans INSERT.
La motivation et trois enseignements personnels restent à compléter humainement. GitHub préparé mais non publié ; serveur local de démonstration, pas d’hébergement Internet revendiqué.
Compléments finaux : audit npm des versions livrées Bootstrap 5.3.8, Chart.js 4.5.1 et Lucide 0.468.0 : zéro vulnérabilité signalée. Reconstruction finale de livraison réussie, sans fixtures. Correction du traitement des messages de progression Docker sous Windows PowerShell lors de la redirection du journal.
Commits réels : ea606d0 (fonctionnalités et interfaces), 99bc6fe (installation isolée). Documents et archive des traces dans le commit documentaire suivant.
## 2026-12-01 — Finalisation de l’espace adhérent
Demande conservée dans prompt-espace-adherent.txt. Comparaison avec l’existant, la capture Brooklyn et l’identité MediaLink.
Ajouts : six onglets, résumé personnel, carte d’abonnement actif/expiré/futur, quotas, auteur et transfert des réservations, historique détaillé et recherche auteur, totaux réglés/non réglés.
Profil : coordonnées autorisées et changement sécurisé du mot de passe, ancien vérifié, confirmation, CSRF, hachage, renouvellement de session et limite cinq tentatives / quinze minutes.
Conditions de prolongation centralisées dans le service existant pour le bouton et la commande transactionnelle.
Tests : huit nouveaux parcours sur enregistrements temporaires de la base de test ; suite globale exécutée avec 62 tests et 447 assertions, aucun échec. Ancienne suite de 54 tests également passée avant les ajouts.
Corrections lors de la vérification : import KernelBrowser du test ; suppression d’un alias oeuvre_id dupliqué dans la lecture des réservations ; maintien de l’onglet actif visible au redimensionnement.
Chrome : six pages aux cinq résolutions, grille 3/2/1, absence de sidebar EasyAdmin et de débordement, aucune exception JavaScript, connexion et déconnexion réelles ; onglet actif visible vérifié. Captures inspectées pour emprunts, abonnement et profil.
Twig : 32 templates valides. Conteneur validé. Compteurs principaux relus : 300 œuvres, 800 exemplaires, 205 utilisateurs, 500 emprunts.
Aucune migration, aucune recharge de fixtures, aucune suppression de volume ni modification du mot de passe principal. Les tests de mots de passe utilisent des comptes temporaires uniquement dans la base de test.
Commit réel de fonctionnalité : aaddd7b. Guide ESPACE_ADHERENT.md et rapport global actualisés.