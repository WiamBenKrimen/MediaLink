# Utiliser MediaLink
## Connexion
Ouvrir http://localhost:8088/connexion.
Le mot de passe des comptes de démonstration est la valeur DEMO_PASSWORD du fichier .env.local ; ne pas le publier.
- adherent@medialink.test : espace personnel.
- bibliothecaire@medialink.test : catalogue, adhérents, abonnements et circulation.
- admin@medialink.test : accès précédent et gestion des utilisateurs/rôles, médiathèques et formules.
La déconnexion utilise un formulaire POST protégé. Après cinq échecs, patienter 15 minutes.

## Gérer le catalogue et les adhérents
Ouvrir Administration, puis la rubrique souhaitée.
Les listes disposent de recherche, tri et pagination. Les formulaires valident les champs côté serveur.
Archiver une œuvre ou désactiver un compte conserve son historique ; les suppressions sont désactivées.
Les bibliothécaires ne peuvent pas consulter/modifier les comptes du personnel dans la liste des adhérents ni attribuer des rôles.
À la création, le mot de passe comporte au moins 12 caractères ; à la modification, le laisser vide pour le conserver.
L'ISBN-10 valide est normalisé vers ISBN-13. Une édition existante ne change pas d'œuvre, et un exemplaire existant ne change pas directement de localisation/édition.
Le statut des exemplaires est géré par les opérations de circulation.

## Abonnements
Dans Abonnements → Nouvelle opération, choisir l'adhérent, la formule et les dates.
Un chevauchement est refusé, y compris lorsque les périodes partagent un même jour.
Les abonnements historiques ne sont pas réécrits. Pour renouveler, créer la période suivante.

## Prêt et retour
Dans Emprunts et retours → Nouvelle opération, choisir l'adhérent et l'exemplaire.
Le serveur vérifie compte/rôle, abonnement, quota, état physique, disponibilité et réservations prioritaires, puis calcule l'échéance.
Pour un retour, rechercher le code-barres et ouvrir Enregistrer le retour / perte.
- Bon état : le document est libéré ou attribué au premier réservant éligible.
- Abîmé : renseigner un montant positif et une justification de 5 à 1 000 caractères ; le document devient indisponible.
- Perdu : le prêt est clôturé comme perdu, l'exemplaire est marqué perdu ; le prix de remplacement est facturé s'il est renseigné.
Les retards sont calculés en jours calendaires dans le fuseau Africa/Casablanca, à 2 MAD/jour par défaut (TARIF_RETARD_CENTIMES=200).
Un retour peut produire plusieurs types de pénalité, chacun une seule fois.

## Réservations et prolongations
L'adhérent réserve depuis la fiche d'une œuvre et choisit son site de retrait. Le personnel peut aussi réserver dans Gestion.
FIFO : date de création, puis identifiant en cas d'égalité. Un compte actif avec rôle adhérent et abonnement valide est éligible à l'attribution ; le quota est contrôlé au moment du prêt.
Une réservation ne garantit pas une édition particulière. Un nouveau stock ou un retour sert la file existante.
La prolongation est limitée à une fois, avant échéance, pour la durée de la formule active. Elle est refusée si un autre adhérent possède une réservation active sur cette œuvre.
Dans Mon espace, chaque action est limitée au propriétaire ; les paramètres d'URL ne permettent pas de consulter un autre compte.

## Transferts
Dans Transferts → Nouvelle opération, choisir un exemplaire disponible et le site d'arrivée.
Un transfert lié à une réservation est créé automatiquement si nécessaire.
Enregistrer le départ, puis réceptionner au site d'arrivée. La localisation est modifiée à la réception.
Le document ne peut pas être emprunté pendant le transfert, y compris avant l'enregistrement du départ.
L'annulation d'un transfert manuel n'est possible qu'avant départ. Pour un transfert desservant une réservation, annuler la réservation.
Si une réservation est annulée après le départ, le transport reste actif jusqu'à réception, puis l'exemplaire est libéré/réattribué.

## Délai et expiration
Le retrait dure 48 heures réelles à compter de la mise à disposition, après réception s'il y a transport.
Le service Docker expirations lance le traitement chaque minute, sans intervenir sur les fixtures.
Commande manuelle :
~~~powershell
docker compose --env-file .env.local exec -T app php bin/console app:reservations:expirer
~~~
La commande est répétable : une réservation terminée n'est pas expirée deux fois.
Une réservation expirée ou annulée libère l'exemplaire pour le suivant.

## Paiements
Dans Pénalités, rechercher le document ou l'adhérent puis Enregistrer le paiement et confirmer.
Il s'agit d'enregistrer un règlement effectué auprès du personnel, sans paiement bancaire en ligne.
La date de paiement est conservée ; un second enregistrement est refusé.

## Écrans finalisés
- /gestion/nouvel-emprunt : rechercher le nom/email, sélectionner l’adhérent, rechercher le code-barres/titre, sélectionner l’exemplaire et vérifier le résumé avant validation.
- /gestion/retours : saisir le code-barres exact d’un prêt en cours ; vérifier retard, état et réservations avant d’enregistrer le retour.
- /mon-espace/profil : modifier nom, prénom et téléphone ; l’email et les droits restent gérés par le personnel.
- /gestion/statistiques : choisir les dates et consulter les formules affichées. Les KPI décrivent la situation actuelle.
- /gestion/import-isbn : rechercher un ISBN, relire/modifier la notice puis confirmer. L’onglet lot importe jusqu’à vingt ISBN et fournit le rapport.
Voir STATISTIQUES_ET_IMPORT.md pour les limites et VALIDATION.md pour les résultats.
## Espace adhérent finalisé
Six onglets : emprunts, réservations, historique, pénalités, abonnement et profil.
Mon abonnement affiche les dates, la durée du prêt et le quota restant. Le profil propose un formulaire distinct pour changer le mot de passe, avec ancien secret, confirmation, CSRF et limitation des tentatives.
L’email reste géré par le personnel. Les motifs de refus de prolongation sont affichés avant validation et revérifiés par le service.
Guide détaillé et preuves : ESPACE_ADHERENT.md. Aucun rechargement de fixtures nécessaire.