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

### Réponses argumentées aux cinq questions officielles

Je reprends ci-dessous le libellé complet des questions de la section « Questions à trancher » du fichier officiel `md/sujet-4-mediatheque.md`. Je développe les décisions déjà consignées dans l’analyse initiale et dans la matrice de vérification ci-dessus, en les reliant à l’implémentation existante.

#### 1. Identité de l’œuvre et différences entre éditions

**Question officielle complète.** « Deux éditions d'un même roman sont-elles la même œuvre ? »

**Réponse claire.** Oui. J’ai choisi de rattacher deux éditions d’un même roman à une seule `Oeuvre`, car elles partagent un contenu intellectuel. Je distingue cette œuvre de sa publication, représentée par `Edition`, et de chaque support physique détenu par le réseau, représenté par `Exemplaire`.

**Décision fonctionnelle.** Je conserve une fiche commune pour l’œuvre, puis des informations propres à chaque édition : ISBN éventuel, éditeur, langue, année et couverture. Je rattache chaque exemplaire à son édition et à sa médiathèque. Un prêt porte donc sur une copie physique précise ; une réservation porte sur l’œuvre et peut être satisfaite par l’un de ses exemplaires éligibles. Je n’assimile pas deux exemplaires du même ouvrage à deux œuvres différentes.

**Choix de modélisation et d’implémentation.** J’ai retenu une relation `ManyToOne` de `Edition` vers `Oeuvre`, puis de `Exemplaire` vers `Edition`. L’ISBN est une propriété de l’édition, pas l’identifiant de l’œuvre. Je le normalise et je contrôle sa validité ; un ISBN-10 valide peut être converti en ISBN-13 pour la détection des doublons. Dans les fiches professionnelles, je regroupe les éditions sous l’œuvre et les exemplaires sous leur édition. Dans `ReservationService::attribuer`, je recherche les copies à partir de `e.oeuvre_id`, ce qui permet de considérer les éditions rattachées à la même œuvre.

**Justification du choix.** J’évite ainsi de dupliquer le contenu bibliographique commun tout en conservant les différences de publication et la traçabilité des supports. Je peux connaître le stock d’un roman dans le réseau sans perdre l’ISBN ou la localisation de la copie effectivement prêtée. Ce modèle n’implique pas un rapprochement automatique des notices importées : je distingue la capacité à rattacher plusieurs éditions à une œuvre du fonctionnement concret de l’import, décrit dans la cinquième réponse.

**Références au code et aux tests existants.**

- Je m’appuie sur les entités [Oeuvre](../src/Entity/Oeuvre.php), [Edition](../src/Entity/Edition.php), [Exemplaire](../src/Entity/Exemplaire.php) et [Reservation](../src/Entity/Reservation.php), ainsi que sur [FicheBibliographiqueRepository](../src/Repository/FicheBibliographiqueRepository.php) et [ReservationService](../src/Service/ReservationService.php).
- Je retrouve le contrôle de normalisation dans `ValidationMetierTest::testIsbn10NormaliseEtConvertiEnIsbn13`, dans [ValidationMetierTest.php](../tests/Unit/ValidationMetierTest.php).
- Je référence `FichesBibliographiquesTest::testFichesEtRelationsUtilisentLesDonneesMySql`, dans [FichesBibliographiquesTest.php](../tests/Functional/FichesBibliographiquesTest.php), pour les fiches, les liens entre objets et les relations présélectionnées lors de la création d’une édition ou d’un exemplaire.

#### 2. Réservation d’un document situé dans l’autre médiathèque

**Question officielle complète.** « Un adhérent peut-il réserver un document disponible uniquement dans l'autre site ? »

**Réponse claire.** Oui. J’ai retenu la réservation intersite : l’adhérent peut réserver une œuvre même si son exemplaire disponible se trouve uniquement dans l’autre médiathèque. Je lui fais choisir une médiathèque de retrait ; je ne transforme pas pour autant cette réservation en prêt immédiat.

**Décision fonctionnelle.** Je conserve une file d’attente pour l’œuvre, ordonnée par date de réservation puis par identifiant. Lorsqu’une copie peut être attribuée au premier réservant éligible, je privilégie un exemplaire disponible dans son site de retrait. Si la copie retenue est située ailleurs, je crée un transfert et je maintiens la réservation dans l’état `ATTRIBUEE` pendant l’acheminement. Le document devient retirable après sa réception effective, sous réserve des contrôles d’éligibilité existants.

