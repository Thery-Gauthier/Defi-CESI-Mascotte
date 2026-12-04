<?php

declare(strict_types=1);

final class TeleassistanceService
{
    public function __construct(private Conteneur $c)
    {
    }

    /** @return array<string, mixed> */
    public function configuration(): array
    {
        $defaut = [
            'intervalle_confirmation_s' => 120,
            'delai_escalade_s' => 30,
            'immobilite_s' => 90,
            'distance_ecart_m' => 80,
            'commentaire' => 'Délais courts pour la démonstration. Une valeur réaliste, par exemple 1800 secondes, se change dans ce fichier.',
        ];
        if (!is_file($this->c->stockage3()->chemin('config_teleassistance.json'))) {
            $this->c->stockage3()->ecrireObjet('config_teleassistance.json', $defaut);
        }

        return array_merge($defaut, $this->c->stockage3()->lireObjet('config_teleassistance.json'));
    }

    /** @return array<string, mixed> */
    public function vue(): array
    {
        $etat = $this->etat();
        $echeance = new DateTimeImmutable((string) $etat['echeance']);
        $reste = $echeance->getTimestamp() - (new DateTimeImmutable('now', new DateTimeZone('UTC')))->getTimestamp();

        return [
            'derniere_confirmation' => $etat['derniere_confirmation'],
            'echeance' => $etat['echeance'],
            'secondes_restantes' => $reste,
            'en_attente' => $reste < 0,
            'position' => $etat['position'],
            'immobilite_depuis' => $etat['immobilite_depuis'],
            'distance_itineraire_m' => $this->distanceItineraire($etat['position']),
            'simulation' => true,
            'mention' => 'La confirmation est locale. Elle ne contacte pas un centre de secours.',
        ];
    }

    public function confirmer(string $utilisateur = 'explorateur'): void
    {
        $config = $this->configuration();
        $etat = $this->etat();
        $etat['derniere_confirmation'] = maintenantUtc();
        $etat['echeance'] = $this->plusTard((int) $config['intervalle_confirmation_s']);
        $etat['immobilite_depuis'] = null;
        $this->sauver($etat);
        $this->c->alertes()->traiterEvenement([
            'type' => 'communication',
            'source' => 'explorateur',
            'date_heure' => maintenantUtc(),
            'description' => 'Présence confirmée localement par l\'explorateur (simulation).',
            'gravite' => 'faible',
            'regle_id' => 'R-PRES',
            'retour_normal' => true,
            'simulation' => true,
        ], $utilisateur);
    }

    public function demanderAide(string $motif): void
    {
        $motif = trim($motif);
        if ($motif === '') {
            throw new InvalidArgumentException('Le motif de la demande simulée est obligatoire.');
        }
        $this->c->alertes()->traiterEvenement([
            'type' => 'urgence',
            'source' => 'explorateur',
            'date_heure' => maintenantUtc(),
            'description' => 'Demande d\'aide simulée : ' . $motif . '. Aucun secours réel n\'est contacté.',
            'gravite' => 'elevee',
            'regle_id' => 'R-AIDE',
            'simulation' => true,
            'donnees' => ['motif' => $motif],
        ]);
    }

