# Événements vers le module santé

Un événement n'est écrit pour une clé donnée que si le niveau change. Lecture : `api_evenements.php?non_traites=1`. Accusé : POST `id`. Le pont du module santé les traduit puis les marque traités.

| Type | Origine | Gravité pôle 2 | Règle pôle 3 |
| --- | --- | --- | --- |
| `ressource_basse`, `ressource_critique`, `ressource_retour_normal` | Ressource | attention, critique, info | R-P2-01 |
| `equipement_batterie_basse`, `equipement_batterie_critique` | Batterie d'équipement | attention, critique | R-P2-02 |
| `robot_batterie_basse`, `robot_batterie_critique` | Batterie de robot | attention, critique | R-P2-02 |
| `equipement_en_panne`, `equipement_a_verifier`, `equipement_retour_normal` | Équipement | critique, attention, info | R-P2-03 |
| `robot_en_panne`, `robot_retour_normal` | Robot | critique, info | R-P2-04 |
| `robot_communication_perdue` | Robot | attention ou critique | R-COM |
| `danger_environnemental_detecte` | CH2019 | saisie de démo | R-P2-05, alerte toujours Critique |
| `environnement_temperature_haute`, `environnement_temperature_basse`, `environnement_humidite_haute`, `environnement_humidite_basse`, `environnement_vent_fort`, `environnement_retour_normal` | Météo simulée | attention, critique, info | R-P2-06 |
| `environnement_donnees_obsoletes` | Fraîcheur | attention | R-DONNEE |

`robot_retour_camp_demande` et `robot_arrive_au_camp` restent dans le journal d'expédition. Ils ne deviennent pas des alertes.

Correspondance des gravités : `attention` devient `moyenne`, `critique` reste `critique`, `info` sur un retour à la normale propose la résolution.
