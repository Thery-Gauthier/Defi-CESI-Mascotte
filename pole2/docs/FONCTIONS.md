# Fonctions publiques

Document généré par bin/generer_docs.php. Les erreurs métier lèvent InvalidArgumentException ou RuntimeException.

## ExpeditionService

| Méthode | Paramètres | Retour |
| --- | --- | --- |
| `creer` | string $nomMission, string $destination, string $dateDepart, float $dureePrevueHeures, string $description | Expedition |
| `trouver` | string $id | Expedition |
| `toutes` |  | array |
| `getMissionEnCours` |  | Expedition |
| `listerSortiesPrecedentes` |  | array |
| `changerStatut` | string $id, string $nouveauStatut | Expedition |
| `modifier` | string $id, array $champs | Expedition |
| `exporterPourAutresPoles` | string $id | array |

## SortieService

| Méthode | Paramètres | Retour |
| --- | --- | --- |
| `creerSortie` | string $expeditionId, string $objectif, string $dateDebut, string $dateFin, float $dureeHeures, array $itineraire, array $pointRetour, array $etapes | Sortie |
| `trouver` | string $id | Sortie |
| `parExpedition` | string $expeditionId | array |
| `sortieEnCours` | string $expeditionId | Sortie |
| `ajouterEtape` | string $sortieId, array $donnees | void |
| `changerEtatEtape` | string $sortieId, string $etapeId, string $etat | void |
| `recalerDatesDemo` | string $id, string $debutReel, string $finReelle | void |
| `calculerAvancement` | string $sortieId | float |
| `peutDemarrer` | string $sortieId | array |
| `demarrerSortie` | string $id | Sortie |
| `demarrerSortieForce` | string $id, string $justification | Sortie |
| `terminerSortie` | string $id | Sortie |
| `interrompreSortie` | string $id, string $motif | Sortie |
| `getHistorique` | string $expeditionId | array |

## ChecklistService

| Méthode | Paramètres | Retour |
| --- | --- | --- |
| `modeleParDefaut` |  | array |
| `creerPourSortie` | string $sortieId | ChecklistSortie |
| `getChecklist` | string $sortieId | ChecklistSortie |
| `cocher` | string $sortieId, string $elementId, string $note | void |
| `decocher` | string $sortieId, string $elementId | void |
| `modifierNote` | string $sortieId, string $elementId, string $note | void |
| `ajouterElement` | string $sortieId, string $nom, string $categorie, bool $obligatoire | ElementChecklist |
| `calculerProgression` | string $sortieId | array |
| `getObligatoiresManquants` | string $sortieId | array |
| `getFacultatifsManquants` | string $sortieId | array |
| `evaluerDepart` | string $sortieId | array |
| `figer` | string $sortieId | void |
| `controlesObligatoiresValides` | string $sortieId | array |
| `exporter` | string $sortieId | array |

## RessourceService

| Méthode | Paramètres | Retour |
| --- | --- | --- |
| `creerRessource` | string $sortieId, string $nom, string $type, float $quantite, string $unite, float $capaciteMax, float $seuilBas, float $seuilCritique, float $consommationHoraire, string $source, string $idForce | Ressource |
| `creerJeuDefaut` | string $sortieId | void |
| `enregistrerConsommation` | string $ressourceId, float $quantite, string $note, string $horodatage, string $source | array |
| `enregistrerApport` | string $ressourceId, float $quantite, string $note, string $horodatage, string $source | array |
| `corrigerQuantite` | string $ressourceId, float $nouvelleQuantite, string $justification, string $horodatage, string $source | array |
| `modifierSeuils` | string $ressourceId, float $seuilBas, float $seuilCritique | Ressource |
| `evaluerNiveau` | string $ressourceId | string |
| `getResourcesSortie` | string $sortieId | array |
| `trouver` | string $id | Ressource |
| `trouverParNom` | string $sortieId, string $nom | Ressource |
| `getMouvements` | string $ressourceId | array |
| `calculerAutonomie` | string $ressourceId | array |
| `calculerAutonomieGlobale` | string $sortieId | array |
| `vue` | Ressource $ressource | array |
| `exporterSortie` | string $sortieId | array |
| `figerSortie` | string $sortieId | void |

## EquipementService

| Méthode | Paramètres | Retour |
| --- | --- | --- |
| `creerEquipement` | string $sortieId, string $nom, string $categorie, string $etat, bool $batterieApplicable, float $niveauBatterie, string $ressourceId, float $seuilBas, float $seuilCritique, string $dateControle, string $note, bool $critiqueMission, string $source | Equipement |
| `creerJeuDefaut` | string $sortieId | void |
| `changerEtat` | string $id, string $nouvelEtat, string $note, bool $notifier, string $auteur | Equipement |
| `signalerDefaillance` | string $id, string $description, string $gravite, bool $notifier | Equipement |
| `enregistrerControle` | string $id, string $note, float $niveauBatterie | Equipement |
| `mettreAJourBatterie` | string $id, float $niveau | Equipement |
| `ajouterNoteMaintenance` | string $id, string $note | void |
| `getEquipements` | string $sortieId, string $categorie, string $etat | array |
| `getEquipement` | string $id | Equipement |
| `trouverParNom` | string $sortieId, string $nom | Equipement |
| `trouverParRessource` | string $ressourceId | Equipement |
| `getHistorique` | string $equipementId | array |
| `getResume` | string $sortieId | array |
| `evaluerNiveauBatterie` | Equipement $equipement | string |
| `niveauAffiche` | Equipement $equipement | float |
| `controleAncien` | Equipement $equipement | bool |
| `exporter` | Equipement $equipement | array |
| `exporterListe` | string $sortieId, string $categorie, string $etat | array |
| `antidaterControle` | string $id, string $horodatage | void |
| `figerSortie` | string $sortieId | void |

