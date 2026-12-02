# Publication GitHub — contrôle de la version actuelle

Vérification du 2 décembre 2026. Dépôt : https://github.com/WiamBenKrimen/MediaLink.git ; branche main.

## Périmètre autorisé

L’utilisatrice a confirmé de publier la version actuelle, **sans développer la Live Search**. La publication regroupe les changements déjà réalisés : fiches catalogue, couvertures persistantes, modernisation du back-office et correction des collections/disponibilités par médiathèque. Cette préparation actualise les documents et les vérifie ; elle n’ajoute aucune fonctionnalité.

Les **22 commits locaux existants sont conservés**. Le distant a été lu avant publication : main et HEAD annoncent 4d9de75dc482b6879d6ea427e753a7cb31535894, identique au HEAD local initial. Le commit final peut donc être ajouté et poussé normalement, sans force-push ni réécriture. La confirmation définitive du push et de l’égalité des identifiants local/distant est donnée dans le compte rendu d’exécution, après ces commandes.

## Cinq réponses obligatoires, installation et comptes

DECISIONS.md contient les cinq réponses : œuvre commune aux éditions, réservation intersite, délai de 48 heures à la réception, portée des contributions et import Open Library explicite sans écrasement. Chacune a été confrontée aux entités, services et tests ; une matrice de preuves est ajoutée à ce document.

README.md et INSTALL.md expliquent le clone et le démarrage Docker autonome, le projet isolé, la génération locale des secrets et le chargement volontaire uniquement sur base vide. Le lanceur PowerShell et les deux configurations Compose sont syntaxiquement valides. Les quatre migrations sont présentes ; le schéma courant est synchronisé. Aucune installation neuve, migration ou fixture n’est lancée pour cette préparation.

Les trois comptes fictifs admin@medialink.test, bibliothecaire@medialink.test et adherent@medialink.test sont actifs, ont le rôle attendu et acceptent le DEMO_PASSWORD local actuel, contrôlé par comparaison avec les hachages. Ni le mot de passe ni les hachages ne sont enregistrés dans le rapport. Les installations neuves ont leurs propres secrets ; une base sans fixtures n’a pas ces comptes.

## Résultats des vérifications

- **91 tests, 3 478 assertions réussies** dans la base MySQL distincte de test.
- **17 contrôles Chrome réussis** sur les collections publiques : boutons Centre/Nord, filtres, recherche, tri, pagination et conservation du site.
- **600 présences/disponibilités locales vérifiées**, sans doublon. La Boîte à merveilles affiche 2 disponibles au Centre et 1 au Nord, au lieu du calcul réseau de 3 partout.
- Les transferts de contrôle actualisent les disponibilités et compteurs à la réception, y compris le dernier exemplaire quittant un site. Cas exclusifs exercés uniquement dans des transactions annulées de la base de test.
- **13 tables de présentation inchangées**, comparées par empreintes SHA-256. Aucun reset MySQL, aucune purge et aucun volume supprimé.
- **52 templates Twig valides**, conteneur valide, schéma et mappings Doctrine synchronisés, configurations Compose et syntaxe PowerShell valides.
- README et documentation technique actualisés, liens locaux contrôlés, git diff --check et git fsck sans erreur de corruption.

Les journaux et captures détaillés restent hors Git dans var/collections/, var/modernisation/ et var/publication-final/.

## Audit des secrets : résultat et réserve historique

Gitleaks **8.30.1**, dont l’archive officielle avait été vérifiée par SHA-256, a été réutilisé. L’analyse des fichiers publiables avec décodage et archives est sans détection. Un contrôle complémentaire a examiné **451 blobs Git**, 3 archives ZIP et 2 PDF, y compris objets stockés non référencés : aucune correspondance avec les secrets configurés des deux fichiers locaux, aucun token courant ni clé privée détecté. Aucun chemin de secret local retrouvé dans l’historique.

**L’historique brut conserve une détection connue : medialink/.env.dev, ligne 3, commit 07c188c16f3a.** C’est un ancien APP_SECRET de développement du squelette initial, retiré du fichier actuel. Sa valeur ne correspond pas aux secrets locaux contrôlés et une vérification du conteneur confirme qu’elle n’est pas utilisée actuellement. Ce n’est pas un token GitHub ou une clé API de fournisseur. La valeur ne doit jamais être réutilisée.

L’historique est conservé : l’ancien commit restera donc visible sur GitHub. Aucune allowlist n’a été ajoutée pour masquer l’alerte, aucun historique déclaré à tort « sans détection ». Supprimer physiquement cette valeur de l’ancien commit demanderait une réécriture distincte, non réalisée.

