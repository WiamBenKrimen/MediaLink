# Préparation de publication publique
Le dépôt local est initialisé et les commits sont réels. Aucune publication distante n’est effectuée.
Avant publication : relire la note conceptuelle et les traces, compléter les motivations et les trois enseignements personnels, vérifier le nom public du dépôt.

Fichiers exclus : references/, vendor/, var/, .env.local et .env.*.local. Les références officielles et les données MySQL ne sont pas livrées.
Les fixtures sont fictives ; ne pas ajouter de sauvegarde contenant des personnes réelles.
Les secrets ne doivent jamais être ajoutés, y compris dans un historique ou une capture.

Depuis la racine, après création d’un dépôt vide dans le compte souhaité :
~~~powershell
git remote add origin https://github.com/VOTRE_COMPTE/MediaLink.git
git push -u origin main
~~~
Remplacer le compte et vérifier la destination avant exécution. Si origin existe, examiner git remote -v avant toute modification.
Le dépôt peut ensuite être rendu public sur GitHub après vérification des fichiers et de l’historique.
Conserver les licences des bibliothèques, de la police et les crédits photographiques.
