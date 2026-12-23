# Site et appli de l'Avenir Castanéen Rugby

Le site et l'appli sont hébergés sur Cloudflare Workers, avec déploiement automatique depuis ce dépôt :

- `main` est la version en ligne ;
- chaque autre branche a sa propre adresse d'aperçu.

Projet Cloudflare : `avenir-castaneen` (Workers & Pages). Les réglages du raccordement sont dans Settings › Builds.

| Dossier | Contenu |
| --- | --- |
| `site/` | **Ce qui est en ligne** : toutes les pages en fichiers statiques, l'appli dans `site/appli/`. Généré, ne pas modifier à la main. |
| `theme/acr/` | Le thème et les contenus (`data/*.json`) à partir desquels les pages sont générées. |
| `appli/` | Sources de l'appli et bottin des partenaires (`bottin.json`). |
| `worker/` | Programme Cloudflare : résultats FFR, formulaires « Nous écrire » et « Newsletter ». |
| `donnees/` | Données FFR de départ et logos adverses, affichés tant que la première lecture n'est pas faite. |
| `outils/` | Scripts de génération. `statique/` contient les fichiers ajoutés tels quels (polices, en-têtes, robots.txt). |
| `wrangler.jsonc` | Réglages Cloudflare. |
| `apercu/`, `index.html`, `notice-installation-hostinger.md` | Anciens aperçus, maquette et notice WordPress, gardés pour mémoire. |

## Modifier le site

1. Changer le thème, ses contenus ou l'appli.
2. Régénérer `site/` :
   ```
   npm install
   ./outils/preparer-wordpress.sh      # WordPress local jetable, à laisser tourner dans un autre terminal
   python3 outils/exporter-site.py
   npm test
   npx wrangler dev                    # vérifier sur http://localhost:8787
   ```
3. Pousser une branche, vérifier son aperçu, puis fusionner dans `main`.

## Fonctionnement en ligne

- **FFR** : calendriers, résultats et classements de 6 équipes relus chaque heure sur Mon Club House, par petites étapes toutes les 5 minutes (limites de l'offre gratuite Cloudflare). Si la FFR ne répond pas, les dernières données restent affichées. État de la lecture : `/api/etat`. Données pour l'appli : `/api/ffr` (voir `docs/format-donnees-ffr.md`).
- **Aperçus de branche** : base de données séparée et pas de tâche planifiée, ce sont les visites qui lancent la mise à jour.
- **Animation de chargement** (`theme/acr/parts/chargement.php`) : logo ACR en boucle, logo Regard fixe en bas. Elle se lance à la première page de la visite, puis seulement si une page met plus de 0,4 s, si la connexion est perdue, ou à la place d'une page en panne (`outils/panne.html`, servie par le Worker, qui retente toute seule).
- **Assistant IA** (site seulement, pas l'appli ; `/api/assistant`) : à chaque question, un modèle Workers AI (sans clé) lit toutes les pages et actualités du site, les effectifs, l'annuaire des partenaires et la situation FFR de chaque équipe, plus le détail utile (fiches du bottin, newsletters, archives, tous les matchs, bilan de saison). La base `donnees/assistant.json` est régénérée par `exporter-site.py`. Si le premier modèle tarde plus de 9 s, un second prend le relais. Une question coûte environ 135 « neurones » sur les 10 000 offerts par jour : au-delà de 6 500, l'assistant ne lit plus que les passages trouvés par la recherche ; au-delà de 9 000, ou en cas de panne, la réponse vient de la recherche seule. Avec l'offre Workers Paid, relever `LIMITE_ETENDU` et `LIMITE_CIBLE` dans `worker/assistant.js`. Les questions ne sont pas enregistrées.
- **Formulaires** : enregistrés dans la base Cloudflare D1 `avenir-castaneen` (tables `messages` et `newsletter`). Le site n'envoie pas d'e-mail lui-même (il faudrait une adresse d'expédition sur le domaine du club). Chaque lundi matin, une tâche planifiée du projet Claude lit les nouveaux inscrits à la newsletter et les envoie à l'agence, qui les transmet au club.
