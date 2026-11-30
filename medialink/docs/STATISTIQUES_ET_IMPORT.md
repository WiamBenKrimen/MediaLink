# Statistiques et import
## Calculs
StatistiqueRepository utilise la connexion Doctrine DBAL et des paramètres liés.
Les KPI décrivent la situation actuelle : œuvres toutes catégories, exemplaires tous statuts, disponibles, adhérents actifs avec abonnement valide aujourd’hui, prêts EN_COURS, prêts EN_COURS dont l’échéance est dépassée, réservations EN_ATTENTE, transferts DEMANDE/EN_TRANSIT et somme MAD des pénalités non payées.
Le fuseau métier est Africa/Casablanca.

La période comprend les deux dates saisies : début inclus à minuit, lendemain de fin exclu. Dix ans au maximum.
Rotation = nombre de prêts initiés pendant la période / nombre actuel d’exemplaires, tous états. Valeur zéro si stock nul. Le stock historique n’est pas reconstitué.
Le classement agrège les prêts par œuvre, sur la période, tous statuts ; départage par identifiant et limite à vingt.
Jamais empruntées = absence de tout prêt dans l’historique, via toutes les éditions/exemplaires. Indépendant de la période ; cent premières par titre.
Les séries mensuelles affichent les mois ayant des prêts. Les répartitions type/site décrivent le stock actuel et non une série historique.
Les tableaux restent lisibles si Chart.js ne se charge pas. Chart.js 4.5.1 est hébergé localement et sa licence est conservée.

## Open Library
Documentation : https://openlibrary.org/dev/docs/api/books et https://openlibrary.org/developers/api.
Books API groupée pour un petit lot demandé par un agent humain ; pas de récolte systématique.
Endpoint fixe HTTPS openlibrary.org/api/books ; paramètres ISBN normalisés, JSON, jscmd=data.
ISBN-10 valide converti en ISBN-13. Vérification de la clé de contrôle côté serveur.
Une requête groupée au maximum par seconde, cache 24 heures par ensemble d’ISBN ; délai d’inactivité 5 s et durée totale 12 s, redirections refusées, réponse plafonnée à 1 Mo.
Le User-Agent identifie le projet pédagogique. Pour une exploitation régulière, ajouter les coordonnées réelles de l’exploitant et enregistrer l’application auprès d’Open Library selon leurs recommandations.
Les couvertures sont construites à partir de l’ISBN sur covers.openlibrary.org ; aucune URL arbitraire n’est téléchargée par le serveur.
Les URL et champs externes sont échappés par Twig. Les appels en tests utilisent MockHttpClient et ne prétendent pas représenter un appel réel à l’API.
La langue peut être absente de la réponse Books API ; saisie manuelle en prévisualisation et signalement dans le rapport de lot.

Import individuel : recherche protégée CSRF, prévisualisation en session, titre/auteurs/éditeur/année/langue modifiables via formulaire validé. ISBN conservé côté serveur. Confirmation explicitement nécessaire.
Import lot : texte ou fichier .csv de 64 Ko, vingt lignes maximum ; ISBN en première colonne, en-tête facultatif, virgule ou point-virgule. Aucun stockage permanent du fichier et aucune interprétation des formules.
Le rapport conserve les ISBN invalides, doublons internes/existants, notices manquantes, erreurs API et imports réussis. Les métadonnées absentes sont signalées.
Chaque notice est une transaction indépendante : les succès sont conservés si une autre ligne échoue.
L’unicité ISBN protège également les imports concurrents. Aucune mise à jour silencieuse de notice et aucun exemplaire physique créé.
Une nouvelle œuvre est créée pour chaque nouvelle notice ; la fusion intellectuelle de deux éditions d’une même œuvre reste une décision de catalogage manuelle dans le back-office, pas une déduction sur le seul titre.