    public function definirPosition(float $latitude, float $longitude, bool $fraiche = true): void
    {
        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            throw new InvalidArgumentException('Position simulée hors limites.');
        }
        $etat = $this->etat();
        $precedente = $etat['position'];
        $distance = 0.0;
        if (isset($precedente['latitude'], $precedente['longitude'])) {
            $distance = haversineMetres($latitude, $longitude, (float) $precedente['latitude'], (float) $precedente['longitude']);
        }
        $etat['position'] = [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'horodatage' => $fraiche ? maintenantUtc() : $this->plusTard(-3600),
            'simulation' => true,
            'etat' => $fraiche ? 'recente' : 'ancienne',
        ];
        if ($distance > 15) {
            $etat['immobilite_depuis'] = null;
        } elseif ($etat['immobilite_depuis'] === null) {
            $etat['immobilite_depuis'] = maintenantUtc();
        }
        $this->sauver($etat);
    }

    public function simulerImmobilite(): void
    {
        $etat = $this->etat();
        $etat['immobilite_depuis'] = $this->plusTard(-((int) $this->configuration()['immobilite_s'] + 5));
        $this->sauver($etat);
        $this->actualiser();
    }

    public function laisserEcheancePasser(): void
    {
        $etat = $this->etat();
        $etat['echeance'] = $this->plusTard(-5);
        $etat['derniere_confirmation'] = $this->plusTard(-((int) $this->configuration()['intervalle_confirmation_s'] + 5));
        $this->sauver($etat);
        $this->actualiser();
    }

    public function deplacerHorsItineraire(): void
    {
        $camp = $this->camp();
        $this->definirPosition((float) $camp['latitude'] + 0.02, (float) $camp['longitude'] + 0.02);
        $this->actualiser();
    }

    public function actualiser(): void
    {
        $etat = $this->etat();
        $config = $this->configuration();
        $maintenant = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $echeance = new DateTimeImmutable((string) $etat['echeance']);
        $absence = $maintenant > $echeance;
        $immobile = false;
        if ($etat['immobilite_depuis'] !== null) {
            $depuis = new DateTimeImmutable((string) $etat['immobilite_depuis']);
            $immobile = ($maintenant->getTimestamp() - $depuis->getTimestamp()) >= (int) $config['immobilite_s'];
        }
        $distance = $this->distanceItineraire($etat['position']);
        $hors = $distance !== null && $distance > (float) $config['distance_ecart_m'];
        if ($absence) {
            $this->c->alertes()->traiterEvenement([
                'type' => 'communication',
                'source' => 'explorateur',
                'date_heure' => (string) $etat['echeance'],
                'description' => $immobile
                    ? 'Absence de confirmation locale et immobilité prolongée (simulation). Gravité relevée par la combinaison des deux règles.'
                    : 'Absence de confirmation locale dans le délai de démonstration (simulation).',
                'gravite' => $immobile ? 'critique' : 'elevee',
                'regle_id' => 'R-PRES',
                'simulation' => true,
                'donnees' => ['recapitulatif' => $this->dernieresInformations(), 'immobilite' => $immobile],
            ]);
        }
        if ($immobile) {
            $this->c->alertes()->traiterEvenement([
                'type' => 'navigation',
                'source' => 'position-simulee',
                'date_heure' => (string) $etat['immobilite_depuis'],
                'description' => 'Position simulée inchangée au-delà du délai configuré.',
                'gravite' => 'moyenne',
                'regle_id' => 'R-IMMO',
                'simulation' => true,
            ]);
        } else {
            $this->c->alertes()->traiterEvenement([
                'type' => 'navigation',
                'source' => 'position-simulee',
                'date_heure' => maintenantUtc(),
                'description' => 'Un déplacement simulé a été observé.',
                'gravite' => 'faible',
                'regle_id' => 'R-IMMO',
                'retour_normal' => true,
                'simulation' => true,
            ]);
        }
        if ($hors) {
            $this->c->alertes()->traiterEvenement([
                'type' => 'navigation',
                'source' => 'itineraire-simule',
                'date_heure' => maintenantUtc(),
                'description' => 'Écart simulé à l\'itinéraire : ' . (int) $distance . ' m.',
                'gravite' => 'moyenne',
                'regle_id' => 'R-NAV',
                'simulation' => true,
                'donnees' => ['distance_m' => $distance, 'position' => $etat['position']],
            ]);
        } else {
            $this->c->alertes()->traiterEvenement([
                'type' => 'navigation',
                'source' => 'itineraire-simule',
                'date_heure' => maintenantUtc(),
                'description' => 'Position simulée de nouveau proche de l\'itinéraire.',
                'gravite' => 'faible',
                'regle_id' => 'R-NAV',
                'retour_normal' => true,
                'simulation' => true,
            ]);
        }
    }

    /** Lecture seule : utilisée pendant une transmission, sans créer d'alerte. */
    public function dernieresInformations(): array
    {
        $etat = $this->etat();
        $mission = $this->c->expeditions()->getMissionEnCours();
        $sortie = $mission ? $this->c->sorties()->sortieEnCours($mission->id) : null;

        return [
            'simulation' => true,
            'position' => $etat['position'],
            'derniere_confirmation' => $etat['derniere_confirmation'],
            'connexion' => $this->c->connexion()->etat(),
            'ressources' => $sortie ? $this->c->ressources()->exporterSortie($sortie->id) : null,
            'robots' => $sortie ? $this->c->robots()->exporterListe($sortie->id) : null,
            'physiologie' => $this->c->physiologie()->resumePourOrion(),
            'horodatage' => maintenantUtc(),
        ];
    }

    public function initialiser(): void
    {
        $camp = $this->camp();
        $config = $this->configuration();
        $this->sauver([
            'derniere_confirmation' => maintenantUtc(),
            'echeance' => $this->plusTard((int) $config['intervalle_confirmation_s']),
            'immobilite_depuis' => null,
            'position' => [
                'latitude' => (float) $camp['latitude'] + 0.0004,
                'longitude' => (float) $camp['longitude'] + 0.0004,
                'horodatage' => maintenantUtc(),
                'simulation' => true,
                'etat' => 'recente',
            ],
        ]);
    }

    /** @param array<string, mixed> $position */
    private function distanceItineraire(array $position): ?float
    {
        if (!isset($position['latitude'], $position['longitude']) || ($position['etat'] ?? '') === 'ancienne') {
            return null;
        }
        $mission = $this->c->expeditions()->getMissionEnCours();
        $sortie = $mission ? $this->c->sorties()->sortieEnCours($mission->id) : $this->c->sorties()->sortieEnCours();
        if ($sortie === null || $sortie->itineraire === []) {
            return null;
        }
        $min = null;
        foreach ($sortie->itineraire as $point) {
            $distance = haversineMetres(
                (float) $position['latitude'],
                (float) $position['longitude'],
                (float) $point['latitude'],
                (float) $point['longitude']
            );
            $min = $min === null ? $distance : min($min, $distance);
        }

        return $min;
    }

    /** @return array{nom: string, latitude: float, longitude: float} */
    private function camp(): array
    {
        $mission = $this->c->expeditions()->getMissionEnCours();
        $sortie = $mission ? $this->c->sorties()->sortieEnCours($mission->id) : null;
        if ($sortie !== null && isset($sortie->pointCamp['latitude'])) {
            return $sortie->pointCamp;
        }

        return ['nom' => 'Camp fictif', 'latitude' => -24.75, 'longitude' => 15.30];
    }

    private function plusTard(int $secondes): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify(($secondes >= 0 ? '+' : '') . $secondes . ' seconds')->format('Y-m-d\TH:i:s\Z');
    }

    /** @return array<string, mixed> */
    private function etat(): array
    {
        if (!is_file($this->c->stockage3()->chemin('teleassistance.json'))) {
            $this->initialiser();
        }

        return $this->c->stockage3()->lireObjet('teleassistance.json');
    }

    /** @param array<string, mixed> $etat */
    private function sauver(array $etat): void
    {
        $this->c->stockage3()->ecrireObjet('teleassistance.json', $etat);
    }
}
