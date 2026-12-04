# Scénarios

| Scénario | Déclencheur | Type | Gravité | Alerte |
| --- | --- | --- | --- | --- |
| Serpent | Détection CH2019, même si l'observation est saisie plus bas | environnement | Critique | Détection environnementale simulée |
| Absence de réponse | Échéance locale dépassée | communication | Élevée, Critique avec immobilité | Absence de confirmation |
| Santé | Rythme injecté à 140 bpm | santé | Critique | Rythme cardiaque hors seuil |
| Ressources | Eau sous 3 L puis sous 1,5 L | ressource | Critique | Une seule alerte, mise à jour |
| Panne robot | QrX16 en panne simulée | robot | Critique | Robot indisponible |
| Perte de connexion | Liaison coupée puis rétablie | communication | Élevée | File locale, puis synchronisé après accusé |

Le panneau est `pole3/public/scenarios.php`. Le rechargement remet le scénario d'expédition « en cours ».
