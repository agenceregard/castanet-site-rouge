# Données FFR du site ACR : format (pour l'appli et les autres usages)

Source : `GET /wp-json/acr/v1/ffr` (public, JSON), mis à jour toutes les heures depuis Mon Club House.
Ces données sont 100 % automatiques : personne n'a à intervenir, y compris pendant les phases finales.

```
{
  "maj": 1765055220,              // horodatage (secondes) de la dernière synchro réussie
  "source": "monclubhouse",
  "equipes": {
    "federale-2": {                // clés : federale-2, federale-2b, juniors-nationaux, juniors-regionaux, cadets-nationaux, cadets-regionaux
      "label": "Séniors Fédérale 2",
      "competition": "Fédérale 2", // nom FFR de la compétition EN COURS (peut changer en cours de saison, voir plus bas)
      "phase": "Phase de qualification" | "Phases finales" | "Phase de brassage" | …,
      "matchs": [ {                // toute la saison, triés par date (toutes compétitions et phases de l'équipe)
        "id": "…", "date": "2026-12-13T15:00:00",
        "journee": "Journée 11" | "1/16 de finale" | …,   // libellé FFR, à afficher tel quel
        "competition": "Fédérale 2", "comp_id": "…", "phase_id": "qualification-50114",
        "domicile": true,
        "locale":   { "nom": "…", "logo": "url", "acr": true },
        "visiteuse": { "nom": "…", "logo": "url", "acr": false },
        "score_l": 24, "score_v": 10,   // null tant que le match n'est pas terminé
        "termine": true, "etat": "…", "url": "fiche du match sur Mon Club House"
      } ],
      "classement": [ { "position": 1, "nom": "…", "logo": "url", "acr": false,
                        "pts": 40, "j": 10, "g": 8, "n": 0, "p": 2, "pm": 250, "pc": 120, "diff": 130, "bonus": 6 } ],
      "classement_url": "page classement FFR",
      "classement_phase": "Phase de qualification",  // phase à laquelle appartient le tableau
      "classement_final": false     // true = tableau figé (fin de poule) pendant les phases finales
    }
  }
}
```

## Règles d'affichage à suivre

- **Prochain match** = premier match de `matchs` avec `termine: false`. Aucun → saison terminée (ou équipe éliminée) : afficher le dernier résultat.
- **Phases finales** : les matchs de barrage, 1/16, 1/8… arrivent dans `matchs` comme les autres, avec leur libellé dans `journee`. `phase` vaut « Phases finales ».
- **Classement figé** : si `classement_final` est `true`, afficher le tableau avec la mention « Classement final de la phase de qualification » (texte : `classement_phase`). Ne jamais afficher un classement vide pendant les phases finales : le site garde le dernier tableau de poule.
- **Changement de compétition** (après un brassage, une montée, une descente) : `competition` change de nom, les anciens matchs restent dans `matchs`. Afficher `competition` tel quel, ne pas le coder en dur.
- **Équipe introuvable** sur Mon Club House en cours de saison : le site garde ses dernières données et prévient le club par e-mail. Une équipe peut donc avoir des données qui ne bougent plus : comparer avec `maj`.
- Les clés `classement_phase`, `classement_final` et `phase` sont apparues le 13/12/2026 : les traiter comme facultatives.