**Choix de modélisation et d’implémentation.** J’enregistre le choix de retrait dans `Reservation.mediatheque_retrait_id`. `ReservationService::reserver` contrôle la demande et appelle `ReservationService::attribuer` dans le cadre de `TransactionMetier`. L’attribution sélectionne une copie `DISPONIBLE` et en état `BON`, hors transfert actif. Pour une attribution intersite, je relie le `Transfert` à la réservation et à l’exemplaire, avec une médiathèque de départ et une d’arrivée ; l’exemplaire passe en `EN_TRANSIT`. Je confie ensuite les transitions de départ et de réception à `TransfertService`.

**Justification du choix.** Je traite les deux établissements comme un réseau commun tout en respectant la localisation réelle des supports. Le suivi séparé de la réservation et du transfert permet de conserver la priorité FIFO sans annoncer à l’adhérent qu’un document en transport est déjà disponible au retrait. Je garde les contrôles d’abonnement et de compte pour l’attribution ; le quota de prêt reste contrôlé au moment de l’emprunt. Si une réservation est annulée après le départ, je ne déplace pas artificiellement le document : il reste en transit jusqu’à réception.

**Références au code et aux tests existants.**

- Je m’appuie sur [Reservation](../src/Entity/Reservation.php), [Transfert](../src/Entity/Transfert.php), [ReservationService](../src/Service/ReservationService.php), [TransfertService](../src/Service/TransfertService.php), [AbonnementService](../src/Service/AbonnementService.php) et [TransactionMetier](../src/Service/TransactionMetier.php).
- Je référence `CirculationTest::testReservationIntersiteDelaiCommenceAReception` et `CirculationTest::testAnnulationPendantTransportLibereSeulementAReception`, dans [CirculationTest.php](../tests/Integration/CirculationTest.php), pour le transport, la réception et l’annulation pendant l’acheminement.
- Je référence également `CirculationTest::testRetourFifoEtReservationPrioritaire`, dans ce même fichier, pour l’ordre d’attribution et la priorité du réservant sur une nouvelle demande de prêt.

#### 3. Durée de mise de côté d’un document réservé

**Question officielle complète.** « Combien de temps un document réservé reste-t-il mis de côté une fois revenu ? »

**Réponse claire.** J’ai retenu une durée de **48 heures réelles**, à compter du moment où le document est effectivement mis à disposition dans la médiathèque de retrait. Pour un retour local, je prends comme point de départ l’attribution de la copie disponible ; pour un transfert intersite, je prends sa réception effective. Je ne fais courir aucun délai de retrait pendant le transport.

**Décision fonctionnelle.** Je réserve cet intervalle au bénéficiaire pour lui laisser le temps de retirer le document, puis je rends possible son attribution au suivant. Lorsque la réservation arrive à échéance sans retrait, le traitement d’expiration la passe en `EXPIREE`, libère la copie selon sa situation et relance l’attribution à la file. Je conserve l’historique de la réservation et je ne remplace pas une expiration par une suppression.

**Choix de modélisation et d’implémentation.** J’utilise `date_disponibilite` et `date_expiration` sur `Reservation`. `ReservationService::attribuer` les renseigne pour une disponibilité locale ; lors d’une attribution intersite, je les laisse nulles pendant le transport. `TransfertService::recevoir` les initialise lorsque la réception rend la réservation `DISPONIBLE`. Je calcule l’échéance avec `DateInterval('PT48H')` à partir de `HorlogeMetier`, dans le fuseau `Africa/Casablanca`. `ReservationService::expirer` traite les réservations disponibles dont l’échéance est atteinte ; la commande d’expiration est exécutée périodiquement par le service Docker prévu à cet effet.

**Justification du choix.** J’ai choisi de ne pas faire supporter à l’adhérent le temps nécessaire au transport entre les établissements. L’intervalle de 48 heures offre une règle commune aux deux sites et permet à la file de progresser lorsqu’un retrait n’a pas lieu. J’utilise un intervalle réel plutôt que l’expression « deux jours » pour conserver exactement 48 heures lors d’un changement d’heure. Je distingue l’échéance enregistrée de son traitement périodique : l’expiration est prise en charge par l’exécution de la commande, prévue chaque minute.

**Références au code et aux tests existants.**

