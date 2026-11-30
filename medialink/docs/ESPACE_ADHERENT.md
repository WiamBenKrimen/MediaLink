# Espace adhérent — validation du 1er décembre 2026
Accès : http://localhost:8088/mon-espace avec un compte ROLE_ADHERENT actif.

## Fonctionnalités
| Onglet | Données et actions |
|---|---|
| Mes emprunts | Cartes avec échéance, auteur, type, code-barres, site, statut, nombre de prolongations et motif exact de refus. Trois/deux/une colonnes selon la largeur. |
| Mes réservations | Réservation depuis la fiche catalogue avec site de retrait ; auteur, position FIFO réelle pour les demandes en attente, limite de retrait et transferts associés. Annulation POST protégée. |
| Historique | Tableau en lecture seule : auteur, site, date de prêt, échéance, retour effectif et statut ; recherche titre/auteur/code-barres et pagination de quinze lignes. |
| Mes pénalités | Totaux réglé et non réglé, motif, montant MAD, dates et statut. Paiement enregistré uniquement par le bibliothécaire. |
| Mon abonnement | Carte anthracite/orange, titulaire, formule, dates, état actif/expiré/à venir, quota utilisé et disponible, durée et progression. Aucun droit modifiable. |
| Mon profil | Nom, prénom et téléphone modifiables ; email consultable et modifié par le personnel. Formulaire distinct de changement du mot de passe. |

Le résumé commun provient de MySQL et ne contient que les données du compte authentifié.
Les couvertures existantes sont réutilisées ; un remplacement explicitement identifié apparaît si elles manquent. Aucune couverture fictive ajoutée.

## Sécurité et règles
- Routes protégées par ROLE_ADHERENT, vérification des comptes désactivés existante.
- Identité issue exclusivement de getUser(), sans paramètre utilisateur accepté pour sélectionner les données.
- Voter existant sur prolongation et annulation ; service transactionnel revérifiant propriétaire et règles.
- La présentation et la commande de prolongation utilisent désormais les mêmes conditions dans EmpruntService, sans duplication dans LectureCirculation.
- Une seule prolongation avant échéance, abonnement valide et absence d’un autre réservant actif.
- Réservations FIFO et intervalle réel PT48H inchangés ; le délai démarre à la disponibilité effective, après réception si transfert.
- Historique, abonnement et pénalités en lecture seule ; aucun retour physique ni changement de date par l’adhérent.
- Formulaires Symfony, validation serveur, CSRF et requêtes paramétrées. Champs supplémentaires refusés.
- Mot de passe : vérification de l’ancien via UserPassword, confirmation RepeatedType, nouveau de 12 à 128 caractères, hachage Symfony et renouvellement de l’identifiant de session.
- Cinq soumissions du changement de mot de passe par compte en quinze minutes ; refus sans modification du hachage au-delà.
- Soumission simultanée des deux formulaires de profil refusée pour éviter tout mélange de données liées.
- Échappement Twig conservé. Aucune migration ni modification des entités.

Documentation Symfony consultée : [UserPassword 7.4](https://symfony.com/doc/7.4/reference/constraints/UserPassword.html).

## Vérifications exécutées
Suite complète : **62 tests, 447 assertions, aucun échec**, sur mediatheque_db_test.
Huit nouveaux tests de parcours couvrent les six onglets et l’isolation entre comptes, le renouvellement autorisé et refusé (y compris POST malgré un bouton désactivé), recherche catalogue, réservation intersite/transfert/annulation, recherche auteur et pagination, sommes de pénalités, abonnements actif/expiré/futur/absent, ancien mot de passe erroné, confirmation, CSRF, hachage, reconnexion avec nouveau secret et limitation.
Les données temporaires de ces tests sont supprimées uniquement dans la base de test. Aucune fixture rechargée.
Les tests existants couvrent aussi connexion/déconnexion, comptes désactivés, droits, IDOR et concurrence réelle.

Chrome réel : six onglets aux résolutions 1920×1080, 1440×900, 1024×768, 768×1024 et 390×844 ; grille 3/2/1 vérifiée, aucun débordement, aucune exception JavaScript, déconnexion puis accès privé redirigé vers connexion.
Captures inspectées pour emprunts, carte d’abonnement et profil ; navigation active centrée sur mobile.
Commandes : scripts/verifier-adherent.mjs ; résultats locaux var/validation-adherent-tests.log et var/captures/validation-adherent.json.
Les captures utilisent les données existantes du compte de démonstration ; aucun prêt, retour ou changement de mot de passe effectué sur la base principale pour les captures.

Compteurs principaux relus : 300 œuvres, 800 exemplaires, 205 utilisateurs et 500 emprunts. Aucun volume supprimé.
La médiathèque de l’historique est le site actuellement rattaché à l’exemplaire : le modèle ne conserve pas un site historique séparé sur le prêt. Cette précision est affichée.
Les contrôles visuels ne constituent pas une certification exhaustive d’accessibilité.

## Fichiers
- src/Controller/AdherentController.php
- src/Repository/EspaceAdherentRepository.php
- src/Service/EmpruntService.php et LectureCirculation.php
- src/Form/ChangementMotDePasseType.php et config/packages/compte.yaml
- templates/adherent/, public/styles/adherent.css et public/scripts/adherent.js
- tests/Functional/EspaceAdherentTest.php et scripts/verifier-adherent.mjs

Commit de fonctionnalité : aaddd7b. Les guides et traces sont conservés dans le commit documentaire suivant.
