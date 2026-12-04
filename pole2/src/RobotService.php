<?php

declare(strict_types=1);

final class RobotService
{
    public function __construct(private Conteneur $c)
    {
    }

    public function creerJeuDefaut(string $sortieId): void
    {
        $sortie = $this->c->sorties()->trouver($sortieId);
        $camp = $sortie->pointCamp;
        $position = [
            'latitude' => round(((float) $camp['latitude']) + 0.002, 6),
            'longitude' => round(((float) $camp['longitude']) + 0.002, 6),
            'horodatage' => maintenantLocal(),
            'fiable' => true,
            'simulation' => true,
        ];
        $qrxRes = $this->c->ressources()->trouverParNom($sortieId, 'Batterie QrX16');
        $chRes = $this->c->ressources()->trouverParNom($sortieId, 'Batterie CH2019');
        $qrxEq = $this->c->equipements()->trouverParNom($sortieId, 'QrX16');
        $chEq = $this->c->equipements()->trouverParNom($sortieId, 'CH2019');
        $qrx = new QrX16(
            'ROB-QRX16-' . $sortieId,
            $sortieId,
            TypeRobot::QRX16,
            'QrX16',
            StatutRobot::ACTIF,
            EtatCommunication::CONNECTEE,
            25,
            10,
            $qrxRes?->id,
            $qrxEq?->id,
            maintenantLocal(),
            $position,
            $position,
            'Position simulée près du camp.',
        );
        $qrx->missionEnCours = 'accompagnement';
        $chPosition = [
            'latitude' => round(((float) $camp['latitude']) + 0.0008, 6),
            'longitude' => round(((float) $camp['longitude']) - 0.0006, 6),
            'horodatage' => maintenantLocal(),
            'fiable' => true,
            'simulation' => true,
        ];
        $ch = new CH2019(
            'ROB-CH2019-' . $sortieId,
            $sortieId,
            TypeRobot::CH2019,
            'CH2019',
            StatutRobot::ACTIF,
            EtatCommunication::CONNECTEE,
            25,
            10,
            $chRes?->id,
            $chEq?->id,
            maintenantLocal(),
            $chPosition,
            $chPosition,
            'Capteurs de démonstration.',
        );
        $ch->capteurs = $this->capteursInitiaux();
        $tous = $this->depot()->tous();
        $tous[] = $qrx;
        $tous[] = $ch;
        $this->depot()->sauvegarderTous($tous);
        $this->ajouterObservation($ch->id, 'mesure', 'Observation simulée initiale : aucun danger de démonstration.', 'temperature', 'info');
        $this->historique($qrx->id, 'creation', null, $qrx->statut->value);
    }

    /** @return list<Robot> */
    public function getRobots(string $sortieId): array
    {
        return array_values(array_filter(
            $this->depot()->tous(),
            static fn (Robot $r): bool => $r->sortieId === $sortieId
        ));
    }

    public function getRobot(string $id): Robot
    {
        foreach ($this->depot()->tous() as $robot) {
            if ($robot->id === $id) {
                return $robot;
            }
        }
        throw new InvalidArgumentException('Robot inconnu : ' . $id);
    }

    public function getQrX16(string $sortieId): QrX16
    {
        foreach ($this->getRobots($sortieId) as $robot) {
            if ($robot instanceof QrX16) {
                return $robot;
            }
        }
        throw new InvalidArgumentException('QrX16 introuvable pour cette sortie.');
    }

    public function getCH2019(string $sortieId): CH2019
    {
        foreach ($this->getRobots($sortieId) as $robot) {
            if ($robot instanceof CH2019) {
                return $robot;
            }
        }
        throw new InvalidArgumentException('CH2019 introuvable pour cette sortie.');
    }

    public function trouverParRessource(string $ressourceId): ?Robot
    {
        foreach ($this->depot()->tous() as $robot) {
            if ($robot->ressourceId === $ressourceId) {
                return $robot;
            }
        }

        return null;
    }

