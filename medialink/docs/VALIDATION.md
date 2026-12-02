# Validation courante — 2 décembre 2026

- **91 tests, 3 478 assertions réussies** ; suite complète sur MySQL de test distinct, sans rechargement des fixtures.
- **17 contrôles Chrome réussis** pour l’accueil et le catalogue par médiathèque, dont recherche, filtres combinés, tri, pagination et conservation du site.
- **600 présences et disponibilités locales** auditées sur les collections réelles ; 300 œuvres distinctes au Centre et 300 au Nord. Les deux sites possèdent actuellement les mêmes œuvres ; les cas exclusifs et transferts ont été testés dans des transactions annulées de la base de test.
- Après réception effective d’un transfert, la disponibilité et les compteurs reflètent la nouvelle localisation au prochain affichage. [Détails et résultats](COLLECTIONS_PAR_MEDIATHEQUE.md).
- **52 templates Twig valides**, conteneur Symfony valide, mapping Doctrine et schéma synchronisés ; deux configurations Compose et syntaxe du script PowerShell d’installation vérifiées.
- Trois comptes de démonstration contrôlés en lecture seule : actifs, rôle attendu, mot de passe local valide ; aucune valeur secrète publiée.
- Les cinq réponses obligatoires ont été vérifiées dans [DECISIONS.md](DECISIONS.md). Les réserves de sécurité et la procédure GitHub sont dans [PUBLICATION_GITHUB.md](PUBLICATION_GITHUB.md).
- Aucun développement Live Search, aucune réinitialisation de MySQL ni suppression de volume pour cette publication. L’installation neuve n’a pas été rejouée à cette étape ; les contrôles de livraison précédents sont conservés ci-dessous avec leur date.

## Historique des validations antérieures

> Actualisation du 1er décembre 2026 : espace adhérent finalisé, **62 tests et 447 assertions réussis** sur base distincte. Voir [ESPACE_ADHERENT.md](ESPACE_ADHERENT.md) pour les huit nouveaux parcours et les trente contrôles de rendu. Le bilan ci-dessous conserve la validation initiale du 30 novembre.
# Validation finale — 30 novembre 2026
État vérifié sur Windows/Docker Desktop. Ce rapport distingue les résultats exécutés de la validation personnelle et du déploiement public.

## Matrice
| Fonctionnalité | État réel | Fichiers principaux | Vérification exécutée | Résultat | Blocage / limite |
|---|---|---|---|---|---|
| Authentification et sécurité | Terminée | config/packages/security.yaml, src/Security/, src/EventSubscriber/ | SecuriteTest et NouvellesPagesTest : connexion, CSRF, rôles, compte désactivé, IDOR, injection | Suite globale 54 tests / 336 assertions réussie | Hébergement HTTPS de production hors installation locale |
| EasyAdmin et catalogue géré | Terminée | src/Controller/Admin/, public/styles/admin.css | Tests des autorisations/formulaires, captures des index et créations, filtres configurés | Accès selon rôle, suppression destructive désactivée, thème anthracite/orange | Archivage via édition du booléen ; pas de suppression d’historique |
| Prêts et retours | Terminée | CirculationController, GestionController, EmpruntService, LectureCirculation, templates/gestion/ | CirculationTest, SecuriteTest, ConcurrenceTest et captures | Quota, abonnement, disponibilité, FIFO, dates, double prêt/quota concurrent vérifiés | Les aperçus sont indicatifs ; conditions revérifiées à la validation |
| Réservations et prolongations | Terminée | ReservationService, EmpruntService, commande d’expiration | Tests FIFO, égalité de date, expiration, changement d’heure, renouvellement et annulation | File réelle et intervalle PT48H, traitement périodique en service | Délai dépend du traitement exécuté chaque minute |
| Pénalités et transferts | Terminée | PenaliteService, TransfertService, templates/gestion/index.html.twig | Tests retards, pertes, dégradations, paiement, départ/arrivée et annulation | Montants conservés, transport cohérent, paiement enregistré sans banque | Perte sans prix de remplacement : pas de montant inventé |
| Espace adhérent | Terminée | AdherentController, LectureCirculation, templates/adherent/ | Tests permissions/profil et captures de cinq onglets | Auteurs/types, refus explicites, historique recherché/paginé, impayé et profil limité au compte | Email et droits modifiés par le personnel |
| Statistiques | Terminée | StatistiqueRepository, StatistiqueController, statistiques.js | FinalisationTest, pages fonctionnelles et trois Chart.js initialisés en navigateur | KPI MySQL, rotation, classement, jamais empruntés et période | Stock de référence actuel ; jamais empruntés limité aux cent premiers titres |
| Open Library | Terminée | OpenLibraryService, ImportCatalogueService, ImportController | Dix tests unitaires API/CSV, intégration import/doublon, CSRF/rôles ; recherche réelle ISBN 9780140328721 | Fantastic Mr. Fox affiché en prévisualisation ; aucun import dans la base principale ; timeout, taille, JSON, réseau, doublons couverts | Langue parfois absente ; petits lots de vingt, CSV 64 Ko ; API externe |
| Identité graphique et responsive | Terminée | variables.css, components.css, admin.css, security.css, composants Twig | verifier-final.mjs : 19 pages × 5 résolutions + aperçu réel ; verifier-gestion/ui/accueil | Pas de débordement ; aucune exception JavaScript ; trois graphiques réels initialisés | Contrôle automatique et inspection de captures, pas de certification exhaustive d’accessibilité |
| Installation et migrations | Terminée pour présentation locale | compose.livraison.yaml, lancer-livraison.ps1, docker/demarrer.sh | Projet neuf medialink-validation, volumes nouveaux, migrations et fixtures volontaires ; reconstruction sans fixtures | Deux migrations appliquées, schéma synchronisé, trois services sains, redémarrage réussi | Sur la même machine, pas sur second ordinateur ; serveur PHP intégré local |
| Documentation et remise | Partielle : validation humaine attendue | README, INSTALL, MODELE, DECISIONS, NOTE_CONCEPTUELLE.*, docs/traces-ia/ | PDF inspecté : une page ; archive préparée ; secrets locaux comparés aux fichiers publiables et historique | Guides actualisés ; aucun secret local détecté, aucune référence officielle versionnée, schema.sql sans INSERT | Motivation personnelle et trois enseignements à compléter/valider par la candidate |
| Publication GitHub | Préparée, non réalisée | docs/PUBLICATION_GITHUB.md | Dépôt local examiné, aucun remote configuré | Instructions et exclusions prêtes | Compte et dépôt de destination non identifiés ; aucune publication faite |

