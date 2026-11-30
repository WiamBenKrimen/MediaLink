# Sidebar du back-office — 1er décembre 2026
Cette évolution concerne uniquement l’organisation et le comportement de la navigation. Aucun contrôleur métier, service, modèle, migration ou paramètre SQL modifié.

## Organisation
Composant Twig commun aux pages EasyAdmin et aux pages de gestion.
Premier niveau : Tableau de bord, Catalogue, Adhérents, Circulation, Outils, Administration.
Sous-menus conformes à la demande, avec les routes existantes. La création d’un prêt reste accessible depuis la liste des emprunts.
Mon profil utilise la fiche utilisateur existante de l’administrateur connecté, sans nouveau parcours d’édition ni nouvelle permission.
Le groupe Administration et les formules sont absents pour le bibliothécaire. Un groupe sans lien autorisé n’est pas rendu. Les vérifications de permissions côté serveur restent inchangées.
Voir le site public, déconnexion POST avec CSRF et identité/rôle sont conservés en bas du panneau.

## Comportement
- Groupes fermés par défaut, sauf celui de la route active, y compris formulaires CRUD.
- Un seul groupe ouvert ; clic ou activation native Entrée/Espace sur le bouton parent.
- Chevron et transition de 180 ms ; prise en compte de prefers-reduced-motion.
- Sidebar 250 px ou 70 px ; préférence de largeur conservée localement, sans conserver artificiellement le groupe d’une ancienne page.
- En mode réduit, icônes avec noms accessibles et infobulles au survol ou au focus. Échap ferme l’infobulle. Cliquer un groupe développe la navigation et l’ouvre.
- Sur mobile, panneau modal avec fond, fermeture par bouton/Échap/fond, focus retenu et rendu au bouton d’ouverture. Navigation cachée rendue inerte.
- Palette #2B2F36, #F58220, #3D4148, #FFFFFF et #ADB2BA, police Inter, icônes linéaires, rayon 3–4 px.

## Vérifications réellement exécutées
- lint:twig : 33 templates valides.
- Syntaxe JavaScript contrôlée pour la sidebar et les scripts de vérification.
- scripts/verifier-sidebar.mjs exécuté dans Chrome sur http://localhost:8088.
- Six entrées principales pour l’administrateur ; tous les groupes fermés au tableau de bord.
- Ouverture au clic et au clavier, exclusivité, route active et restauration après actualisation vérifiées.
- Largeur réduite mesurée à 70 px ; infobulle liée avec aria-describedby vérifiée au focus.
- Vingt et un liens réels du composant répondent HTTP 200 sous le compte administrateur.
- EasyAdmin et gestion contrôlés aux résolutions 1920×1080, 1440×900, 1024×768, 768×1024 et 390×844, sans débordement.
- Mode mobile : role dialog, aria-modal, maintien du focus, Échap, retour du focus et fermeture par fond vérifiés.
- Bibliothécaire : menus interdits absents ; accès direct à /admin/utilisateur toujours refusé HTTP 403.
- Aucune exception JavaScript. Quatorze captures réalisées ; rendus normal, réduit et mobile inspectés.
- Résultat local : var/captures/validation-sidebar.json ; journal var/validation-sidebar.log. Captures hors Git.

Les vérifications de cette évolution utilisent des lectures et des connexions existantes : aucune opération métier ni modification MySQL, aucune recharge des fixtures et aucune suppression de volume.
La suite métier complète n’a pas été relancée pour cette évolution limitée à la navigation ; son précédent résultat reste documenté séparément.

## Fichiers principaux
templates/components/sidebar.html.twig, _sidebar_icons.html.twig, templates/bundles/EasyAdminBundle/layout.html.twig, templates/layouts/gestion.html.twig, public/styles/sidebar-admin.css, public/scripts/sidebar-admin.js et scripts/verifier-sidebar.mjs.
Les anciens scripts verifier-gestion.mjs et verifier-final.mjs reconnaissent le nouveau panneau mobile.
