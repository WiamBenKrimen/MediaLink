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