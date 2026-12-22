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
- **Assistant IA** (site et appli, `/api/assistant`) : cherche dans `donnees/assistant.json` (tout le contenu du site, régénéré par `exporter-site.py`), ajoute les données FFR du moment, puis fait rédiger la réponse par un modèle Workers AI. Aucune clé. 200 réponses IA par jour au maximum, pour rester dans l'offre gratuite ; au-delà, ou si l'IA ne répond pas, la réponse vient de la recherche seule. Les questions ne sont pas enregistrées.
- **Formulaires** : enregistrés dans la base Cloudflare D1 `avenir-castaneen` (tables `messages` et `newsletter`). Aucun e-mail n'est envoyé pour l'instant : il faudra une adresse d'expédition sur le domaine du club.