## Résultats exécutés
- PHPUnit : **54 tests, 336 assertions, zéro échec**, sur mediatheque_db_test. Deux scénarios démarrent réellement deux processus concurrents.
- Les traces 403/404/405 dans les logs PHPUnit correspondent aux refus attendus testés.
- Doctrine : mapping correct et schéma synchronisé sur la base principale et l’installation isolée.
- Twig : 25 fichiers valides. Conteneur de services : injection validée.
- Composer audit : aucune vulnérabilité signalée lors de l’exécution.
- Installation neuve : Version20261130181748 et Version20261130210000 exécutées ; aucune migration manquante.
- Le garde des fixtures refuse explicitement une base déjà alimentée. Ce refus a été exécuté.
- Base principale conservée : **300 œuvres, 400 éditions, 800 exemplaires, 205 utilisateurs, 500 emprunts**, comme avant les modifications. Aucun rechargement des fixtures ni suppression de volume.
- Recherche externe réelle : Books API Open Library, titre Fantastic Mr. Fox, aperçu modifiable et couverture affichés ; pas de confirmation d’import sur principale.
- Captures 1920×1080, 1440×900, 1024×768, 768×1024 et 390×844. Rapports/captures locaux dans var/captures/ ; journaux var/validation-tests.log et var/validation-visuelle.log, hors Git.

## Interfaces de l’installation actuelle
Base : http://localhost:8088
- / : accueil ; /catalogue et /catalogue/1 : catalogue et fiche.
- /connexion : connexion ; /mon-espace : adhérent.
- /admin : tableau de bord et CRUD.
- /gestion/emprunts et /gestion/nouvel-emprunt : liste et création de prêt.
- /gestion/retours : recherche par code-barres.
- /gestion/reservations, /gestion/transferts, /gestion/penalites et /gestion/abonnements.
- /gestion/statistiques : indicateurs et graphiques.
- /gestion/import-isbn et /gestion/import-isbn?mode=lot : aperçu ISBN et lot.
Installation de validation isolée : mêmes chemins sur http://localhost:8089.

## Commandes et comptes
~~~powershell
cd medialink
docker compose --env-file .env.local up -d
~~~
Nouvelle installation autonome :
~~~powershell
.\lancer-livraison.ps1 -Demonstration
~~~
Comptes fictifs : adherent@medialink.test, bibliothecaire@medialink.test, admin@medialink.test.
Mot de passe : variable DEMO_PASSWORD du fichier local de l’installation, jamais du dépôt.

## Corrections réalisées pendant la validation
Cache Twig de test périmé purgé ; assertion d’encodage URL ajustée à la normalisation HTTP ; contrôle du rejet de rôle fondé sur la persistance ; menu latéral séparé du flex de la navigation publique ; colonne graphique responsive corrigée avec minmax(0,1fr) ; fixtures activées volontairement dans leur environnement dev ; cache de livraison vidé au redémarrage.
Les formules et limites sont détaillées dans STATISTIQUES_ET_IMPORT.md.

## Audit JavaScript et commits
Audit npm des versions livrées Bootstrap 5.3.8, Chart.js 4.5.1 et Lucide 0.468.0 : zéro vulnérabilité signalée.
- ea606d0 : interfaces harmonisées, circulation, espace personnel, statistiques, import ISBN et tests.
- 99bc6fe : installation Docker autonome, secrets locaux et garde des fixtures.
Un commit documentaire final conserve ce rapport, les guides et les livrables ; consulter git log pour son identifiant.