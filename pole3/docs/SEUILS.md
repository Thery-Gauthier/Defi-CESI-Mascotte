# Seuils de démonstration

Les seuils de santé sont uniquement dans `pole3/data/config_physiologie.json`, créé au premier lancement. Ce ne sont pas des seuils médicaux.

| Mesure | Attention | Critique | Fraîcheur récente | Donnée ancienne | Règle |
| --- | --- | --- | --- | --- | --- |
| Rythme cardiaque | 45 et 110 bpm | 40 et 130 bpm | 5 min | 15 min | R-SANTE-FC |
| Température corporelle | 35,5 et 37,8 °C | 35,0 et 38,5 °C | 5 min | 15 min | R-SANTE-TEMP |
| Hydratation | 60 % | 40 % | 5 min | 15 min | R-SANTE-HYD |
| Fatigue estimée | 70 % | 85 % | 5 min | 15 min | R-SANTE-FAT |
| Activité | aucun seuil | aucun seuil | 5 min | 15 min | R-ACT |

La fatigue est un score simulé. Elle est indisponible si le rythme, l'hydratation ou l'activité manque.

Eau de démonstration : bas 3 L, critique 1,5 L. Batterie radio : bas 30 %, critique 15 %. Batteries robots : bas 25 %, critique 10 %. Ces nombres vivent dans les ressources, pas dans les règles.

Confirmation de présence : 120 secondes. Immobilité : 90 secondes. Écart d'itinéraire : 80 mètres. Ces délais sont dans `config_teleassistance.json` et sont courts pour la démonstration.
