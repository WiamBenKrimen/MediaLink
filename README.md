# MediaLink
Sujet 4 du PFE Challenge EMC 2026 : gestion d'un réseau de médiathèques.
Code Symfony dans medialink/. Sources originales dans references/ (hors Git).

## Fonctionnalités disponibles
- Accueil photographique et catalogue public : recherche titre/auteur/ISBN, filtres, tri, pagination, grille/liste, fiches et disponibilités MySQL.
- Connexion/déconnexion, utilisateurs MySQL, rôles adhérent/bibliothécaire/administrateur, comptes désactivés refusés et limitation de connexion (5 échecs / 15 minutes).
- Espace adhérent : emprunts, réservations et position FIFO, historique, pénalités, profil en lecture seule ; réservation, prolongation et annulation.
- EasyAdmin : œuvres, éditions, exemplaires, contributeurs, contributions, adhérents, utilisateurs et rôles, formules et médiathèques.
- Écrans spécifiques de circulation : abonnements, emprunts/retours, réservations, transferts et paiements de pénalités.
- Règles transactionnelles : abonnement valide, quotas, priorités FIFO, prolongation unique, retours, pertes, dégradations justifiées et pénalités sans doublon.
- Transfert demandé/en transit/reçu ; délai de retrait de 48 heures réelles démarrant à la réception effective.
- Expiration automatique chaque minute via le service Docker expirations.
- Suppressions destructives désactivées ; archivage des œuvres, désactivation des comptes et historique conservé.

## Démarrage
Depuis medialink/ :
~~~powershell
docker compose --env-file .env.local up --build -d
docker compose --env-file .env.local exec -T app php bin/console doctrine:migrations:migrate --no-interaction
~~~
La base de cette session est initialisée : ne pas recharger les fixtures.
[Accueil](http://localhost:8088/) · [Connexion](http://localhost:8088/connexion) · [Administration](http://localhost:8088/admin) · [Mon espace](http://localhost:8088/mon-espace)

Comptes : adherent@medialink.test, bibliothecaire@medialink.test, admin@medialink.test.
Mot de passe : valeur locale DEMO_PASSWORD dans medialink/.env.local ; aucun mot de passe en clair dans Git.
[Guide d'installation](medialink/INSTALL.md) · [Guide d'utilisation](medialink/docs/UTILISATION.md)

## Vérifications exécutées
- Symfony 7.4.25, PHP 8.5, MySQL 8.4 ; migrations sur bases principale et test distincte.
- Doctrine : mappings valides et schéma synchronisé, colonnes générées incluses.
- PHPUnit : **40 tests, 235 assertions**, incluant authentification, rôles, CSRF, données personnelles, CRUD adhérent, circulation et deux processus réellement concurrents.
- Création d'un compte : mot de passe obligatoire, hachage vérifié, injection de rôle refusée.
- Parcours des formulaires : emprunt, retour, paiement de pénalité.
- Captures Chrome des espaces privés et formulaires après connexion des trois rôles ; contrôles desktop/mobile.
- Expiration périodique démarrée et commande vérifiée dans les journaux.
- Audit Composer sans vulnérabilité signalée ; validation du conteneur et des templates réussie.
- Données existantes conservées ; aucune réinitialisation ni recharge des fixtures.

## Architecture
Symfony 7.4, Doctrine ORM/DBAL, MySQL 8, Twig, Bootstrap 5, JavaScript natif, Lucide, EasyAdmin et PHPUnit.
Treize entités métier. Les services utilisent des requêtes paramétrées et des transactions MySQL.
TransactionMetier verrouille les sites dans un ordre stable avant les opérations de circulation et d'abonnement ; ce choix volontairement simple sérialise les écritures de ce petit réseau.

## Limites et travaux hors de cette étape
Open Library et import par lot, statistiques avancées/Chart.js et taux de rotation restent à développer.
Les données fictives initiales ne sont pas enrichies automatiquement ; les réservations, transferts et pénalités peuvent être créés par les parcours opérationnels.
Les couvertures absentes utilisent un remplacement local. La modification du profil personnel passe actuellement par le personnel.
Le serveur PHP est destiné au développement local ; HTTPS et configuration d'hébergement de production restent à préparer.
L'installation sur une machine indépendante propre et la publication du dépôt GitHub restent à réaliser.
Aucun pourcentage global ni niveau EMC complet n'est revendiqué sans validation des éléments restants.

## Documents
[Modèle](medialink/docs/MODELE.md) · [Décisions](medialink/docs/DECISIONS.md) · [Schéma](medialink/docs/schema.sql) · [Journal IA](medialink/docs/traces-ia/JOURNAL.md)
