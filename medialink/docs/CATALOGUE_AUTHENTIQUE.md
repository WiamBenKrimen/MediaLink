# Catalogue authentique — validation du 2 décembre 2026

## Résultat réellement appliqué

| Indicateur | Catalogue public | Base totale, historique conservé |
|---|---:|---:|
| Œuvres | 300 | 600 |
| Livres | 200 | — |
| Bandes dessinées | 60 | — |
| DVD | 40 | — |
| Éditions | 300 | 700 |
| Exemplaires | 900 | 1 700 |
| Couvertures HTTP/MIME/dimensions validées | 282 | — |
| Taux de couverture | **94 %** | — |
| Anciennes œuvres synthétiques archivées | 300 | 300 |
| Anciens emprunts conservés | 500 | 500 |
| Prêts retournés ajoutés pour la démonstration | 5 | 5 |
| Réservations antérieures conservées | 2 | 2 |

L’objectif de 95 % n’est **pas atteint**. Tous les livres et BD ont une image validée ; 22 DVD sur 40 ont une affiche identifiée, avec attribution. Dix-huit DVD gardent le secours MediaLink. Trois autres affiches repérées lors de la préparation ont été écartées après des réponses HTTP 429. Aucune image d’un remake, d’un autre film, d’une compilation différente ou explicitement générée par IA n’a été utilisée pour combler un manque.

Les dates d’acquisition des nouveaux exemplaires correspondent à leur enregistrement lors de l’importation. Les dates des anciens exemplaires sont laissées inconnues. Les 900 nouveaux exemplaires et les cinq prêts retournés sont un scénario de démonstration : ils ne constituent pas la preuve d’achats ou d’une activité historique réelle.

## Préservation et audit

Les fixtures initiales créaient 300 œuvres à partir de dix sujets et dix compléments, parfois avec un numéro de cycle, 150 auteurs de démonstration et trois éditeurs fictifs. Les 400 éditions avaient un ISBN nul et aucune couverture. Aucun ISBN fictif n’a été ajouté pendant cette mission ; les ISBN du nouveau manifeste passent le contrôle de somme.

L’archivage exige simultanément la description exacte des fixtures, un éditeur de démonstration reconnu et une contribution à un auteur de démonstration. Aucun titre réel n’est renommé ou supprimé. Les 400 anciennes éditions et 800 anciens exemplaires restent attachés à leurs œuvres et emprunts d’origine. Les empreintes des emprunts, réservations, pénalités et transferts antérieurs ont été comparées avant validation de la transaction.

Les retours et les réservations déjà acceptées continuent après archivage ; les nouvelles réservations sur ces œuvres sont refusées. Les anciennes fiches restent consultables uniquement par les bibliothécaires et les adhérents concernés par leur historique ; elles ne réapparaissent pas dans le catalogue public.

La sauvegarde SQL pré-import est locale, hors Git : **backup-2026-12-02T16-26-01.111Z.sql**, 259 309 octets. SHA-256 : **63daceac8a821ca90e8a52e5d48b92b7f606c829383bc1bfc49abbc5ad9921be**. Elle a été copiée dans le volume /app/var avec son empreinte. Une première sauvegarde avait aussi été réalisée avant les migrations. Aucun volume n’a été supprimé, aucune base existante réinitialisée et aucune fixture de la base active ou de test existante rechargée.

## Sources et limites bibliographiques

