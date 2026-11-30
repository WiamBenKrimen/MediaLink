# MediaLink — brouillon de note conceptuelle
**À relire, personnaliser et exporter en PDF d'une page par la candidate.**

Le sujet retenu est la gestion d'un réseau de deux médiathèques. Ma motivation personnelle pour ce choix est à compléter : [motivation réelle de la candidate].

Le besoin distingue le catalogue intellectuel (œuvres et éditions), les supports physiques (exemplaires), les personnes et abonnements, puis les opérations de circulation. Cette séparation permet de gérer plusieurs éditions d'une même œuvre, plusieurs auteurs et le déplacement d'un exemplaire sans perdre son historique.

L'architecture retenue est un monolithe Symfony 7.4 avec Doctrine et MySQL 8. Twig et Bootstrap constituent l'interface. Les opérations sensibles devront être regroupées dans des services transactionnels : emprunt sous quota, réservation FIFO, retour avec attribution, pénalités et transfert. Des index conditionnels MySQL complètent les contrôles applicatifs pour les accès concurrents.

Le travail a commencé par la lecture des sources officielles et des références graphiques, l'installation du squelette et l'initialisation de Git. Le modèle initial a été documenté avant les premières pages. Le catalogue public reprend une recherche centrale, des filtres latéraux et une grille dense ; l'espace personnel doit utiliser des onglets et des cartes d'emprunt compactes.

Codex a été utilisé pour examiner les sources, proposer et écrire le modèle initial, générer les premiers fichiers et exécuter les commandes. Les vérifications réellement exécutées figurent dans le journal. Les motivations personnelles, les enseignements et les validations humaines restent à compléter par la candidate.

Avec une semaine supplémentaire, les priorités envisagées seraient d'approfondir les tests de concurrence, l'accessibilité, les performances sur 8 000 documents et la documentation des procédures d'exploitation. Cette note devra être mise à jour avec les fonctionnalités et résultats effectivement obtenus au moment du rendu.