- Je m’appuie sur [ReservationService](../src/Service/ReservationService.php), [TransfertService](../src/Service/TransfertService.php), [HorlogeMetier](../src/Service/HorlogeMetier.php) et le script [expirer-reservations.sh](../docker/expirer-reservations.sh).
- Je référence `CirculationTest::testReservationIntersiteDelaiCommenceAReception`, dans [CirculationTest.php](../tests/Integration/CirculationTest.php) : le test avance l’horloge de 72 heures pendant le transport, vérifie l’absence d’expiration, puis contrôle l’échéance calculée après réception.
- Je référence `CirculationTest::testDelaiDeRetraitEst48HeuresReellesAuChangementDHeure` et `CirculationTest::testAnnulationEtExpirationAttribuentAuSuivant`, dans ce même fichier, pour la durée exacte et la reprise de la file après expiration.

#### 4. Auteurs multiples, traducteurs et illustrateurs

**Question officielle complète.** « Comment représenter les auteurs multiples, les traducteurs, les illustrateurs ? »

**Réponse claire.** J’ai choisi de représenter chaque personne par un `Contributeur` et chaque participation par une `Contribution` portant un rôle. Je peux ainsi associer plusieurs auteurs à une œuvre sans stocker une liste de noms dans un champ unique, et distinguer l’auteur de l’œuvre d’un traducteur ou d’un illustrateur intervenant sur une édition précise.

**Décision fonctionnelle.** Je rattache le rôle `AUTEUR` à l’œuvre entière. Je rattache les rôles `TRADUCTEUR` et `ILLUSTRATEUR` à une édition de cette œuvre. Une même personne peut donc participer à plusieurs documents, ou intervenir avec des rôles distincts. Lorsqu’aucune édition n’est associée à une contribution générale, je présente sa portée comme « Œuvre entière » dans l’interface.

**Choix de modélisation et d’implémentation.** J’ai retenu `Contribution` comme entité d’association entre `Contributeur` et `Oeuvre`, avec `roleContributeur` et une relation `Edition` optionnelle. La validation `Contribution::verifierCoherence` contrôle que l’édition choisie appartient à l’œuvre concernée et que la portée correspond aux règles des rôles `AUTEUR`, `TRADUCTEUR` et `ILLUSTRATEUR`. Pour éviter les doublons de contribution, je conserve `UniqueEntity` ainsi que la contrainte `uniq_contribution_portee`. La colonne générée `portee_id`, fondée sur `COALESCE(edition_id, 0)`, permet à la contrainte MySQL de traiter aussi la portée sans édition. Je conserve cette colonne dans le mapping Doctrine, sans écriture directe de sa valeur.

**Justification du choix.** Je sépare l’identité d’une personne du rôle qu’elle tient dans un document. Cette organisation conserve la multiplicité des auteurs, permet de réutiliser un contributeur et évite d’attribuer à toutes les éditions une traduction ou une illustration qui n’en concerne qu’une. L’édition facultative permet de décrire les deux niveaux de portée sans créer d’édition artificielle ; les contrôles de cohérence empêchent de relier une contribution à une édition étrangère à l’œuvre.

**Références au code et aux tests existants.**

- Je m’appuie sur [Contributeur](../src/Entity/Contributeur.php), [Contribution](../src/Entity/Contribution.php), [ContributionCrudController](../src/Controller/Admin/ContributionCrudController.php) et [FicheBibliographiqueRepository](../src/Repository/FicheBibliographiqueRepository.php).
- Je référence `FichesBibliographiquesTest::testFichesEtRelationsUtilisentLesDonneesMySql`, dans [FichesBibliographiquesTest.php](../tests/Functional/FichesBibliographiquesTest.php), pour la consultation des fiches et des relations enregistrées.
- Je référence `CatalogueFinalTest::testLesVingtPagesEtPreselection`, dans [CatalogueFinalTest.php](../tests/Functional/CatalogueFinalTest.php), pour l’accès aux pages de création, de détail et de modification des cinq entités, dont `Contributeur` et `Contribution`. Je cite ce test pour les parcours d’interface qu’il vérifie, sans le présenter comme un test unitaire de toutes les combinaisons de rôle et de portée.

#### 5. Métadonnées Open Library incomplètes ou différentes du catalogue

**Question officielle complète.** « Que faire quand Open Library renvoie des données incomplètes ou différentes de celles du catalogue ? »

**Réponse claire.** J’ai retenu Open Library comme une source d’aide à la saisie, sans lui donner le droit d’écraser automatiquement une notice existante. Pour un import à l’unité, je propose au bibliothécaire une prévisualisation modifiable qu’il doit confirmer. Je conserve les données inconnues comme absentes plutôt que d’en inventer, et je refuse une réponse inexploitable, notamment lorsqu’aucun titre utilisable n’est fourni.

