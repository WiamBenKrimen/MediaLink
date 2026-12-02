# Journal des décisions
## 2026-11-30 — Analyse initiale
Sources réellement lues : README.md, md/00-demarche.md et md/sujet-4-mediatheque.md dans l'archive officielle ; SQL de référence ; deux captures PNG. Le cahier officiel impose Symfony 7.4, MySQL 8 et un travail individuel. Les exigences complémentaires du prompt sont conservées.

### Questions officielles
1. Deux éditions du même roman partagent une Oeuvre : le contenu intellectuel est distinct de sa publication et de son support physique.
2. Une réservation intersite est autorisée : le choix du site de retrait déclenche un Transfert si nécessaire.
3. La mise à disposition dure 48 heures à partir de la réception effective au site de retrait ; aucun délai de retrait ne court pendant le transport.
4. Contribution associe Contributeur et Oeuvre ; une Edition optionnelle précise la portée. Les auteurs relèvent de l'œuvre, les traducteurs et illustrateurs de l'édition dans le modèle proposé.
5. Open Library prépare une prévisualisation corrigible par le bibliothécaire. Aucun écrasement automatique ; ISBN normalisé, contrôle de doublon et rapport d'import.

### Hypothèses métier à implémenter et tester
- Formules de démonstration : Standard 3 prêts / 14 jours, Premium 5 / 21, Famille 8 / 30.
- Une prolongation maximum, de la durée de prêt de la formule active, à partir de l'échéance actuelle. Refus si prêt en retard ou terminé, abonnement invalide ou réservation active d'un autre adhérent.
- Retard : 2 MAD par jour calendaire après la date prévue, dates interprétées dans un fuseau métier explicite. Montants en décimal, jamais en flottant.
- Archivage des œuvres et désactivation des utilisateurs ; historique conservé.
- FIFO : date de réservation puis identifiant.
- Transactions : verrou utilisateur pour abonnement et quota ; verrou œuvre pour réservation et attribution ; verrou exemplaire pour circulation. Ordre commun de verrous à formaliser avant implémentation.
- Taux de rotation : nombre de prêts commencés pendant la période / nombre d'exemplaires du périmètre. Unité : prêts par exemplaire sur la période ; dénominateur nul traité explicitement. Le périmètre historique doit être documenté si le parc varie.

### Examen du SQL de référence
Le script n'a pas été importé. Il contient treize tables, des CHECK, des clés étrangères et des index conditionnels via colonnes générées.
À compléter dans les services : cohérence œuvre/exemplaire réservé, réservation/transfert, quota concurrent et abonnements sans chevauchement.
L'ISBN devra être validé par somme de contrôle et normalisé (ISBN-10 converti en ISBN-13 pour détection de doublons).
Les colonnes générées devront être représentées dans les mappings afin d'éviter leur suppression par une future migration ; la stabilité du diff sera testée.

### UI
Catalogue dense : filtres latéraux 240 px, couvertures 2:3 sans déformation, 2 à 5 colonnes.
Espace adhérent : onglets soulignés, cartes compactes en trois colonnes avec échéance en tête.
Palette : #192D40, #0F766E, #F5F6F8 ; typographie Inter avec repli système.
Les nouvelles exigences front complètent la mission globale ; aucune maquette à données fictives ne sera présentée comme produit final.

### Environnement
Dossier initial vide hors références. PHP et Composer absents du PATH, Git disponible, Docker Desktop opérationnel.
Squelette installé via l'image composer:2, dépendances Symfony limitées à 7.4.*.
Git initialisé à la racine, application dans medialink/. Aucune publication GitHub effectuée.