- [Open Library — API](https://openlibrary.org/developers/api) : recherches groupées et édition identifiée pour chaque livre et BD ; titre, contributeurs, ISBN, éditeur, année et langue proviennent de cette même référence d’édition.
- [BnF — SRU](https://api.bnf.fr/api-sru-catalogue-general) : notices d’éditions effectivement décrites comme DVD vidéo ; date de publication de l’édition, éditeur, langues, durée/support et EAN lorsqu’ils sont fournis. Les DVD ne reçoivent aucun ISBN de livre.
- [Open Library — couvertures](https://openlibrary.org/dev/docs/api/covers) : URL directe du fournisseur, identifiant de couverture rattaché à l’édition, avec default=false ; aucun fichier ajouté au dépôt.
- [Wikimedia Commons](https://commons.wikimedia.org/) : affiches avec correspondance du film revue, page source, auteur et licence conservés dans chaque notice et affichés sur sa fiche. Une affiche de cinéma n’est pas présentée comme la jaquette d’une édition DVD.

Le manifeste commité est resources/catalogue/catalogue.json ; le bilan de sélection est selection-report.json. Les réponses de préparation et les images d’inspection restent dans var/catalogue/, hors Git. Les informations absentes ne sont pas inventées : certaines notices n’ont pas de résumé, de genre ou d’année de sortie du film distincte de l’année de l’édition DVD. Le rapprochement intellectuel des traductions reste dépendant des identifiants et de la qualité des catalogues sources ; la déduplication technique ne constitue pas une expertise bibliographique exhaustive.

La sélection a écarté **36 doublons candidats** (références, ISBN, titres/contributeurs ou images identiques). L’import initial a trouvé zéro ISBN déjà présent. La seconde exécution a reconnu **300 éditions existantes**, créé zéro œuvre, zéro édition et zéro exemplaire, et n’a rien réarchivé.

## Commande et exploitation

Depuis medialink/, Docker démarré :

~~~powershell
node scripts/backup-catalogue.mjs
# Contrôle réseau facultatif depuis Windows ; le CLI peut aussi le faire lui-même.
node scripts/verify-catalogue-covers.mjs resources/catalogue/catalogue.json
node scripts/sync-catalogue-cache.mjs
docker compose --env-file .env.local exec -T app php bin/console app:catalogue:import-real --dry-run --archive-synthetic
docker compose --env-file .env.local exec -T app php bin/console app:catalogue:import-real --archive-synthetic --backup var/catalogue/backup-DATE.sql
~~~

Le nom de sauvegarde est celui retourné par le script, pas le littéral backup-DATE.sql. /app/var est un volume Docker distinct de var/ sur Windows : les scripts de sauvegarde et de synchronisation gèrent ce transfert explicitement.

Options : --source pour un autre manifeste vérifié ; --refresh-covers pour refaire les contrôles réseau ; --demo-loans pour ajouter volontairement cinq prêts retournés au plus, sur les nouveaux exemplaires seulement. Cette dernière option n’ajoute rien lors d’une relance sans nouveaux exemplaires.

La commande verrouille les importations concurrentes, valide toutes les notices avant toute écriture SQL, exige une sauvegarde récente vérifiable, puis applique les changements en transaction. Les ISBN et références sources sont uniques ; les contributeurs existants sont réutilisés. Une couverture nouvellement validée peut compléter une édition déjà importée sans la dupliquer. Les erreurs réseau et couvertures indisponibles figurent dans le rapport. Le cache de contrôle dure sept jours ; les appels sont espacés. Les rapports JSON sont produits dans /app/var/catalogue/ et peuvent être récupérés avec docker compose cp. Une sauvegarde s’utilise pour une restauration décidée explicitement ; la commande ne restaure et ne purge jamais automatiquement.

## Vérifications exécutées

- Import réel après dry-run et sauvegarde ; 300 créations d’œuvres, 300 éditions, 900 exemplaires, 300 archivages ciblés.
- Relance réelle : 300 doublons reconnus, zéro nouvelle création et zéro archivage.
- Suite PHPUnit : **72 tests, 3 081 assertions**, incluant dry-run sans écriture, sauvegarde obligatoire, idempotence, conservation des historiques, contrôle des images, manifeste bibliographique et réservation/retour après archivage.
- Schéma Doctrine synchronisé, conteneur valide et 39 templates Twig valides.
- Installation de fixtures sur une nouvelle base isolée : **300 œuvres, 300 éditions, 800 exemplaires, 500 emprunts**, sans données synthétiques bibliographiques. La base active et la base de test habituelle n’ont pas été rechargées.
- Chrome : accueil, recherche « Boîte », fiche et source bibliographique, filtres livre/BD/DVD, auteur et site, ainsi que largeur mobile sans débordement. Les dix couvertures de l’accueil ont été observées chargées avec des réponses HTTP 200 ; les serveurs externes peuvent cependant ralentir ou rendre intermittents les contrôles suivants. Aucun changement du hero, de la navbar, des grilles, des polices ou du footer.
- Captures locales : var/captures/catalogue-authentique-accueil.png et catalogue-authentique-grille.png. Rapports : var/catalogue/import-first.json, import-rerun.json, plan-final.json, browser-validation.json et browser-network-final.json. Les résultats réels priment sur les délais des tests réseau.

## DVD restant sans image validée et utilisable

| Film / édition | Source |
|---|---|
| Interstellar | [Notice BnF](https://catalogue.bnf.fr/ark:/12148/cb44308556g) |
| Inception | [Notice BnF](https://catalogue.bnf.fr/ark:/12148/cb42378615b) |
| Titanic | [Notice BnF](https://catalogue.bnf.fr/ark:/12148/cb400778077) |
| Le roi lion : édition collector | [Notice BnF](https://catalogue.bnf.fr/ark:/12148/cb399057996) |
| Le voyage de Chihiro | [Notice BnF](https://catalogue.bnf.fr/ark:/12148/cb46992966m) |
| Intouchables | [Notice BnF](https://catalogue.bnf.fr/ark:/12148/cb465194746) |
| Les choristes | [Notice BnF](https://catalogue.bnf.fr/ark:/12148/cb39262874f) |
| Le fabuleux destin d'Amélie Poulain | [Notice BnF](https://catalogue.bnf.fr/ark:/12148/cb42284376s) |
| La ligne verte | [Notice BnF](https://catalogue.bnf.fr/ark:/12148/cb38518852x) |
| The Truman show | [Notice BnF](https://catalogue.bnf.fr/ark:/12148/cb385045209) |
| Oppenheimer | [Notice BnF](https://catalogue.bnf.fr/ark:/12148/cb47380958d) |
| La marche de l'empereur | [Notice BnF](https://catalogue.bnf.fr/ark:/12148/cb40119870d) |
| Ali Zaoua, prince de la rue | [Notice BnF](https://catalogue.bnf.fr/ark:/12148/cb38594025h) |
| Nosferatu | [Notice BnF](https://catalogue.bnf.fr/ark:/12148/cb40930581v) |
| Bicycles thieves | [Notice BnF](https://catalogue.bnf.fr/ark:/12148/cb438048729) |
| Les 400 coups | [Notice BnF](https://catalogue.bnf.fr/ark:/12148/cb38607687r) |
| Gandahar | [Notice BnF](https://catalogue.bnf.fr/ark:/12148/cb40944607w) |
| Le château ambulant | [Notice BnF](https://catalogue.bnf.fr/ark:/12148/cb469929925) |

Une clé TMDB ou des jaquettes dont les droits sont établis permettraient de compléter les films récents. Aucune clé n’est intégrée au dépôt. Les jaquettes devraient être vérifiées et attribuées avant leur ajout ; le seuil de 95 % ne sera déclaré atteint qu’après ce contrôle réel.
