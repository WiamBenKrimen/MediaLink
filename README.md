# MediaLink
Sujet 4 du PFE Challenge EMC 2026 : gestion d'un réseau de médiathèques.

Le code Symfony se trouve dans `medialink/`. Les sources originales restent dans `references/` (exclues de Git).

## Avancement réel
- Sources officielles et références visuelles lues.
- Squelette Symfony 7.4 installé par Composer via Docker.
- Premier commit créé avant tout développement métier.
- Aucun niveau métier encore validé ; application fonctionnelle, UI, MySQL, tests et livraison restent à développer.

## Choix
Monolithe Symfony 7.4, PHP >= 8.3, MySQL 8, Doctrine, Twig, Bootstrap 5 et EasyAdmin.
Consulter [le modèle](medialink/docs/MODELE.md) et [les décisions](medialink/docs/DECISIONS.md).

## Installation
Docker Desktop doit être démarré. Le conteneur Composer sert actuellement à installer et vérifier le squelette ; l'environnement applicatif Docker reste à construire.
Ne pas importer directement le SQL de référence : les migrations Doctrine seront la source de vérité.