    /** @return array{disponibilite: string, raisons: list<string>} */
    public function calculerDisponibilite(string $robotId): array
    {
        $robot = $this->getRobot($robotId);
        $raisons = [];
        $batterie = $this->evaluerBatterie($robotId);
        if ($robot->statut === StatutRobot::EN_PANNE) {
            $raisons[] = 'statut en panne (simulation)';
        }
        if ($robot->statut === StatutRobot::HORS_LIGNE) {
            $raisons[] = 'hors ligne (simulation)';
        }
        if ($batterie === 'critique') {
            $raisons[] = 'batterie critique';
        }
        if ($batterie === null) {
            $raisons[] = 'niveau de batterie indisponible';
        }
        if ($robot->communication === EtatCommunication::PERDUE) {
            $raisons[] = 'communication perdue (simulation)';
        }
        if ($raisons !== []) {
            return ['disponibilite' => DisponibiliteRobot::INDISPONIBLE->value, 'raisons' => $raisons];
        }
        if (in_array($robot->statut, [StatutRobot::EN_DEPLACEMENT, StatutRobot::EN_RETOUR_CAMP], true)) {
            return ['disponibilite' => DisponibiliteRobot::OCCUPE->value, 'raisons' => ['mission simulée en cours']];
        }

        return ['disponibilite' => DisponibiliteRobot::DISPONIBLE->value, 'raisons' => []];
    }

    public function evaluerBatterie(string $robotId): ?string
    {
        $robot = $this->getRobot($robotId);
        if ($robot->ressourceId === null) {
            return null;
        }
        $niveau = $this->c->ressources()->evaluerNiveau($robot->ressourceId);

        return $niveau;
    }

    public function niveauBatterie(Robot $robot): ?float
    {
        if ($robot->ressourceId === null) {
            return null;
        }

        return $this->c->ressources()->trouver($robot->ressourceId)->quantiteActuelle;
    }

    /** @return array<string, mixed> */
    public function exporter(Robot $robot): array
    {
        $dispo = $this->calculerDisponibilite($robot->id);
        $contexte = [
            'disponibilite' => $dispo['disponibilite'],
            'raisons' => $dispo['raisons'],
            'niveau_batterie_pourcent' => $this->niveauBatterie($robot),
            'niveau_alerte_batterie' => $this->evaluerBatterie($robot->id),
        ];
        if ($robot instanceof QrX16) {
            $contexte['distance_au_camp_metres'] = $this->distanceCamp($robot);
        }
        if ($robot instanceof CH2019) {
            $contexte['capteurs'] = $this->capteursAffiches($robot);
            $contexte['dernieres_observations'] = array_slice($this->observations($robot->id), 0, 20);
        }

        return $robot->toArray($contexte);
    }

    /** @return array<string, mixed> */
    public function exporterListe(string $sortieId): array
    {
        return [
            'sortie_id' => $sortieId,
            'robots' => array_map(fn (Robot $r): array => $this->exporter($r), $this->getRobots($sortieId)),
            'simulation' => true,
        ];
    }