## RobotService

| Méthode | Paramètres | Retour |
| --- | --- | --- |
| `creerJeuDefaut` | string $sortieId | void |
| `getRobots` | string $sortieId | array |
| `getRobot` | string $id | Robot |
| `getQrX16` | string $sortieId | QrX16 |
| `getCH2019` | string $sortieId | CH2019 |
| `trouverParRessource` | string $ressourceId | Robot |
| `calculerDisponibilite` | string $robotId | array |
| `evaluerBatterie` | string $robotId | string |
| `niveauBatterie` | Robot $robot | float |
| `exporter` | Robot $robot | array |
| `exporterListe` | string $sortieId | array |
| `mettreAJourPositionSimulee` | string $robotId, float $latitude, float $longitude | void |
| `demanderRetourCampSimule` | string $robotId | string |
| `avancerSimulation` | string $robotId | string |
| `simulerDetectionDanger` | string $robotId, string $typeDanger, string $gravite | string |
| `simulerPanne` | string $robotId, string $description | void |
| `simulerBatterieFaible` | string $robotId, float $niveau | void |
| `simulerPerteCommunication` | string $robotId | void |
| `simulerRetourCommunication` | string $robotId | void |
| `reparerRobotSimule` | string $robotId, string $note | void |
| `reinitialiserSimulation` | string $sortieId | void |
| `definirStatutDemo` | string $robotId, string $statut | void |
| `ajouterObservation` | string $robotId, string $type, string $description, string $capteurId, string $gravite | string |
| `observations` | string $robotId | array |
| `historiqueStatuts` | string $robotId | array |
| `genererValeurSimulee` | string $typeCapteur, int $graine | float |
| `figerSortie` | string $sortieId | void |
| `distanceCamp` | Robot $robot | float |

## EnvironnementService

| Méthode | Paramètres | Retour |
| --- | --- | --- |
| `actualiser` |  | array |
| `enregistrerManuellement` | float $temperature, float $humidite, float $vent, string $note | ReleveEnvironnement |
| `simulerReseauIndisponible` | bool $actif | void |
| `simulerEpisode` | string $episode | array |
| `getDernierReleve` |  | ReleveEnvironnement |
| `calculerFraicheur` | ReleveEnvironnement $releve | FraicheurEnv |
| `getHistorique` | string $debut, string $fin, int $limite | array |
| `getStatistiques` | string $debut, string $fin | array |
| `synthese` |  | array |
| `evaluerNiveau` | TypeMesureEnv $mesure, float $valeur | array |
| `modifierSeuils` | array $saisie, string $auteur | void |
| `resumePourPeriode` | string $debut, string $fin | array |
| `purgerAnciensReleves` |  | int |
| `genererDemonstrationSiVide` | float $ventFinal | void |
| `genererSerie` | DateTimeImmutable $fin, float $ventFinal | void |
| `config` |  | array |
| `seuils` |  | array |

## EvenementService

| Méthode | Paramètres | Retour |
| --- | --- | --- |
| `emettre` | array $evenement, string $cleNiveau, string $niveau | array |
| `niveauActuel` | string $cle | string |
| `definirNiveau` | string $cle, string $niveau | void |
| `getEvenementsNonTraites` |  | array |
| `tous` |  | array |
| `marquerCommeTraite` | string $id | void |
| `vider` |  | void |

## StorageManager

| Méthode | Paramètres | Retour |
| --- | --- | --- |
| `dossier` |  | string |
| `chemin` | string $relatif | string |
| `lireObjet` | string $relatif, array $defaut | array |
| `ecrireObjet` | string $relatif, array $objet | void |
| `lireEnregistrements` | string $relatif | array |
| `ecrireEnregistrements` | string $relatif, array $lignes | void |
| `decrireFichier` | string $relatif | array |

## SauvegardeService

| Méthode | Paramètres | Retour |
| --- | --- | --- |
| `exporter` |  | array |
| `importer` | string $chemin | void |
| `creerSauvegarde` | string $prefixe | string |
| `restaurer` | string $nomFichier | void |
| `lister` |  | array |
| `etatFichiers` |  | array |
| `configAdmin` |  | array |

## IntegriteService

| Méthode | Paramètres | Retour |
| --- | --- | --- |
| `verifierCoherence` |  | array |

## OrionService

| Méthode | Paramètres | Retour |
| --- | --- | --- |
| `repondre` | string $message, array $historique | array |
| `construireContexte` |  | string |
