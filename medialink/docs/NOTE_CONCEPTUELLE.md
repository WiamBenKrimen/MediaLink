# MediaLink — note conceptuelle à valider
Sujet 4 · PFE Challenge EMC 2026 · Proposition à personnaliser avant remise.

**Motivation personnelle.** [À compléter par la candidate : raison réelle du choix du sujet et expérience concernée.]

**Besoin et modèle.** Un catalogue commun relie deux médiathèques. L’œuvre décrit le contenu intellectuel ; l’édition porte l’ISBN et la publication ; l’exemplaire représente le support physique. Les contributions distinguent les auteurs de l’œuvre et les intervenants d’une édition. Les abonnements définissent quotas et durées ; l’historique conserve prêts, réservations, transferts et pénalités.

**Architecture et règles.** Symfony 7.4, Doctrine et MySQL 8.4 forment un monolithe, avec Twig, Bootstrap et EasyAdmin. Des services transactionnels vérifient abonnement, quota, disponibilité et priorité FIFO. Verrous ordonnés et contraintes MySQL empêchent les doubles prêts. Une réservation intersite déclenche un transfert et le délai réel de 48 heures commence à la disponibilité. Les retours attribuent le document au prochain réservant éligible. Les données personnelles sont protégées par rôles, voter, CSRF, hachage et limitation de connexion.

**Produit livré.** Catalogue public, espace adhérent, gestion du réseau, prêts/retours dédiés, prolongations, pénalités et paiements enregistrés. L’identité anthracite/orange reprend l’accueil validé. Les statistiques utilisent les prêts réels ; Open Library fournit un aperçu modifiable et des petits lots sans écrasement. Une installation Docker isolée applique les migrations ; les fixtures restent volontaires.

**Méthode et IA.** Codex a servi à lire les sources, écrire et corriger le code, exécuter les tests et examiner les captures réelles. Le journal conserve les actions et résultats, sans secrets. Les vérifications automatisées utilisent une base MySQL distincte et des processus concurrents ; elles ne remplacent pas la validation personnelle de la candidate.

**Suite envisagée.** Hébergement HTTPS avec serveur de production, sauvegardes, supervision, mesures de charge et audit d’accessibilité approfondi. La note et trois enseignements humains doivent être validés personnellement avant remise.
