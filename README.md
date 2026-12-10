# Site de l'Avenir Castanéen Rugby

Thème WordPress sur mesure du nouveau site de l'ACR, à héberger chez Hostinger.

| Dossier | Contenu |
| --- | --- |
| `theme/acr/` | Le thème WordPress (à zipper puis installer dans Apparence › Thèmes). |
| `apercu/site-acr-apercu.html` | Aperçu complet du site en un seul fichier, à ouvrir dans un navigateur. Données FFR figées à la date de génération. |
| `outils/` | Scripts qui génèrent l'aperçu depuis un WordPress local. |
| `notice-installation-hostinger.md` | Étapes d'installation chez Hostinger. |
| `index.html` | Maquette d'origine (novembre 2026). |

## Fonctionnement en ligne

- Résultats, calendriers, classements et logos adverses de 6 équipes lus sur Mon Club House (FFR) toutes les heures, sans intervention.
- Bandeau matchs de l'accueil : Fédérale 2, Fédérale 2B, Cadets nationaux, Cadets U16 Ligue.
- Newsletter : récapitulatif des nouveaux inscrits envoyé chaque lundi au responsable.
- Assistant pour les visiteurs : Réglages ACR › Assistant.
- Une tâche cron Hostinger qui appelle `wp-cron.php` est recommandée pour des mises à jour à l'heure.
