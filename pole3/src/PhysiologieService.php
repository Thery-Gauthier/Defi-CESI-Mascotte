<?php

declare(strict_types=1);

final class PhysiologieService
{
    public function __construct(private Conteneur $c)
    {
    }

    /** @return array<string, mixed> */
    public function configuration(): array
    {
        if (!is_file($this->c->stockage3()->chemin('config_physiologie.json'))) {
            $this->c->stockage3()->ecrireObjet('config_physiologie.json', $this->configurationParDefaut());
        }

        return $this->c->stockage3()->lireObjet('config_physiologie.json');
    }

    public function modifierConfiguration(array $saisie): void
    {
        $config = $this->configuration();
        foreach ($saisie as $cle => $valeur) {
            if ($cle === 'schema_version') {
                continue;
            }
            $config[$cle] = $valeur;
        }
        $this->c->stockage3()->ecrireObjet('config_physiologie.json', $config);
    }

    /** @return list<array<string, mixed>> */
    public function cartes(): array
    {
        $cartes = [];
        foreach ($this->catalogue() as $mesure => $meta) {
            $dernier = $this->dernierPoint($mesure);
            $etat = $this->etatPoint($mesure, $dernier);
            $cartes[] = [
                'mesure' => $mesure,
                'libelle' => $meta['libelle'],
                'unite' => $meta['unite'],
                'valeur' => $etat === 'indisponible' ? null : ($dernier['valeur'] ?? null),
                'horodatage' => $dernier['horodatage'] ?? null,
                'etat' => $etat,
                'anciennete' => $dernier === null ? null : $this->texteAnciennete((string) $dernier['horodatage']),
                'tendance' => $this->tendance($mesure),
                'simulation' => true,
                'explication' => $meta['explication'] ?? null,
            ];
        }

        return $cartes;
    }

    public function tic(): void
    {
        $etat = $this->etat();
        $maintenant = maintenantUtc();
        foreach (['rythme_cardiaque', 'temperature_corporelle', 'activite', 'hydratation'] as $mesure) {
            if (!empty($etat['absences'][$mesure])) {
                $this->ajouterPoint($mesure, null, 'indisponible', $maintenant);
                continue;
            }
            $base = $etat['forcage'][$mesure] ?? $this->valeurCouranteOuBase($mesure);
            $bruit = (((crc32($mesure . $maintenant) % 7) - 3) * 0.15);
            $valeur = round($base + $bruit, 1);
            $this->ajouterPoint($mesure, $valeur, 'recente', $maintenant);
        }
        $this->calculerFatigue($maintenant);
        $this->evaluer();
    }

    public function injecter(string $mesure, float $valeur): void
    {
        $this->verifierMesure($mesure);
        $etat = $this->etat();
        $etat['forcage'][$mesure] = $valeur;
        $etat['absences'][$mesure] = false;
        $this->sauver($etat);
        $this->ajouterPoint($mesure, $valeur, 'recente', maintenantUtc());
        if ($mesure !== 'fatigue') {
            $this->calculerFatigue(maintenantUtc());
        }
        $this->evaluer();
    }

    public function simulerAbsence(string $mesure): void
    {
        $this->verifierMesure($mesure);
        $etat = $this->etat();
        $etat['absences'][$mesure] = true;
        unset($etat['forcage'][$mesure]);
        $this->sauver($etat);
        $this->ajouterPoint($mesure, null, 'indisponible', maintenantUtc());
        $this->evaluer();
    }

    public function vieillir(string $mesure, int $minutes): void
    {
        $points = $this->points();
        $trouve = false;
        for ($i = count($points) - 1; $i >= 0; $i--) {
            if ($points[$i]['mesure'] !== $mesure || $points[$i]['valeur'] === null) {
                continue;
            }
            $moment = new DateTimeImmutable((string) $points[$i]['horodatage']);
            $points[$i]['horodatage'] = $moment->modify('-' . $minutes . ' minutes')->format('Y-m-d\TH:i:s\Z');
            $trouve = true;
            break;
        }
        if (!$trouve) {
            throw new InvalidArgumentException('Aucune valeur à vieillir pour cette mesure.');
        }
        $this->ecrirePoints($points);
        $this->evaluer();
    }

