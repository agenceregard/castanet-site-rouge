# Site ACR : installation du thème WordPress sur Hostinger

Thème « Avenir Castanéen Rugby » v1.0 (fichier `theme-acr-v1.0.zip`), réalisé par Regard à partir de la maquette v3 validée par le club.

## 1. Préparer un site d'aperçu (sans toucher au site actuel)

1. Dans hPanel, créer un site WordPress sur un sous-domaine d'aperçu (ex. `apercu.<domaine>` ou le domaine temporaire Hostinger). Langue : français. Fuseau horaire : Paris.
2. Le site Wix actuel et le domaine chez OVH ne bougent pas pendant cette phase.

## 2. Installer le thème

1. Tableau de bord WordPress › Apparence › Thèmes › Ajouter › Téléverser : choisir `theme-acr-v1.0.zip`, puis Activer.
2. Réglages › Permaliens : choisir « Titre de la publication », puis Enregistrer.
3. Menu **Réglages ACR** › bouton **Installer le contenu de départ**. Il crée en une fois :
   - les pages et sous-pages du menu de Jean-Marc (Le club, Nos équipes, Académie, CEL, École de rugby, Partenaires, Nous rejoindre, mentions légales, confidentialité) ;
   - les 4 menus (gauche, droite, barre du haut, pied de page) ;
   - les 66 partenaires avec leurs logos et leurs niveaux ;
   - les équipes (Fédérale 2, 2B, juniors, cadets, CEL) ;
   - les catégories d'articles, 6 articles d'exemple et 5 brèves d'exemple (à remplacer avant la mise en ligne).
   Le bouton peut être relancé sans risque : il ne recrée jamais ce qui existe déjà.
4. Réglages ACR : vérifier les liens (boutique, don, « Nous rejoindre »), les e-mails et le téléphone, et renseigner les **contacts par sujet** (inscriptions, école de rugby, équipes, bénévolat) quand le club les aura donnés.

## 3. Résultats FFR (automatiques)

- Le thème lit toutes les heures les pages publiques Mon Club House du club (calendrier et classements) pour les 6 équipes : Fédérale 2, Fédérale 2B, juniors nationaux et régionaux, cadets nationaux et régionaux.
- Logos des clubs : téléchargés automatiquement sur le site (dossier `uploads/acr-ffr`), en version détourée quand la FFR la propose. Un nouvel adversaire est récupéré à la synchro suivante, chaque logo est retéléchargé chaque jour, et un logo changé à la FFR est remplacé tout seul. Rien à faire à la main.
- Bouton **Mettre à jour les résultats maintenant** dans Réglages ACR pour un premier chargement.
- Pour une mise à jour fiable même sans visite : hPanel › Avancé › Tâches Cron, toutes les 15 minutes :
  `wget -q -O - https://<adresse-du-site>/wp-cron.php?doing_wp_cron >/dev/null 2>&1`
- Si la FFR ne répond plus, le site garde les dernières données valides et affiche leur date. Renseigner « E-mail prévenu si la FFR ne répond plus » pour recevoir une alerte (au plus une par jour, après 12 h sans mise à jour).

## 4. Assistant du site (bulle de questions)

Réglages ACR › **Assistant**.

- **Désactivé** : aucune bulle.
- **Aperçu** (réglage par défaut) : la bulle n'apparaît que pour les personnes connectées et pour celles qui ont ouvert le **lien d'aperçu** (à envoyer aux testeurs du club, valable 30 jours sur leur appareil, renouvelable). En aperçu, chaque réponse signale en rouge ce qu'il faut encore compléter sur le site.
- **En ligne** : bulle visible par tous. Les mentions « à compléter » ne sont plus montrées aux visiteurs.

Il répond à partir des pages du site, des actualités, des partenaires, des contacts et des données FFR, sans service extérieur ni clé d'API. Quand une information manque, il renvoie vers le contact prévu pour le sujet. La page Assistant montre aussi un tableau « Ce que l'assistant sait déjà » (une question de contrôle par sujet), une zone de test et le journal des dernières questions, sans adresse IP.

## 5. Ajouter du contenu au quotidien

- **Articles** : Articles › Ajouter. Image mise en avant obligatoire pour la page d'accueil. Pour l'afficher « À la une », cocher « Mettre en avant » (épingler).
- **Brèves** : article dans la catégorie « Brèves », titre seul (le texte est facultatif).
- **Joueurs et staff** : menu « Joueurs & staff » › Ajouter : nom, type (joueur ou staff), poste ou fonction, photo au format portrait, et cocher l'équipe. Les pages Effectif et Staff se remplissent toutes seules, groupées par poste.
- **Partenaires** : menu « Partenaires » : logo, niveau, lien, présence dans le bandeau défilant.
- Les encadrés rouges « À compléter » ne sont visibles que par les personnes connectées.

## 6. Mise en ligne (plus tard, avec l'accord du club)

1. Remplacer les articles d'exemple, compléter les pages marquées « À compléter ».
2. Pointer le domaine vers Hostinger (DNS chez OVH) en conservant les enregistrements MX pour ne pas couper les e-mails du club.
3. Redirections 301 depuis les anciennes adresses Wix (ex. `/soutenez-nous`, `/nous-rejoindre`, `/mentions-légales`) vers les nouvelles pages.
4. Choisir le mode de l'assistant (Désactivé ou En ligne).
5. Ajouter à la politique de confidentialité une ligne sur le journal anonyme des questions de l'assistant.
