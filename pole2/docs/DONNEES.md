# Structures observées

Les champs ci-dessous sont lus sur le scénario fictif « en cours ». Un champ supplémentaire compatible ne change pas la version majeure.


## ChecklistSortie

| Champ | Type observé |
| --- | --- |
| `date_gel` | string |
| `depart_autorise` | bool |
| `elements` | list |
| `gelee` | bool |
| `obligatoires_manquants` | list |
| `pourcentage_global` | float |
| `pourcentage_obligatoires` | float |
| `simulation` | bool |
| `sortie_id` | string |

## ElementChecklist

| Champ | Type observé |
| --- | --- |
| `categorie` | string |
| `date_verification` | string |
| `id` | string |
| `nom` | string |
| `note` | string |
| `obligatoire` | bool |
| `verifie` | bool |

## Equipement

| Champ | Type observé |
| --- | --- |
| `batterie_applicable` | bool |
| `categorie` | string |
| `controle_ancien` | bool |
| `date_dernier_controle` | string |
| `est_critique_mission` | bool |
| `etat` | string |
| `fige` | bool |
| `id` | string |
| `niveau_alerte_batterie` | string |
| `niveau_batterie_pourcent` | null |
| `nom` | string |
| `note_maintenance` | null |
| `ressource_id` | null |
| `seuil_batterie_bas` | float |
| `seuil_batterie_critique` | float |
| `simulation` | bool |
| `sortie_id` | string |
| `source_donnee` | string |
| `utilisable` | bool |

## Evenement

| Champ | Type observé |
| --- | --- |
| `description` | string |
| `fraicheur` | string |
| `gravite` | string |
| `horodatage` | string |
| `id` | string |
| `mesure` | string |
| `niveau` | string |
| `releve_id` | string |
| `seuil_declenche` | int |
| `simulation` | bool |
| `sortie_id` | null |
| `source` | string |
| `traite` | bool |
| `type` | string |
| `unite` | string |
| `valeur` | int |
| `version_contrat` | string |

## Expedition

| Champ | Type observé |
| --- | --- |
| `date_depart` | string |
| `description` | string |
| `destination` | string |
| `duree_prevue_heures` | float |
| `id` | string |
| `nom_mission` | string |
| `simulation` | bool |
| `statut` | string |

## Ressource

| Champ | Type observé |
| --- | --- |
| `autonomie` | object |
| `capacite_max` | float |
| `consommation_horaire_estimee` | null |
| `derniere_mise_a_jour` | string |
| `gelee` | bool |
| `id` | string |
| `niveau_alerte` | string |
| `nom` | string |
| `quantite_actuelle` | float |
| `seuil_bas` | float |
| `seuil_critique` | float |
| `simulation` | bool |
| `sortie_id` | string |
| `source_donnee` | string |
| `type` | string |
| `unite` | string |

## Robot

| Champ | Type observé |
| --- | --- |
| `capacite_chargement_kg` | float |
| `derniere_mise_a_jour` | string |
| `derniere_position_connue` | object |
| `description` | string |
| `disponibilite` | string |
| `distance_au_camp_metres` | float |
| `equipement_id` | string |
| `etat_communication` | string |
| `fige` | bool |
| `id` | string |
| `mission_en_cours` | string |
| `niveau_alerte_batterie` | string |
| `niveau_batterie_pourcent` | float |
| `nom` | string |
| `notes` | string |
| `position` | object |
| `position_actuelle` | object |
| `raisons_disponibilite` | list |
| `ressource_id` | string |
| `simulation` | bool |
| `sortie_id` | string |
| `source_donnee` | string |
| `statut` | string |
| `type` | string |

## Sortie

| Champ | Type observé |
| --- | --- |
| `avancement_pourcent` | float |
| `date_debut_prevue` | string |
| `date_debut_reelle` | string |
| `date_fin_prevue` | string |
| `date_fin_reelle` | null |
| `duree_estimee_heures` | float |
| `etapes` | list |
| `expedition_id` | string |
| `id` | string |
| `itineraire` | list |
| `motif_interruption` | null |
| `objectif` | string |
| `point_camp` | object |
| `point_retour` | object |
| `resume_environnement` | null |
| `simulation` | bool |
| `snapshot` | null |
| `statut` | string |

## SyntheseEnvironnement

| Champ | Type observé |
| --- | --- |
| `age_minutes` | float |
| `disponible` | bool |
| `fraicheur` | string |
| `niveaux` | object |
| `releve` | object |
| `reseau_disponible` | bool |
| `seuils` | object |
| `simulation` | bool |

Unités utilisées dans les démonstrations : eau en L, nourriture en rations, énergie en Wh, batteries en %, températures en °C, vent en km/h, distances en mètres, durées en heures. Tout est simulé ou saisi.