    public function mettreAJourPositionSimulee(string $robotId, float $latitude, float $longitude): void
    {
        $this->modifier($robotId, function (Robot $robot) use ($latitude, $longitude): void {
            $this->verifierActif($robot);
            if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
                throw new InvalidArgumentException('Coordonnées simulées hors limites.');
            }
            $position = [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'horodatage' => maintenantLocal(),
                'fiable' => true,
                'simulation' => true,
            ];
            $robot->positionActuelle = $position;
            $robot->dernierePositionConnue = $position;
            $robot->derniereMiseAJour = $position['horodatage'];
        });
    }

    public function demanderRetourCampSimule(string $robotId): string
    {
        $robot = $this->getRobot($robotId);
        if (!$robot instanceof QrX16) {
            throw new InvalidArgumentException('Le retour au camp simulé concerne le QrX16.');
        }
        if ($robot->statut === StatutRobot::EN_PANNE || $robot->statut === StatutRobot::HORS_LIGNE || $robot->communication === EtatCommunication::PERDUE) {
            throw new InvalidArgumentException('Demande simulée refusée : le robot est en panne, hors ligne ou la communication est perdue. Aucun robot réel n\'est contrôlé.');
        }
        $this->changerStatut($robot, StatutRobot::EN_RETOUR_CAMP, 'retour_camp');
        if ($robot instanceof QrX16) {
            $this->modifier($robotId, function (Robot $actuel): void {
                if ($actuel instanceof QrX16) {
                    $actuel->missionEnCours = 'retour_camp';
                }
            });
        }
        $this->c->evenements()->emettre([
            'sortie_id' => $robot->sortieId,
            'type' => 'robot_retour_camp_demande',
            'robot_id' => $robot->id,
            'robot_nom' => $robot->nom,
            'description' => 'Demande de retour au camp SIMULÉE : aucun robot réel n\'est contrôlé.',
            'gravite' => 'info',
        ], 'robot-retour:' . $robot->id, 'demande');

        return 'Demande de retour au camp SIMULÉE : aucun robot réel n\'est contrôlé.';
    }

    public function evoluerAutonome(Sortie $sortie): void
    {
        $points = array_values($sortie->itineraire);
        if ($points === []) {
            return;
        }
        $cible = $points[((int) (time() / 90)) % count($points)];
        $releve = $this->c->environnement()->getDernierReleve();
        foreach ($this->getRobots($sortie->id) as $robot) {
            if ($robot->fige || $robot->statut === StatutRobot::EN_PANNE || $robot->statut === StatutRobot::HORS_LIGNE) {
                continue;
            }
            $lat = (float) ($robot->positionActuelle['latitude'] ?? $sortie->pointCamp['latitude']);
            $lon = (float) ($robot->positionActuelle['longitude'] ?? $sortie->pointCamp['longitude']);
            $clat = (float) $cible['latitude'] + ($robot instanceof CH2019 ? 0.00018 : -0.00012);
            $clon = (float) $cible['longitude'] + ($robot instanceof CH2019 ? -0.0001 : 0.00014);
            $nord = ($clat - $lat) * 111320;
            $est = ($clon - $lon) * 111320 * cos(deg2rad($lat));
            $distance = hypot($nord, $est);
            if ($distance > 6) {
                $pas = min(32, $distance) / $distance;
                $this->mettreAJourPositionSimulee($robot->id, $lat + ($clat - $lat) * $pas, $lon + ($clon - $lon) * $pas);
            }
            try {
                $batterie = $this->niveauBatterie($robot);
                if ($batterie !== null && $robot->ressourceId !== null && $batterie > 8) {
                    $this->c->ressources()->corrigerQuantite($robot->ressourceId, round(max(8, $batterie - 0.12), 1), 'Consommation en marche', null, 'capteur');
                }
            } catch (Throwable) {
            }
            if ($robot instanceof CH2019 && $releve !== null) {
                $this->modifier($robot->id, function (Robot $actuel) use ($releve): void {
                    if (!$actuel instanceof CH2019) {
                        return;
                    }
                    foreach ($actuel->capteurs as &$capteur) {
                        if ($capteur['type'] === 'temperature' && $releve->temperatureC !== null) {
                            $capteur['derniere_valeur'] = $releve->temperatureC;
                            $capteur['etat'] = 'actif';
                            $capteur['horodatage'] = maintenantLocal();
                        }
                        if (($capteur['type'] === 'humidite' || $capteur['type'] === 'humidite_pourcent') && $releve->humiditePourcent !== null) {
                            $capteur['derniere_valeur'] = $releve->humiditePourcent;
                            $capteur['etat'] = 'actif';
                            $capteur['horodatage'] = maintenantLocal();
                        }
                    }
                    unset($capteur);
                });
            }
        }
    }

    public function avancerSimulation(string $robotId): string
    {
        $robot = $this->getRobot($robotId);
        if (!$robot instanceof QrX16) {
            throw new InvalidArgumentException('Cette avance de simulation concerne le QrX16.');
        }
        if ($robot->statut !== StatutRobot::EN_RETOUR_CAMP) {
            throw new InvalidArgumentException('La simulation de retour n\'est pas en cours.');
        }
        $sortie = $this->c->sorties()->trouver($robot->sortieId);
        $camp = $sortie->pointCamp;
        $lat = (float) ($robot->positionActuelle['latitude'] ?? $camp['latitude']);
        $lon = (float) ($robot->positionActuelle['longitude'] ?? $camp['longitude']);
        $lat += ((float) $camp['latitude'] - $lat) * 0.45;
        $lon += ((float) $camp['longitude'] - $lon) * 0.45;
        $this->mettreAJourPositionSimulee($robotId, $lat, $lon);
        $robot = $this->getRobot($robotId);
        $distance = $this->distanceCamp($robot) ?? 9999;
        if ($distance <= 30) {
            $this->changerStatut($robot, StatutRobot::AU_CAMP, 'arrivee');
            $this->modifier($robotId, function (Robot $actuel): void {
                if ($actuel instanceof QrX16) {
                    $actuel->missionEnCours = 'attente';
                }
            });
            $this->c->evenements()->emettre([
                'sortie_id' => $robot->sortieId,
                'type' => 'robot_arrive_au_camp',
                'robot_id' => $robot->id,
                'robot_nom' => $robot->nom,
                'description' => 'Arrivée au camp SIMULÉE. Aucun robot réel n\'a été déplacé.',
                'gravite' => 'info',
                'position' => $robot->positionActuelle,
            ], 'robot-retour:' . $robot->id, 'arrive');

            return 'Simulation : le QrX16 est arrivé au camp. Aucun robot réel n\'a été déplacé.';
        }

        return 'Simulation avancée. Distance au camp : ' . (int) $distance . ' m. Aucun robot réel n\'est contrôlé.';
    }

    public function simulerDetectionDanger(string $robotId, string $typeDanger, string $gravite): string
    {
        $danger = TypeDanger::tryFrom($typeDanger);
        if ($danger === null) {
            throw new InvalidArgumentException('Type de danger de démonstration inconnu.');
        }
        if (!in_array($gravite, ['info', 'attention', 'critique'], true)) {
            throw new InvalidArgumentException('Gravité inconnue.');
        }
        $robot = $this->getRobot($robotId);
        if (!$robot instanceof CH2019) {
            throw new InvalidArgumentException('Les détections de démonstration concernent le CH2019.');
        }
        $this->verifierActif($robot);
        $texte = 'Détection de DÉMONSTRATION : ' . $danger->libelle() . ' signalé. Aucune détection réelle.';
        $observationId = $this->ajouterObservation($robotId, 'danger_detecte', $texte, $danger->capteurAssocie(), $gravite);
        $this->modifier($robotId, function (Robot $actuel) use ($danger): void {
            if (!$actuel instanceof CH2019) {
                return;
            }
            foreach ($actuel->capteurs as &$capteur) {
                if ($capteur['type'] === $danger->capteurAssocie()) {
                    $capteur['etat'] = 'actif';
                    $capteur['horodatage'] = maintenantLocal();
                    if ($danger === TypeDanger::AIR_DEGRADE) {
                        $capteur['derniere_valeur'] = 80;
                    }
                }
            }
            unset($capteur);
        });
        $robot = $this->getRobot($robotId);
        $this->c->evenements()->emettre([
            'sortie_id' => $robot->sortieId,
            'type' => 'danger_environnemental_detecte',
            'robot_id' => $robot->id,
            'robot_nom' => $robot->nom,
            'danger' => $danger->value,
            'capteur_id' => $danger->capteurAssocie(),
            'position' => $robot->positionActuelle,
            'description' => $texte,
            'gravite' => $gravite,
            'observation_id' => $observationId,
        ]);

        return $texte;
    }

    public function simulerPanne(string $robotId, ?string $description): void
    {
        $description = trim((string) $description);
        if ($description === '') {
            $description = 'Panne de démonstration.';
        }
        $robot = $this->getRobot($robotId);
        $this->verifierModifiable($robot);
        $this->changerStatut($robot, StatutRobot::EN_PANNE, 'panne');
        if ($robot->equipementId !== null) {
            $this->c->equipements()->signalerDefaillance($robot->equipementId, $description . ' (simulation robot)', 'panne', false);
        }
        $this->c->evenements()->emettre([
            'sortie_id' => $robot->sortieId,
            'type' => 'robot_en_panne',
            'robot_id' => $robot->id,
            'robot_nom' => $robot->nom,
            'description' => 'Panne SIMULÉE : ' . $description . ' Aucun robot réel n\'est en panne.',
            'gravite' => 'critique',
        ], 'robot-statut:' . $robot->id, 'en_panne');
    }

    public function simulerBatterieFaible(string $robotId, ?float $niveau = null): void
    {
        $robot = $this->getRobot($robotId);
        if ($robot->ressourceId === null) {
            throw new InvalidArgumentException('Aucune ressource batterie liée.');
        }
        $ressource = $this->c->ressources()->trouver($robot->ressourceId);
        $cible = $niveau ?? max(0, $ressource->seuilBas - 1);
        $this->c->ressources()->corrigerQuantite($robot->ressourceId, $cible, 'simulation de batterie faible', null, 'simulation');
    }

    public function simulerPerteCommunication(string $robotId): void
    {
        $robot = $this->getRobot($robotId);
        $this->verifierModifiable($robot);
        $this->modifier($robotId, function (Robot $actuel): void {
            $actuel->communication = EtatCommunication::PERDUE;
            $actuel->dernierePositionConnue = $actuel->positionActuelle;
            if (is_array($actuel->dernierePositionConnue)) {
                $actuel->dernierePositionConnue['fiable'] = false;
            }
        });
        $this->changerStatut($this->getRobot($robotId), StatutRobot::HORS_LIGNE, 'communication');
        $gravite = $robot->type === TypeRobot::QRX16 ? 'critique' : 'attention';
        $this->c->evenements()->emettre([
            'sortie_id' => $robot->sortieId,
            'type' => 'robot_communication_perdue',
            'robot_id' => $robot->id,
            'robot_nom' => $robot->nom,
            'description' => 'Perte de communication SIMULÉE. Dernière position connue conservée. Aucun lien réel n\'est coupé.',
            'gravite' => $gravite,
            'position' => $robot->positionActuelle,
        ], 'robot-communication:' . $robot->id, 'perdue');
    }

    public function simulerRetourCommunication(string $robotId): void
    {
        $this->modifier($robotId, function (Robot $robot): void {
            $robot->communication = EtatCommunication::CONNECTEE;
            if (is_array($robot->positionActuelle)) {
                $robot->positionActuelle['fiable'] = true;
                $robot->dernierePositionConnue = $robot->positionActuelle;
            }
        });
        $robot = $this->getRobot($robotId);
        if ($robot->statut === StatutRobot::HORS_LIGNE) {
            $this->changerStatut($robot, StatutRobot::ACTIF, 'communication');
        }
        $this->emettreRetour($this->getRobot($robotId), 'Communication simulée rétablie.');
    }

    public function reparerRobotSimule(string $robotId, string $note): void
    {
        $note = trim($note);
        if ($note === '') {
            throw new InvalidArgumentException('Une note est obligatoire pour la réparation simulée.');
        }
        $robot = $this->getRobot($robotId);
        $this->modifier($robotId, function (Robot $actuel) use ($note): void {
            $actuel->notes = $note;
            $actuel->communication = EtatCommunication::CONNECTEE;
        });
        $this->changerStatut($this->getRobot($robotId), StatutRobot::ACTIF, 'reparation');
        if ($robot->equipementId !== null) {
            $equipement = $this->c->equipements()->getEquipement($robot->equipementId);
            if ($equipement->etat !== EtatEquipement::OPERATIONNEL) {
                $this->c->equipements()->changerEtat($equipement->id, EtatEquipement::OPERATIONNEL->value, $note, false);
            }
        }
        $this->emettreRetour($this->getRobot($robotId), 'Réparation SIMULÉE : ' . $note);
    }

    public function reinitialiserSimulation(string $sortieId): void
    {
        $sortie = $this->c->sorties()->trouver($sortieId);
        if ($sortie->statut->estFigee()) {
            throw new InvalidArgumentException('Sortie figée : simulation robot non réinitialisable.');
        }
        foreach ($this->getRobots($sortieId) as $robot) {
            $camp = $sortie->pointCamp;
            $delta = $robot instanceof CH2019 ? 0.0008 : 0.002;
            $position = [
                'latitude' => round(((float) $camp['latitude']) + $delta, 6),
                'longitude' => round(((float) $camp['longitude']) + $delta, 6),
                'horodatage' => maintenantLocal(),
                'fiable' => true,
                'simulation' => true,
            ];
            $this->modifier($robot->id, function (Robot $actuel) use ($position): void {
                $actuel->statut = StatutRobot::ACTIF;
                $actuel->communication = EtatCommunication::CONNECTEE;
                $actuel->positionActuelle = $position;
                $actuel->dernierePositionConnue = $position;
                $actuel->fige = false;
                if ($actuel instanceof QrX16) {
                    $actuel->missionEnCours = 'accompagnement';
                }
            });
            if ($robot->ressourceId !== null) {
                $cible = $robot instanceof CH2019 ? 20.0 : 70.0;
                $this->c->ressources()->corrigerQuantite($robot->ressourceId, $cible, 'réinitialisation de la simulation', null, 'simulation');
            }
            $this->historique($robot->id, 'reinitialisation', null, 'actif');
        }
    }

    public function definirStatutDemo(string $robotId, string $statut): void
    {
        $cible = StatutRobot::tryFrom($statut);
        if ($cible === null) {
            throw new InvalidArgumentException('Statut robot inconnu.');
        }
        $this->changerStatut($this->getRobot($robotId), $cible, 'demo');
    }

    public function ajouterObservation(string $robotId, string $type, string $description, ?string $capteurId, string $gravite): string
    {
        $robot = $this->getRobot($robotId);
        $depot = new ObservationRepository($this->c->stockage2());
        $toutes = $depot->toutes();
        $id = identifiantSuivant('OBS', array_map(static fn (array $o): string => (string) $o['id'], $toutes));
        $toutes[] = [
            'id' => $id,
            'robot_id' => $robot->id,
            'horodatage' => maintenantLocal(),
            'type' => $type,
            'description' => $description,
            'capteur_id' => $capteurId,
            'gravite' => $gravite,
            'simulation' => true,
        ];
        $depot->sauvegarderToutes($toutes);

        return $id;
    }

    /** @return list<array<string, mixed>> */
    public function observations(string $robotId): array
    {
        $liste = array_values(array_filter(
            (new ObservationRepository($this->c->stockage2()))->toutes(),
            static fn (array $o): bool => ($o['robot_id'] ?? '') === $robotId
        ));
        usort($liste, static fn (array $a, array $b): int => strcmp((string) $b['horodatage'], (string) $a['horodatage']));

        return $liste;
    }

    /** @return list<array<string, mixed>> */
    public function historiqueStatuts(string $robotId): array
    {
        $liste = array_values(array_filter(
            $this->c->stockage2()->lireEnregistrements('historique_robots.json'),
            static fn (array $l): bool => ($l['robot_id'] ?? '') === $robotId
        ));
        usort($liste, static fn (array $a, array $b): int => strcmp((string) $b['horodatage'], (string) $a['horodatage']));

        return $liste;
    }

    public function genererValeurSimulee(string $typeCapteur, int $graine): ?float
    {
        $bruit = (($graine % 17) - 8) / 8;
        return match ($typeCapteur) {
            'qualite_air' => round(42 + 8 * $bruit, 1),
            'niveau_sonore' => round(36 + 6 * $bruit, 1),
            default => null,
        };
    }

    public function figerSortie(string $sortieId): void
    {
        $tous = $this->depot()->tous();
        foreach ($tous as $robot) {
            if ($robot->sortieId === $sortieId) {
                $robot->fige = true;
            }
        }
        $this->depot()->sauvegarderTous($tous);
    }

    public function distanceCamp(Robot $robot): ?float
    {
        $position = $robot->communication === EtatCommunication::PERDUE
            ? $robot->dernierePositionConnue
            : $robot->positionActuelle;
        if (!is_array($position)) {
            return null;
        }
        $camp = $this->c->sorties()->trouver($robot->sortieId)->pointCamp;

        return round(haversineMetres(
            (float) $position['latitude'],
            (float) $position['longitude'],
            (float) $camp['latitude'],
            (float) $camp['longitude']
        ));
    }

    /** @return list<array<string, mixed>> */
    private function capteursAffiches(CH2019 $robot): array
    {
        $releve = $this->c->environnement()->getDernierReleve();
        $capteurs = $robot->capteurs;
        foreach ($capteurs as &$capteur) {
            $capteur['simulation'] = true;
            if ($capteur['type'] === 'temperature' && $releve !== null) {
                $capteur['derniere_valeur'] = $releve->temperatureC;
                $capteur['horodatage'] = $releve->horodatage;
                $capteur['origine'] = 'releve_environnement_simule';
            } elseif ($capteur['type'] === 'humidite' && $releve !== null) {
                $capteur['derniere_valeur'] = $releve->humiditePourcent;
                $capteur['horodatage'] = $releve->horodatage;
                $capteur['origine'] = 'releve_environnement_simule';
            } elseif (in_array($capteur['type'], ['qualite_air', 'niveau_sonore'], true) && $capteur['derniere_valeur'] === null) {
                $capteur['derniere_valeur'] = $this->genererValeurSimulee($capteur['type'], crc32($robot->id . $capteur['type']));
                $capteur['horodatage'] = $capteur['horodatage'] ?? maintenantLocal();
                $capteur['origine'] = 'genererValeurSimulee';
            }
        }
        unset($capteur);

        return $capteurs;
    }

    /** @return list<array<string, mixed>> */
    private function capteursInitiaux(): array
    {
        return [
            ['id' => 'CAP-TEMP', 'nom' => 'Température', 'type' => 'temperature', 'etat' => 'actif', 'derniere_valeur' => null, 'unite' => '°C', 'horodatage' => null, 'simulation' => true],
            ['id' => 'CAP-HUM', 'nom' => 'Humidité', 'type' => 'humidite', 'etat' => 'actif', 'derniere_valeur' => null, 'unite' => '%', 'horodatage' => null, 'simulation' => true],
            ['id' => 'CAP-IR', 'nom' => 'Caméra infrarouge', 'type' => 'camera_infrarouge', 'etat' => 'actif', 'derniere_valeur' => null, 'unite' => null, 'horodatage' => maintenantLocal(), 'simulation' => true],
            ['id' => 'CAP-MVT', 'nom' => 'Détecteur de mouvement', 'type' => 'detecteur_mouvement', 'etat' => 'actif', 'derniere_valeur' => null, 'unite' => null, 'horodatage' => maintenantLocal(), 'simulation' => true],
            ['id' => 'CAP-AIR', 'nom' => 'Qualité de l\'air', 'type' => 'qualite_air', 'etat' => 'actif', 'derniere_valeur' => null, 'unite' => 'indice', 'horodatage' => null, 'simulation' => true],
            ['id' => 'CAP-SON', 'nom' => 'Niveau sonore', 'type' => 'niveau_sonore', 'etat' => 'actif', 'derniere_valeur' => null, 'unite' => 'dB', 'horodatage' => null, 'simulation' => true],
        ];
    }

    private function changerStatut(Robot $robot, StatutRobot $statut, string $raison): void
    {
        $ancien = $robot->statut->value;
        if ($robot->statut === $statut) {
            return;
        }
        $this->modifier($robot->id, function (Robot $actuel) use ($statut): void {
            $actuel->statut = $statut;
            $actuel->derniereMiseAJour = maintenantLocal();
        });
        $this->historique($robot->id, 'statut', $ancien, $statut->value, $raison);
        $this->c->journal()->ajouter($robot->sortieId, 'robot_statut', [
            'robot_id' => $robot->id,
            'ancien' => $ancien,
            'nouveau' => $statut->value,
            'simulation' => true,
        ]);
    }

    private function emettreRetour(Robot $robot, string $description): void
    {
        $this->c->evenements()->emettre([
            'sortie_id' => $robot->sortieId,
            'type' => 'robot_retour_normal',
            'robot_id' => $robot->id,
            'robot_nom' => $robot->nom,
            'description' => $description . ' Aucun robot réel n\'est contrôlé.',
            'gravite' => 'info',
        ], 'robot-statut:' . $robot->id, 'normal');
        $this->c->evenements()->definirNiveau('robot-communication:' . $robot->id, 'connectee');
    }

    private function verifierActif(Robot $robot): void
    {
        $this->verifierModifiable($robot);
        if ($robot->statut === StatutRobot::EN_PANNE || $robot->statut === StatutRobot::HORS_LIGNE) {
            throw new InvalidArgumentException('Action simulée impossible : robot en panne ou hors ligne.');
        }
    }

    private function verifierModifiable(Robot $robot): void
    {
        if ($robot->fige) {
            throw new InvalidArgumentException('Robot figé : sortie terminée ou interrompue.');
        }
        $sortie = $this->c->sorties()->trouver($robot->sortieId);
        if ($sortie->statut->estFigee()) {
            throw new InvalidArgumentException('Sortie terminée : robots en lecture seule.');
        }
    }

    private function historique(string $robotId, string $type, ?string $ancien, ?string $nouveau, string $raison = ''): void
    {
        $lignes = $this->c->stockage2()->lireEnregistrements('historique_robots.json');
        $lignes[] = [
            'horodatage' => maintenantLocal(),
            'robot_id' => $robotId,
            'type' => $type,
            'ancien' => $ancien,
            'nouveau' => $nouveau,
            'raison' => $raison,
            'simulation' => true,
        ];
        $this->c->stockage2()->ecrireEnregistrements('historique_robots.json', $lignes);
    }

    private function modifier(string $id, callable $action): void
    {
        $tous = $this->depot()->tous();
        foreach ($tous as $robot) {
            if ($robot->id !== $id) {
                continue;
            }
            $action($robot);
            $this->depot()->sauvegarderTous($tous);

            return;
        }
        throw new InvalidArgumentException('Robot inconnu : ' . $id);
    }

    private function depot(): RobotRepository
    {
        return new RobotRepository($this->c->stockage2());
    }
}