    /** @return list<array<string, mixed>> */
    public function historique(?string $mesure = null, ?string $debut = null, ?string $fin = null): array
    {
        $liste = $this->points();
        $liste = array_values(array_filter($liste, static function (array $point) use ($mesure, $debut, $fin): bool {
            if ($mesure !== null && $mesure !== '' && $point['mesure'] !== $mesure) {
                return false;
            }
            if ($debut !== null && $debut !== '' && $point['horodatage'] < $debut) {
                return false;
            }
            if ($fin !== null && $fin !== '' && $point['horodatage'] > $fin) {
                return false;
            }

            return true;
        }));
        usort($liste, static fn (array $a, array $b): int => strcmp((string) $b['horodatage'], (string) $a['horodatage']));

        return $liste;
    }

    public function evaluer(): void
    {
        $config = $this->configuration()['mesures'];
        foreach ($config as $mesure => $regle) {
            $dernier = $this->dernierPoint($mesure);
            $etatPoint = $this->etatPoint($mesure, $dernier);
            if ($etatPoint === 'indisponible') {
                $this->c->alertes()->traiterEvenement([
                    'type' => 'communication',
                    'source' => 'physiologie:' . $mesure,
                    'date_heure' => maintenantUtc(),
                    'description' => 'Mesure non reçue depuis le délai configuré : ' . $mesure . '. Aucune alerte de seuil n\'est produite.',
                    'gravite' => 'moyenne',
                    'regle_id' => 'R-DONNEE',
                    'simulation' => true,
                    'donnees' => ['mesure' => $mesure, 'etat' => 'indisponible'],
                ]);
                continue;
            }
            if ($etatPoint !== 'recente' || $dernier === null || $dernier['valeur'] === null) {
                continue;
            }
            $niveau = $this->classer($mesure, (float) $dernier['valeur'], $regle);
            $memoire = $this->etat()['depassements'][$mesure] ?? null;
            if ($niveau === null) {
                if (is_array($memoire)) {
                    $this->memoriser($mesure, null);
                    $this->c->alertes()->traiterEvenement([
                        'type' => 'sante',
                        'source' => 'physiologie:' . $mesure,
                        'date_heure' => maintenantUtc(),
                        'description' => 'La valeur simulée de ' . $mesure . ' est revenue dans la plage configurée, marge de retour comprise.',
                        'gravite' => 'faible',
                        'regle_id' => $regle['regle_id'],
                        'retour_normal' => true,
                        'simulation' => true,
                    ]);
                }
                continue;
            }
            $depuis = is_array($memoire) && ($memoire['code'] ?? '') === $niveau['code']
                ? (string) $memoire['depuis']
                : maintenantUtc();
            $this->memoriser($mesure, ['code' => $niveau['code'], 'depuis' => $depuis]);
            $age = (new DateTimeImmutable('now'))->getTimestamp() - (new DateTimeImmutable($depuis))->getTimestamp();
            if ($age < (int) ($regle['duree_depassement_s'] ?? 0)) {
                continue;
            }
            $this->c->alertes()->traiterEvenement([
                'type' => 'sante',
                'source' => 'physiologie:' . $mesure,
                'date_heure' => (string) $dernier['horodatage'],
                'description' => 'Valeur simulée au-dessus ou en dessous du seuil configuré : ' . $mesure . ' = ' . $dernier['valeur'] . ' ' . $regle['unite'] . '.',
                'gravite' => $niveau['gravite'],
                'regle_id' => $regle['regle_id'],
                'simulation' => true,
                'donnees' => [
                    'mesure' => $mesure,
                    'valeur' => $dernier['valeur'],
                    'unite' => $regle['unite'],
                    'seuil' => $niveau['seuil'],
                    'horodatage' => $dernier['horodatage'],
                    'simulation' => true,
                ],
            ]);
        }
    }

    public function initialiserNormal(): void
    {
        $this->c->stockage3()->ecrireObjet('physiologie.json', [
            'points' => [],
            'forcage' => [],
            'absences' => [],
            'depassements' => [],
        ]);
        $this->c->stockage3()->ecrireObjet('config_physiologie.json', $this->configurationParDefaut());
        $maintenant = maintenantUtc();
        foreach (['rythme_cardiaque' => 72, 'temperature_corporelle' => 36.7, 'activite' => 42, 'hydratation' => 76] as $mesure => $valeur) {
            $this->ajouterPoint($mesure, (float) $valeur, 'recente', $maintenant);
        }
        $this->calculerFatigue($maintenant);
    }