**Décision fonctionnelle.** Si les métadonnées sont incomplètes, je permets de corriger ou compléter les champs de l’aperçu ; les informations facultatives peuvent rester non renseignées. Si le même ISBN existe déjà dans le catalogue, je refuse l’import en doublon et je laisse la notice locale intacte, même si la source externe renvoie un autre titre ou un autre éditeur. Pour les petits lots explicitement demandés, je produis un rapport par ISBN : import, doublon, absence de données, donnée invalide ou erreur du fournisseur. Je ne promets pas une correction manuelle préalable de chaque notice d’un lot : les ISBN valides et absents peuvent être importés par ce parcours, puis les champs manquants sont signalés.

**Choix de modélisation et d’implémentation.** Je confie à `OpenLibraryService` la normalisation et la validation des ISBN, la requête vers l’API Books, les limites d’appel et le cache de 24 heures. Dans `ImportController`, je conserve l’aperçu en session et j’expose les champs modifiables avant confirmation de l’import unitaire. `ImportCatalogueService::importer` revalide les métadonnées, contrôle l’ISBN et effectue les insertions dans une transaction ; il traite également une collision avec la contrainte d’unicité comme un doublon. Je limite les lots à vingt ISBN et les listes ou fichiers CSV à 64 Ko. Je ne crée aucun exemplaire physique par import bibliographique.

**Justification du choix.** J’ai choisi de protéger les corrections locales et de laisser le contrôle bibliographique au personnel. La normalisation rapproche les représentations ISBN-10 et ISBN-13 d’une même édition, tandis que le contrôle d’unicité évite un remplacement silencieux de données. Je distingue toutefois ce contrôle d’un rapprochement complet des œuvres : le service actuel crée une nouvelle `Oeuvre` et son `Edition` lorsqu’il accepte un nouvel ISBN ; il ne fusionne pas automatiquement deux œuvres sur la base de leur titre. Les erreurs HTTP, réponses invalides et délais dépassés sont signalés, sans annoncer un import réussi. Les limites de lot et le cache réduisent les appels externes sans transformer des données manquantes en informations supposées.

**Références au code et aux tests existants.**

- Je m’appuie sur [OpenLibraryService](../src/Service/OpenLibraryService.php), [ImportCatalogueService](../src/Service/ImportCatalogueService.php), [ImportController](../src/Controller/ImportController.php) et le formulaire d’aperçu dans [import.html.twig](../templates/gestion/import.html.twig).
- Je référence `OpenLibraryTest::testNormalisationEtCsv`, `testRequeteFixeGroupeeEtCache`, `testNoticeAbsente`, `testHttpIndisponible`, `testJsonInvalide`, `testLimiteLot`, `testTimeout` et `testReponseTropVolumineuse`, dans [OpenLibraryTest.php](../tests/Unit/OpenLibraryTest.php). Ces tests utilisent des réponses HTTP contrôlées ; je ne les présente pas comme des appels réels au fournisseur.
- Je référence `FinalisationTest::testImportEtDoublonSansEcrasement`, dans [FinalisationTest.php](../tests/Integration/FinalisationTest.php), pour l’import en base, le refus d’un doublon sans écrasement et l’absence de création d’exemplaires physiques.

### Collections des deux sites

Les boutons de l’accueil transmettent site au catalogue. Doctrine DBAL/MySQL exclut toute œuvre sans exemplaire dans le site choisi. La disponibilité compte uniquement les exemplaires locaux DISPONIBLE et BON ; le calcul global antérieur est corrigé. Les compteurs des médiathèques utilisent COUNT(DISTINCT o.id), sans dédoublement par édition ou exemplaire.

Recherche, filtres, tri, vues, pagination et réinitialisation conservent le site. Après réception d’un transfert, mediatheque_id et statut sont relus à la requête suivante ; aucun compteur statique ni nouvelle table n’est utilisé. Voir [l’audit détaillé](COLLECTIONS_PAR_MEDIATHEQUE.md).

### Périmètre de cette publication

Publication de la version existante, explicitement demandée après clarification. **Aucune Live Search n’est développée dans cette livraison** ; les recherches conservent leur soumission explicite. Aucun service métier, schéma ou jeu de données n’est modifié pour préparer GitHub.

Derniers résultats : **91 tests, 3 478 assertions et 17 contrôles Chrome réussis** pour les collections publiques. Les contrôles antérieurs de modernisation restent datés dans leurs rapports. Les tests métier utilisent la base dédiée ; les 13 tables de présentation sont inchangées. Les trois comptes de démonstration sont actifs, portent le rôle attendu et acceptent leur mot de passe local initial, vérifié sans le publier.