## 2026-11-30 — Finalisation sécurité, gestion et circulation
- Authentification Symfony par email MySQL ; CSRF avec session, déconnexion POST, cookies HttpOnly/SameSite et limitation de 5 échecs en 15 minutes.
- Bibliothécaire : gestion du catalogue, des adhérents et de la circulation. Administrateur : utilisateurs/rôles, formules et médiathèques. Un compte désactivé perd l'accès.
- CRUD sans suppression destructive. Les statuts de circulation, l'affectation des exemplaires et les historiques ne sont pas éditables librement.
- Les bibliothécaires ne peuvent ni éditer un compte privilégié dans les adhérents ni injecter un champ roles. Le mot de passe est obligatoire à la création et haché avant stockage.
- Services DBAL paramétrés sous TransactionMetier. Verrouillage des sites par id croissant avant les lectures métier ; les utilisateurs et exemplaires sont ensuite verrouillés pour les vérifications sensibles.
- Cette sérialisation volontaire des écritures est adaptée au réseau de deux sites et évite les courses entre quotas, FIFO et transferts. Un découpage plus fin des verrous nécessiterait une nouvelle analyse de concurrence.
- Deux tests démarrent réellement deux processus PHP et deux connexions MySQL : double prêt du même exemplaire et dépassement du quota ; une seule opération réussit dans chaque scénario.
- Éligibilité à l'attribution : compte actif, rôle adhérent et abonnement valide. Le quota de prêt est contrôlé au retrait. Un réservant devenu inéligible est ignoré lors d'une nouvelle attribution ; l'historique est conservé.
- Les 48 heures sont un intervalle réel (DateInterval PT48H), testé lors d'un changement d'heure. Le fuseau métier des dates est Africa/Casablanca.
- Dégradation : montant positif et justification conservée via une migration additive. Perte : prix de remplacement s'il est renseigné. Aucun paiement bancaire.
- Une annulation après départ du transfert ne téléporte pas le document : il reste en transit jusqu'à réception, puis revient dans la disponibilité/file locale.
- La création d'un exemplaire EasyAdmin déclenche l'attribution aux réservations en attente dans la même transaction.
- Aucun rechargement des fixtures ou changement des données existantes. Les nouveaux scénarios sont exercés dans la base MySQL distincte de test.
## 2026-11-30 — Harmonisation et finalisation
- La palette initiale ci-dessus est remplacée par celle de l’accueil validé : Inter, anthracite #2b2f36, orange #f58220. Variables centralisées, texte anthracite sur les boutons orange.
- Navbar/footer partagés ; mise en page professionnelle et EasyAdmin personnalisé, tableaux à défilement local sur mobile.
- Les aperçus de prêt sont indicatifs ; les services transactionnels revérifient les règles et la disponibilité à la validation.
- Le profil autorise nom, prénom et téléphone du seul compte connecté. Email, rôle, activation et mot de passe restent hors du formulaire ; champs supplémentaires rejetés.
- L’en-tête personnel utilise l’abonnement actuellement valide plutôt que celui dont la fin est la plus lointaine.
- Statistiques et import : formules, limites et sources dans STATISTIQUES_ET_IMPORT.md.
- Installation autonome sans montage du code hôte, volumes isolés, secrets locaux, migrations au démarrage et fixtures volontaires seulement sur base vide.
- Serveur de présentation locale ; aucun hébergement Internet ni publication GitHub revendiqué.
## 2026-12-01 — Espace adhérent
Six onglets sans sidebar EasyAdmin, cartes inspirées de la référence Brooklyn et identité MediaLink conservée.
EspaceAdherentRepository regroupe les lectures filtrées par le compte authentifié. Abonnement actuel prioritaire, sinon dernier contrat commencé ou prochain contrat, avec état explicite.
Conditions de prolongation centralisées dans EmpruntService pour éviter une divergence entre bouton et commande.
Changement de mot de passe via UserPassword, confirmation, CSRF, hachage et limite cinq tentatives / quinze minutes ; identifiant de session renouvelé.
Email modifié par le personnel ; seuls nom, prénom et téléphone sont éditables via le profil.
Aucun changement de modèle. L’historique affiche le site actuel de l’exemplaire, car aucun site de prêt historique distinct n’est stocké.

## 2026-12-02 — Vérification des cinq réponses obligatoires avant publication

Les cinq réponses de la section Questions officielles ont été relues et confrontées à l’implémentation. Elles sont complètes ; aucune réponse personnelle n’a été inventée ou remplacée.

| Question | Décision confirmée | Preuve dans la version publiée |
|---|---|---|
| 1. Deux éditions d’un même roman | Une seule œuvre, plusieurs éditions et des exemplaires physiques distincts | Relations ManyToOne de Edition vers Oeuvre et de Exemplaire vers Edition ; fiches et tests bibliographiques |
| 2. Réservation intersite | Autorisée ; choix du site de retrait et création d’un transfert lorsque la copie est ailleurs | ReservationService::reserver/attribuer, TransfertService et testReservationIntersiteDelaiCommenceAReception |
| 3. Début et durée de mise à disposition | 48 heures réelles à compter de la réception effective au site de retrait ; pas pendant le transport | TransfertService::recevoir, date_disponibilite, DateInterval PT48H et tests de réception/expiration/changement d’heure |
| 4. Rôle de Contribution | Relation œuvre–contributeur avec édition optionnelle ; portée Œuvre entière si l’édition est absente | Entité Contribution, formulaire et fiches catalogue ; aucune édition fictive pour une contribution générale |
| 5. Import Open Library | Recherche explicite, aperçu modifiable puis confirmation ; ISBN normalisé, doublons refusés, aucun écrasement | ImportController, OpenLibraryService, ImportCatalogueService et tests API/import/CSV/doublons |

### Collections des deux sites

Les boutons de l’accueil transmettent site au catalogue. Doctrine DBAL/MySQL exclut toute œuvre sans exemplaire dans le site choisi. La disponibilité compte uniquement les exemplaires locaux DISPONIBLE et BON ; le calcul global antérieur est corrigé. Les compteurs des médiathèques utilisent COUNT(DISTINCT o.id), sans dédoublement par édition ou exemplaire.

Recherche, filtres, tri, vues, pagination et réinitialisation conservent le site. Après réception d’un transfert, mediatheque_id et statut sont relus à la requête suivante ; aucun compteur statique ni nouvelle table n’est utilisé. Voir [l’audit détaillé](COLLECTIONS_PAR_MEDIATHEQUE.md).

### Périmètre de cette publication

Publication de la version existante, explicitement demandée après clarification. **Aucune Live Search n’est développée dans cette livraison** ; les recherches conservent leur soumission explicite. Aucun service métier, schéma ou jeu de données n’est modifié pour préparer GitHub.

Derniers résultats : **91 tests, 3 478 assertions et 17 contrôles Chrome réussis** pour les collections publiques. Les contrôles antérieurs de modernisation restent datés dans leurs rapports. Les tests métier utilisent la base dédiée ; les 13 tables de présentation sont inchangées. Les trois comptes de démonstration sont actifs, portent le rôle attendu et acceptent leur mot de passe local initial, vérifié sans le publier.