    /** @return list<array<string, mixed>> */
    public function resumePourOrion(): array
    {
        $resume = [];
        foreach ($this->cartes() as $carte) {
            $resume[] = [
                'mesure' => $carte['mesure'],
                'valeur' => $carte['valeur'],
                'unite' => $carte['unite'],
                'etat' => $carte['etat'],
                'horodatage' => $carte['horodatage'],
                'simulation' => true,
                'mention' => 'Donnée fictive de démonstration.',
            ];
        }

        return $resume;
    }

    /** @return array{sens: string, libelle: string} */
    public function tendance(string $mesure): array
    {
        $regle = $this->configuration()['mesures'][$mesure] ?? null;
        $fenetre = (int) ($regle['tendance_fenetre'] ?? 6);
        $seuil = (float) ($regle['tendance_seuil'] ?? 2);
        $valeurs = [];
        foreach (array_reverse($this->points()) as $point) {
            if ($point['mesure'] === $mesure && $point['valeur'] !== null) {
                $valeurs[] = (float) $point['valeur'];
            }
            if (count($valeurs) >= $fenetre) {
                break;
            }
        }
        if (count($valeurs) < 4) {
            return ['sens' => 'indisponible', 'libelle' => 'Tendance indisponible (données insuffisantes)'];
        }
        $moitie = (int) floor(count($valeurs) / 2);
        $anciens = array_slice($valeurs, 0, $moitie);
        $recents = array_slice($valeurs, -$moitie);
        $delta = (array_sum($recents) / count($recents)) - (array_sum($anciens) / count($anciens));
        if ($delta > $seuil) {
            return ['sens' => 'hausse', 'libelle' => 'En hausse'];
        }
        if ($delta < -$seuil) {
            return ['sens' => 'baisse', 'libelle' => 'En baisse'];
        }

        return ['sens' => 'stable', 'libelle' => 'Stable'];
    }

    /** @return array<string, mixed> */
    private function configurationParDefaut(): array
    {
        return [
            'avertissement' => 'Données de surveillance simulées – ne constitue pas un diagnostic médical. Seuils de démonstration, à valider.',
            'mesures' => [
                'rythme_cardiaque' => ['libelle' => 'Rythme cardiaque', 'unite' => 'bpm', 'base' => 72, 'bas_attention' => 45, 'bas_critique' => 40, 'haut_attention' => 110, 'haut_critique' => 130, 'gravite_attention' => 'moyenne', 'gravite_critique' => 'critique', 'recente_min' => 5, 'ancienne_min' => 15, 'hysteresis' => 3, 'duree_depassement_s' => 0, 'tendance_fenetre' => 6, 'tendance_seuil' => 4, 'regle_id' => 'R-SANTE-FC'],
                'temperature_corporelle' => ['libelle' => 'Température corporelle', 'unite' => '°C', 'base' => 36.7, 'bas_attention' => 35.5, 'bas_critique' => 35.0, 'haut_attention' => 37.8, 'haut_critique' => 38.5, 'gravite_attention' => 'moyenne', 'gravite_critique' => 'critique', 'recente_min' => 5, 'ancienne_min' => 15, 'hysteresis' => 0.2, 'duree_depassement_s' => 0, 'tendance_fenetre' => 6, 'tendance_seuil' => 0.2, 'regle_id' => 'R-SANTE-TEMP'],
                'activite' => ['libelle' => 'Activité', 'unite' => 'pas/min', 'base' => 42, 'bas_attention' => null, 'bas_critique' => null, 'haut_attention' => null, 'haut_critique' => null, 'gravite_attention' => 'faible', 'gravite_critique' => 'moyenne', 'recente_min' => 5, 'ancienne_min' => 15, 'hysteresis' => 1, 'duree_depassement_s' => 0, 'tendance_fenetre' => 6, 'tendance_seuil' => 5, 'regle_id' => 'R-ACT'],
                'hydratation' => ['libelle' => 'Hydratation', 'unite' => '%', 'base' => 76, 'bas_attention' => 60, 'bas_critique' => 40, 'haut_attention' => null, 'haut_critique' => null, 'gravite_attention' => 'moyenne', 'gravite_critique' => 'elevee', 'recente_min' => 5, 'ancienne_min' => 15, 'hysteresis' => 3, 'duree_depassement_s' => 0, 'tendance_fenetre' => 6, 'tendance_seuil' => 2, 'regle_id' => 'R-SANTE-HYD'],
                'fatigue' => ['libelle' => 'Fatigue estimée', 'unite' => '%', 'base' => 20, 'bas_attention' => null, 'bas_critique' => null, 'haut_attention' => 70, 'haut_critique' => 85, 'gravite_attention' => 'moyenne', 'gravite_critique' => 'elevee', 'recente_min' => 5, 'ancienne_min' => 15, 'hysteresis' => 4, 'duree_depassement_s' => 0, 'tendance_fenetre' => 6, 'tendance_seuil' => 3, 'regle_id' => 'R-SANTE-FAT', 'explication' => 'Score simulé de 0 à 100. Méthode de démonstration : 40 % de l\'écart du rythme au-dessus de 70 bpm, 30 % du déficit d\'hydratation sous 80 %, 30 % si l\'activité est inférieure à 30 pas/min. Ce n\'est pas une mesure médicale. Si une entrée manque, la fatigue est indisponible.'],
            ],
        ];
    }