Les fichiers .env.local, .env.livraison.local, la configuration compilée locale, clés privées, caches, logs, dépendances et sauvegardes MySQL sont ignorés. Les seuls SQL sources conservés sont docker/creer-base-test.sql et docs/schema.sql. L’index final est contrôlé à nouveau avant commit.

## Publication et vérification

Après les vérifications, les commandes autorisées sont un commit sur main puis git push -u origin main. Aucune suppression distante et aucun push forcé. Une dernière lecture git ls-remote origin refs/heads/main compare son SHA avec git rev-parse HEAD ; le dépôt de travail doit être propre. Le numéro du commit final est communiqué après réussite, sans l’inscrire récursivement dans ce même commit.

Publier le code ne déploie pas de serveur Internet et ne transfère pas les données MySQL ou les secrets de l’installation locale.

## Fichiers du commit de publication

Liste des fichiers nouveaux ou modifiés par rapport à 4d9de75, contrôlée sur l’index préparé :

- README.md
- medialink/Dockerfile
- medialink/INSTALL.md
- medialink/compose.livraison.yaml
- medialink/compose.yaml
- medialink/docker/php-upload.ini
- medialink/docker/router.php
- medialink/docs/COLLECTIONS_PAR_MEDIATHEQUE.md
- medialink/docs/DECISIONS.md
- medialink/docs/MODERNISATION_UI_UX.md
- medialink/docs/PUBLICATION_GITHUB.md
- medialink/docs/REFONTE_CATALOGUE_FINALE.md
- medialink/docs/VALIDATION.md
- medialink/public/app.js
- medialink/public/scripts/backoffice.js
- medialink/public/scripts/catalogue-admin.js
- medialink/public/styles/backoffice.css
- medialink/public/styles/catalogue-admin.css
- medialink/scripts/auditer-collections.php
- medialink/scripts/verifier-catalogue-final.mjs
- medialink/scripts/verifier-catalogue-upload.mjs
- medialink/scripts/verifier-collections-publiques.mjs
- medialink/scripts/verifier-interactions-backoffice.mjs
- medialink/scripts/verifier-modernisation.mjs
- medialink/src/Controller/Admin/CatalogueArchiveController.php
- medialink/src/Controller/Admin/CatalogueCoverLookupController.php
- medialink/src/Controller/Admin/CompteCrudController.php
- medialink/src/Controller/Admin/ContributeurCrudController.php
- medialink/src/Controller/Admin/ContributionCrudController.php
- medialink/src/Controller/Admin/CrudSecuriseController.php
- medialink/src/Controller/Admin/EditionCrudController.php
- medialink/src/Controller/Admin/ExemplaireCrudController.php
- medialink/src/Controller/Admin/FormuleAbonnementCrudController.php
- medialink/src/Controller/Admin/MediathequeCrudController.php
- medialink/src/Controller/Admin/OeuvreCrudController.php
- medialink/src/Controller/CatalogueCoverController.php
- medialink/src/Entity/Edition.php
- medialink/src/Filter/CatalogueRelationFilter.php
- medialink/src/Repository/CatalogueAdminRepository.php
- medialink/src/Repository/CatalogueRepository.php
- medialink/src/Repository/FicheBibliographiqueRepository.php
- medialink/src/Service/CoverStorage.php
- medialink/src/Service/EditionCoverForm.php
- medialink/templates/admin/catalogue/_archive.html.twig
- medialink/templates/admin/catalogue/_cover.html.twig
- medialink/templates/admin/catalogue/detail.html.twig
- medialink/templates/admin/catalogue/edit.html.twig
- medialink/templates/admin/catalogue/index.html.twig
- medialink/templates/admin/catalogue/new.html.twig
- medialink/templates/base.html.twig
- medialink/templates/bundles/EasyAdminBundle/crud/index.html.twig
- medialink/templates/bundles/EasyAdminBundle/flash_messages.html.twig
- medialink/templates/bundles/EasyAdminBundle/layout.html.twig
- medialink/templates/catalogue/detail.html.twig
- medialink/templates/catalogue/index.html.twig
- medialink/templates/components/admin_topbar.html.twig
- medialink/templates/components/backoffice/icons.html.twig
- medialink/templates/components/backoffice/native_action.html.twig
- medialink/templates/components/backoffice/operation_dialog.html.twig
- medialink/templates/components/backoffice/row_actions.html.twig
- medialink/templates/components/backoffice/text.html.twig
- medialink/templates/components/backoffice/toasts.html.twig
- medialink/templates/gestion/index.html.twig
- medialink/templates/layouts/gestion.html.twig
- medialink/tests/Functional/CatalogueFinalTest.php
- medialink/tests/Functional/CollectionsPubliquesTest.php
- medialink/tests/Functional/ModernisationBackofficeTest.php
- medialink/tests/Integration/CollectionsMediathequeTest.php
- medialink/tests/Unit/CoverStorageTest.php
