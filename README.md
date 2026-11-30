# MediaLink
Sujet 4 du PFE Challenge EMC 2026 : gestion d'un réseau de deux médiathèques.

Application Symfony dans medialink/. Sources originales dans references/ (hors Git).
Stack : Symfony 7.4, PHP 8.5, MySQL 8.4, Doctrine, Twig, Bootstrap 5, JavaScript natif et Lucide. EasyAdmin est installé ; son back-office reste à implémenter.

## Fonctionnel et vérifié
- Accueil alimenté par MySQL : nouveautés, popularité réelle, médiathèques.
- Catalogue : recherche titre/auteur/ISBN, filtres combinables, cinq tris, pagination, grille/liste.
- Fiches : éditions, contributeurs et disponibilité des exemplaires par site.
- Interface française, menu mobile, filtres Bootstrap offcanvas et couverture locale de remplacement.
- Treize entités Doctrine, migration MySQL, contraintes CHECK et index conditionnels d'unicité.
- Fixtures hors ligne : 300 œuvres, 400 éditions, 800 exemplaires, 150 contributeurs, 205 comptes, 3 formules et 500 emprunts.
- Docker PHP/MySQL et persistance des données vérifiée après redémarrage.

## Lancer
Consulter [INSTALL.md](medialink/INSTALL.md) pour les secrets locaux et l'initialisation.
```powershell
cd medialink
docker compose --env-file .env.local up --build -d
```
Après initialisation : http://localhost:8088/catalogue.
Sur cette session, la base est déjà initialisée : ne pas recharger les fixtures.

## Vérifications exécutées
- Symfony 7.4.25 démarre.
- Migration appliquée sur deux bases MySQL vides : principale et test distincte.
- Mappings valides et schéma synchronisé, y compris les colonnes générées.
- HTTP 200 : accueil, catalogue, catalogue filtré en liste et fiche.
- PHPUnit : **6 tests, 48 assertions**, couvrant catalogue public, filtres, pagination, SQL paramétré, échappement Twig et fiche absente.
- Six templates Twig valides ; scripts Composer réussis ; audit sans vulnérabilité signalée.
- Captures Chrome examinées aux largeurs 1920, 1440, 1024, 768 et 390 px. Contrôles automatisés de débordement, menu et panneau mobile réussis.
- Données inchangées après redémarrage MySQL : 300/400/800/205/500.

## Limites et travaux restants
Le projet complet n'est pas terminé et aucun des cinq niveaux n'est déclaré intégralement atteint.
Restent : authentification et permissions, espace adhérent, CRUD EasyAdmin, services transactionnels de circulation, réservations FIFO, prolongations, pénalités, transferts, statistiques de gestion, Open Library, tests métier et livraison finale.
Les fixtures ne contiennent pas encore les réservations, transferts et pénalités prévus.
Les couvertures sont des remplacements locaux et les contenus de démonstration sont synthétiques.
Le serveur PHP est destiné au développement local. Installation sur une machine propre et production non validées. Aucun dépôt GitHub publié.

## Documents
[Modèle](medialink/docs/MODELE.md) · [Décisions](medialink/docs/DECISIONS.md) · [Schéma exporté](medialink/docs/schema.sql) · [Journal IA](medialink/docs/traces-ia/JOURNAL.md)