    /** @return array<string, array<string, mixed>> */
    private function catalogue(): array
    {
        return $this->configuration()['mesures'];
    }

    private function calculerFatigue(string $horodatage): void
    {
        $fc = $this->dernierPoint('rythme_cardiaque');
        $hyd = $this->dernierPoint('hydratation');
        $act = $this->dernierPoint('activite');
        if ($fc === null || $hyd === null || $act === null || $fc['valeur'] === null || $hyd['valeur'] === null || $act['valeur'] === null) {
            $this->ajouterPoint('fatigue', null, 'indisponible', $horodatage);

            return;
        }
        if ($this->etatPoint('rythme_cardiaque', $fc) === 'indisponible' || $this->etatPoint('hydratation', $hyd) === 'indisponible') {
            $this->ajouterPoint('fatigue', null, 'indisponible', $horodatage);

            return;
        }
        $partFc = max(0, ((float) $fc['valeur']) - 70) / 60 * 100;
        $partHyd = max(0, 80 - (float) $hyd['valeur']) / 80 * 100;
        $partAct = max(0, 30 - (float) $act['valeur']) / 30 * 100;
        $score = round(min(100, 0.4 * $partFc + 0.3 * $partHyd + 0.3 * $partAct), 1);
        $this->ajouterPoint('fatigue', $score, 'recente', $horodatage);
    }

    /** @param array<string, mixed> $regle @return array{code: string, gravite: string, seuil: float}|null */
    private function classer(string $mesure, float $valeur, array $regle): ?array
    {
        $hyst = (float) ($regle['hysteresis'] ?? 0);
        $memoire = $this->etat()['depassements'][$mesure] ?? null;
        $tests = [
            ['haut', $regle['haut_critique'] ?? null, 'critique', $regle['gravite_critique']],
            ['bas', $regle['bas_critique'] ?? null, 'critique', $regle['gravite_critique']],
            ['haut', $regle['haut_attention'] ?? null, 'attention', $regle['gravite_attention']],
            ['bas', $regle['bas_attention'] ?? null, 'attention', $regle['gravite_attention']],
        ];
        foreach ($tests as [$sens, $seuil, $code, $gravite]) {
            if ($seuil === null) {
                continue;
            }
            $franchi = $sens === 'haut' ? $valeur >= (float) $seuil : $valeur <= (float) $seuil;
            if ($franchi) {
                return ['code' => $code . '_' . $sens, 'gravite' => (string) $gravite, 'seuil' => (float) $seuil];
            }
        }
        if (is_array($memoire)) {
            foreach ($tests as [$sens, $seuil, $code, $gravite]) {
                if ($seuil === null || ($memoire['code'] ?? '') !== $code . '_' . $sens) {
                    continue;
                }
                $encore = $sens === 'haut'
                    ? $valeur >= ((float) $seuil - $hyst)
                    : $valeur <= ((float) $seuil + $hyst);
                if ($encore) {
                    return ['code' => $code . '_' . $sens, 'gravite' => (string) $gravite, 'seuil' => (float) $seuil];
                }
            }
        }

        return null;
    }

    /** @param array{code: string, depuis: string}|null $memoire */
    private function memoriser(string $mesure, ?array $memoire): void
    {
        $etat = $this->etat();
        if ($memoire === null) {
            unset($etat['depassements'][$mesure]);
        } else {
            $etat['depassements'][$mesure] = $memoire;
        }
        $this->sauver($etat);
    }

