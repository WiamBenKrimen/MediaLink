# Modèle initial — à valider par migrations et tests
Les treize entités possèdent une clé primaire entière id. Les associations obligatoires portent une clé étrangère non nullable, sauf Edition dans Contribution, Exemplaire dans Reservation et Reservation dans Transfert.

```mermaid
erDiagram
    MEDIATHEQUE ||--o{ EXEMPLAIRE : contient
    OEUVRE ||--o{ EDITION : possede
    EDITION ||--o{ EXEMPLAIRE : materialise
    OEUVRE ||--o{ CONTRIBUTION : recoit
    CONTRIBUTEUR ||--o{ CONTRIBUTION : participe
    EDITION o|--o{ CONTRIBUTION : precise
    UTILISATEUR ||--o{ ABONNEMENT : souscrit
    FORMULE_ABONNEMENT ||--o{ ABONNEMENT : definit
    UTILISATEUR ||--o{ EMPRUNT : effectue
    EXEMPLAIRE ||--o{ EMPRUNT : historique
    UTILISATEUR ||--o{ RESERVATION : demande
    OEUVRE ||--o{ RESERVATION : concerne
    EXEMPLAIRE o|--o{ RESERVATION : attribue
    MEDIATHEQUE ||--o{ RESERVATION : retrait
    EMPRUNT ||--o{ PENALITE : genere
    EXEMPLAIRE ||--o{ TRANSFERT : circule
    MEDIATHEQUE ||--o{ TRANSFERT : depart
    MEDIATHEQUE ||--o{ TRANSFERT : arrivee
    RESERVATION o|--o{ TRANSFERT : motive
```

## Intégrité prévue
Email, code-barres et ISBN normalisé uniques. Les montants sont DECIMAL positifs ou nuls.
Unicité conditionnelle pour prêt actif par exemplaire, réservation active par utilisateur/œuvre, exemplaire attribué et transfert actif.
Les contraintes de date et de statut seront présentes dans les migrations MySQL et dans les services.
Les associations historiques interdisent les suppressions destructives.

## Cycles de vie
- Emprunt : EN_COURS → RETOURNE ou PERDU.
- Réservation : EN_ATTENTE → ATTRIBUEE (transfert) → DISPONIBLE → SATISFAITE ; annulation et expiration libèrent l'exemplaire pour le suivant.
- Transfert : DEMANDE → EN_TRANSIT → RECU ; annulation seulement avant départ.
- Exemplaire : DISPONIBLE, EMPRUNTE, RESERVE, EN_TRANSIT, PERDU ou INDISPONIBLE ; seul un service métier modifie les transitions.
- Pénalité : créée une fois par type et emprunt, puis paiement enregistré sans suppression.

Ce document décrit la conception ; aucun schéma final ni mapping validé n'est encore annoncé.
## Vérification du socle au 2026-11-30
Les treize mappings ont été validés et la migration appliquée sur deux bases MySQL vides.
Les colonnes générées et leurs index conditionnels sont représentés dans les mappings ; doctrine:schema:validate confirme la synchronisation.
Les CHECK ont été ajoutés à la migration générée pour les valeurs de statut, les montants et les dates.
docs/schema.sql est un export de la base réellement migrée.
Les cycles de vie de circulation sont maintenant appliqués par les services transactionnels et leurs interfaces dédiées. Voir UTILISATION.md et les tests de circulation/concurrence.
La migration additive Version20261130210000 ajoute Penalite.justification (texte nullable, 1 000 caractères maximum). Le schéma exporté est synchronisé avec les deux migrations réellement appliquées.

## Finalisation sans modification du modèle
Statistiques, aperçus et import réutilisent les treize tables. Aucune migration supplémentaire.
L’import ISBN crée œuvre, édition et contributions atomiquement ; aucun exemplaire inventé.
Les index uniques ISBN, prêt actif, réservation active, transfert actif et pénalité/type restent la protection SQL complémentaire aux services.