    private function etatPoint(string $mesure, ?array $point): string
    {
        if ($point === null || $point['valeur'] === null) {
            return 'indisponible';
        }
        $regle = $this->catalogue()[$mesure] ?? [];
        $age = max(0, (new DateTimeImmutable('now', new DateTimeZone('UTC')))->getTimestamp() - (new DateTimeImmutable((string) $point['horodatage']))->getTimestamp()) / 60;
        $recente = (float) ($regle['recente_min'] ?? 5);
        $ancienne = (float) ($regle['ancienne_min'] ?? 15);
        if ($age <= $recente) {
            return 'recente';
        }
        if ($age <= $ancienne) {
            return 'ancienne';
        }

        return 'indisponible';
    }

    private function texteAnciennete(string $horodatage): string
    {
        $minutes = (int) round(max(0, (new DateTimeImmutable('now', new DateTimeZone('UTC')))->getTimestamp() - (new DateTimeImmutable($horodatage))->getTimestamp()) / 60);
        if ($minutes < 1) {
            return 'à l\'instant';
        }

        return 'il y a ' . $minutes . ' min';
    }

    private function valeurCouranteOuBase(string $mesure): float
    {
        $dernier = $this->dernierPoint($mesure);
        if ($dernier !== null && $dernier['valeur'] !== null) {
            return (float) $dernier['valeur'];
        }

        return (float) ($this->catalogue()[$mesure]['base'] ?? 0);
    }

    public function evoluer(): void
    {
        $horodatage = maintenantLocal();
        $amplitudes = [
            'rythme_cardiaque' => 1.4,
            'temperature_corporelle' => 0.04,
            'hydratation' => 0.3,
            'activite' => 0.6,
        ];
        foreach ($amplitudes as $mesure => $amplitude) {
            $meta = $this->catalogue()[$mesure] ?? null;
            if ($meta === null) {
                continue;
            }
            $dernier = $this->dernierPoint($mesure);
            $base = (float) ($meta['base'] ?? 0);
            $valeur = $dernier !== null && $dernier['valeur'] !== null ? (float) $dernier['valeur'] : $base;
            $valeur = $base + ($valeur - $base) * 0.82 + sin(time() / 70 + strlen($mesure)) * $amplitude;
            $this->ajouterPoint($mesure, round($valeur, 1), 'recente', $horodatage);
        }
        $this->calculerFatigue($horodatage);
    }

    private function ajouterPoint(string $mesure, ?float $valeur, string $etat, string $horodatage): void
    {
        $points = $this->points();
        $ids = array_map(static fn (array $p): string => (string) $p['id'], $points);
        $meta = $this->catalogue()[$mesure] ?? ['unite' => ''];
        $points[] = [
            'id' => identifiantSuivant('MES', $ids),
            'mesure' => $mesure,
            'valeur' => $valeur,
            'unite' => $meta['unite'] ?? '',
            'horodatage' => $horodatage,
            'etat' => $etat,
            'simulation' => true,
        ];
        $this->ecrirePoints($points);
    }

    /** @return array<string, mixed>|null */
    private function dernierPoint(string $mesure): ?array
    {
        $dernier = null;
        foreach ($this->points() as $point) {
            if ($point['mesure'] === $mesure && ($dernier === null || $point['horodatage'] >= $dernier['horodatage'])) {
                $dernier = $point;
            }
        }

        return $dernier;
    }

    /** @return list<array<string, mixed>> */
    private function points(): array
    {
        return array_values($this->etat()['points'] ?? []);
    }

    /** @param list<array<string, mixed>> $points */
    private function ecrirePoints(array $points): void
    {
        $etat = $this->etat();
        $etat['points'] = $points;
        $this->sauver($etat);
    }

    private function verifierMesure(string $mesure): void
    {
        if (!isset($this->catalogue()[$mesure])) {
            throw new InvalidArgumentException('Mesure inconnue.');
        }
    }

    /** @return array<string, mixed> */
    private function etat(): array
    {
        if (!is_file($this->c->stockage3()->chemin('physiologie.json'))) {
            return ['points' => [], 'forcage' => [], 'absences' => [], 'depassements' => []];
        }

        return array_merge(
            ['points' => [], 'forcage' => [], 'absences' => [], 'depassements' => []],
            $this->c->stockage3()->lireObjet('physiologie.json')
        );
    }

    /** @param array<string, mixed> $etat */
    private function sauver(array $etat): void
    {
        $this->c->stockage3()->ecrireObjet('physiologie.json', $etat);
    }
}
