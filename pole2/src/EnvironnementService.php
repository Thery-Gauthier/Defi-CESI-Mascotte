<?php

declare(strict_types=1);

final class EnvironnementService
{
    public function __construct(private Conteneur $c)
    {
    }

    /** @return array{ok: bool, message: string, releve: ?ReleveEnvironnement} */
    public function actualiser(): array
    {
        try {
            $releve = $this->fournisseur()->lireMesures();
            $this->validerValeurs($releve->temperatureC, $releve->humiditePourcent, $releve->ventKmh);
            $this->enregistrer($releve, true);
            $this->mettreAJourConfig(['reseau_indisponible' => false, 'episode' => null]);
            $this->definirReseau(true);

            return ['ok' => true, 'message' => 'Relevé des capteurs enregistré.', 'releve' => $releve];
        } catch (MeteoIndisponibleException $e) {
            $this->definirReseau(false);
            $sortie = $this->c->sorties()->sortieEnCours();
            if ($sortie !== null) {
                $this->c->journal()->ajouter($sortie->id, 'echec_actualisation', [
                    'message' => 'Réseau indisponible : dernière valeur connue conservée.',
                ]);
            }

            return [
                'ok' => false,
                'message' => 'Réseau indisponible : dernière valeur connue conservée.',
                'releve' => $this->getDernierReleve(),
            ];
        }
    }

    public function enregistrerManuellement(?float $temperature, ?float $humidite, ?float $vent, ?string $note): ReleveEnvironnement
    {
        $this->validerValeurs($temperature, $humidite, $vent);
        if ($temperature === null && $humidite === null && $vent === null) {
            throw new InvalidArgumentException('Au moins une mesure doit être saisie. Les valeurs absentes restent vides.');
        }
        $releve = (new MeteoProviderManuelle($temperature, $humidite, $vent, $note))->lireMesures();
        $this->enregistrer($releve, true);

        return $releve;
    }

    public function simulerReseauIndisponible(bool $actif): void
    {
        $this->mettreAJourConfig(['reseau_indisponible' => $actif]);
    }

    public function simulerEpisode(string $episode): array
    {
        if (!in_array($episode, ['chaleur', 'froid', 'vent'], true)) {
            throw new InvalidArgumentException('Épisode météo de démonstration inconnu.');
        }
        $this->mettreAJourConfig(['episode' => $episode, 'reseau_indisponible' => false]);

        return $this->actualiser();
    }

    public function getDernierReleve(): ?ReleveEnvironnement
    {
        $etat = $this->etatDernier();
        if ($etat['releve'] === null) {
            return null;
        }

        return ReleveEnvironnement::fromArray($etat['releve']);
    }

    public function calculerFraicheur(?ReleveEnvironnement $releve): FraicheurEnv
    {
        if ($releve === null) {
            return FraicheurEnv::INCONNUE;
        }
        $config = $this->config();
        $age = ageMinutes($releve->horodatage);
        $n = (float) ($config['fraicheur_minutes_a_jour'] ?? 15);
        $m = (float) ($config['fraicheur_minutes_ancienne'] ?? 60);
        if ($age <= $n) {
            return FraicheurEnv::A_JOUR;
        }
        if ($age <= $m) {
            return FraicheurEnv::ANCIENNE;
        }

        return FraicheurEnv::OBSOLETE;
    }

    /** @return list<ReleveEnvironnement> */
    public function getHistorique(?string $debut = null, ?string $fin = null, ?int $limite = null): array
    {
        $releves = $this->tousLesReleves();
        if ($debut !== null && $debut !== '') {
            $debut = normaliserDateIso($debut);
            $releves = array_values(array_filter($releves, static fn (ReleveEnvironnement $r): bool => $r->horodatage >= $debut));
        }
        if ($fin !== null && $fin !== '') {
            $fin = normaliserDateIso($fin);
            $releves = array_values(array_filter($releves, static fn (ReleveEnvironnement $r): bool => $r->horodatage <= $fin));
        }
        usort($releves, static fn (ReleveEnvironnement $a, ReleveEnvironnement $b): int => strcmp($b->horodatage, $a->horodatage));
        if ($limite !== null && $limite > 0) {
            $releves = array_slice($releves, 0, $limite);
        }

        return $releves;
    }

    /** @return array<string, mixed> */
    public function getStatistiques(?string $debut, ?string $fin): array
    {
        $releves = $this->getHistorique($debut, $fin, null);
        $stats = [];
        foreach (['temperature_c' => 'temperatureC', 'humidite_pourcent' => 'humiditePourcent', 'vent_kmh' => 'ventKmh'] as $cle => $prop) {
            $valeurs = [];
            foreach ($releves as $releve) {
                $valeur = $releve->{$prop};
                if ($valeur !== null) {
                    $valeurs[] = $valeur;
                }
            }
            $stats[$cle] = [
                'minimum' => $valeurs === [] ? null : min($valeurs),
                'maximum' => $valeurs === [] ? null : max($valeurs),
                'moyenne' => $valeurs === [] ? null : round(array_sum($valeurs) / count($valeurs), 1),
                'nombre' => count($valeurs),
            ];
        }
        $stats['nombre_releves'] = count($releves);

        return $stats;
    }

    /** @return array<string, mixed> */
    public function synthese(): array
    {
        $releve = $this->getDernierReleve();
        $fraicheur = $this->calculerFraicheur($releve);
        $this->notifierFraicheur($fraicheur);
        $niveaux = [
            'temperature_c' => 'normal',
            'humidite_pourcent' => 'normal',
            'vent_kmh' => 'normal',
        ];
        if ($releve !== null) {
            $niveaux['temperature_c'] = $this->evaluerNiveau(TypeMesureEnv::TEMPERATURE, $releve->temperatureC)['niveau'];
            $niveaux['humidite_pourcent'] = $this->evaluerNiveau(TypeMesureEnv::HUMIDITE, $releve->humiditePourcent)['niveau'];
            $niveaux['vent_kmh'] = $this->evaluerNiveau(TypeMesureEnv::VENT, $releve->ventKmh)['niveau'];
        }
        $etat = $this->etatDernier();

        return [
            'disponible' => $releve !== null,
            'releve' => $releve?->toArray(),
            'fraicheur' => $fraicheur->value,
            'age_minutes' => $releve === null ? null : round(max(0, ageMinutes($releve->horodatage)), 1),
            'reseau_disponible' => $etat['reseau_disponible'],
            'niveaux' => $niveaux,
            'seuils' => $this->seuilsPublics(),
            'simulation' => $releve === null || $releve->estSimulation(),
        ];
    }

    /** @return array{niveau: string, seuil: ?float, sens: ?string} */
    public function evaluerNiveau(TypeMesureEnv $mesure, ?float $valeur): array
    {
        if ($valeur === null) {
            return ['niveau' => NiveauEnv::NORMAL->value, 'seuil' => null, 'sens' => null];
        }
        $seuils = $this->seuils()[$mesure->value] ?? [];
        $candidats = [];
        if (isset($seuils['bas_critique']) && $valeur <= (float) $seuils['bas_critique']) {
            $candidats[] = ['critique', (float) $seuils['bas_critique'], 'bas'];
        } elseif (isset($seuils['haut_critique']) && $valeur >= (float) $seuils['haut_critique']) {
            $candidats[] = ['critique', (float) $seuils['haut_critique'], 'haut'];
        } elseif (isset($seuils['bas_attention']) && $valeur <= (float) $seuils['bas_attention']) {
            $candidats[] = ['attention', (float) $seuils['bas_attention'], 'bas'];
        } elseif (isset($seuils['haut_attention']) && $valeur >= (float) $seuils['haut_attention']) {
            $candidats[] = ['attention', (float) $seuils['haut_attention'], 'haut'];
        }
        if ($candidats === []) {
            return ['niveau' => NiveauEnv::NORMAL->value, 'seuil' => null, 'sens' => null];
        }

        return ['niveau' => $candidats[0][0], 'seuil' => $candidats[0][1], 'sens' => $candidats[0][2]];
    }

    /** @param array<string, mixed> $saisie */
    public function modifierSeuils(array $saisie, string $auteur): void
    {
        $auteur = trim($auteur);
        if ($auteur === '') {
            throw new InvalidArgumentException('Indiquez qui modifie les seuils.');
        }
        $seuils = $this->seuils();
        foreach ($seuils as $mesure => $valeurs) {
            foreach ($valeurs as $cle => $ancienne) {
                $champ = $mesure . '__' . $cle;
                if (!array_key_exists($champ, $saisie)) {
                    continue;
                }
                $brut = trim((string) $saisie[$champ]);
                $seuils[$mesure][$cle] = $brut === '' ? null : (float) str_replace(',', '.', $brut);
            }
            $this->validerCohérenceSeuils($mesure, $seuils[$mesure]);
        }
        $seuils['modifie_par'] = $auteur;
        $seuils['modifie_le'] = maintenantLocal();
        $this->c->stockage2()->ecrireObjet('seuils_environnement.json', $seuils);
    }

    /** @return array<string, mixed> */
    public function resumePourPeriode(string $debut, string $fin): array
    {
        $stats = $this->getStatistiques($debut, $fin);
        $evenements = array_values(array_filter(
            $this->c->evenements()->tous(),
            static fn (array $e): bool => str_starts_with((string) ($e['type'] ?? ''), 'environnement_')
                && ($e['horodatage'] ?? '') >= $debut
                && ($e['horodatage'] ?? '') <= $fin
        ));

        return [
            'debut' => $debut,
            'fin' => $fin,
            'statistiques' => $stats,
            'evenements' => $evenements,
            'mention' => $stats['nombre_releves'] === 0
                ? 'Résumé non calculé : aucun relevé conservé sur cette période.'
                : 'Résumé calculé uniquement à partir des relevés enregistrés.',
            'simulation' => true,
        ];
    }

    public function purgerAnciensReleves(): int
    {
        $retention = (int) ($this->config()['retention_jours'] ?? 30);
        $limite = (new DateTimeImmutable('now'))->modify('-' . $retention . ' days')->format('Y-m-d');
        $supprimes = 0;
        foreach ($this->fichiersReleves() as $relatif) {
            if (preg_match('/releves_(\d{4}-\d{2}-\d{2})\.json$/', $relatif, $m) !== 1) {
                continue;
            }
            if ($m[1] < $limite) {
                @unlink($this->c->stockage2()->chemin($relatif));
                $supprimes++;
            }
        }

        return $supprimes;
    }

    /** Génère 48 relevés simulés sur 24 h, uniquement si aucun relevé n'existe. */
    public function genererDemonstrationSiVide(float $ventFinal = 18.0): void
    {
        if ($this->tousLesReleves() !== []) {
            return;
        }
        $this->genererSerie(new DateTimeImmutable('now'), $ventFinal);
    }

    public function genererSerie(DateTimeImmutable $fin, float $ventFinal): void
    {
        $provider = new MeteoProviderSimulee($this->config());
        $releves = [];
        for ($i = 47; $i >= 0; $i--) {
            $moment = $fin->modify('-' . ($i * 30) . ' minutes');
            $valeurs = $provider->calculer($moment, null);
            if ($i <= 6) {
                $valeurs['vent_kmh'] = $ventFinal;
            } elseif ($i >= 10 && $i <= 14) {
                $valeurs['vent_kmh'] = 52.0;
            }
            $releves[] = new ReleveEnvironnement(
                '',
                null,
                $valeurs['temperature_c'],
                $valeurs['humidite_pourcent'],
                $valeurs['vent_kmh'],
                $moment->format('Y-m-d\TH:i:s'),
                SourceEnv::SIMULATION,
                (string) ($this->config()['lieu'] ?? 'Camp de base (fictif)'),
                'Série de démonstration',
            );
        }
        foreach ($releves as $index => $releve) {
            $this->enregistrer($releve, $index === array_key_last($releves));
        }
    }

    /** @return array<string, mixed> */
    public function config(): array
    {
        $defaut = [
            'fournisseur' => 'simulation',
            'fraicheur_minutes_a_jour' => 15,
            'fraicheur_minutes_ancienne' => 60,
            'retention_jours' => 30,
            'limite_releves_par_jour' => 2000,
            'graine' => 2018,
            'temp_min_nuit' => 12,
            'temp_max_jour' => 34,
            'reseau_indisponible' => false,
            'episode' => null,
            'lieu' => 'Camp de base (fictif)',
            'url_externe' => '',
            'cle_api_environnement' => '',
        ];
        if (!is_file($this->c->stockage2()->chemin('config_environnement.json'))) {
            $this->c->stockage2()->ecrireObjet('config_environnement.json', $defaut);

            return $defaut;
        }

        return array_merge($defaut, $this->c->stockage2()->lireObjet('config_environnement.json'));
    }

    /** @return array<string, mixed> */
    public function seuils(): array
    {
        $defaut = [
            'temperature_c' => ['bas_attention' => 5, 'bas_critique' => -5, 'haut_attention' => 32, 'haut_critique' => 38],
            'humidite_pourcent' => ['bas_attention' => 20, 'bas_critique' => 10, 'haut_attention' => 85, 'haut_critique' => 95],
            'vent_kmh' => ['bas_attention' => null, 'bas_critique' => null, 'haut_attention' => 40, 'haut_critique' => 60],
            'modifie_par' => 'valeurs proposées, à valider avec les pôles 1 et 3',
            'modifie_le' => null,
        ];
        if (!is_file($this->c->stockage2()->chemin('seuils_environnement.json'))) {
            $this->c->stockage2()->ecrireObjet('seuils_environnement.json', $defaut);

            return $defaut;
        }

        return array_merge($defaut, $this->c->stockage2()->lireObjet('seuils_environnement.json'));
    }

    private function enregistrer(ReleveEnvironnement $releve, bool $evaluer): void
    {
        $jour = substr($releve->horodatage, 0, 10);
        $relatif = 'environnement/releves_' . $jour . '.json';
        $lignes = [];
        if (is_file($this->c->stockage2()->chemin($relatif))) {
            $lignes = $this->c->stockage2()->lireEnregistrements($relatif);
        }
        $limite = (int) ($this->config()['limite_releves_par_jour'] ?? 2000);
        if (count($lignes) >= $limite) {
            throw new RuntimeException('Limite de ' . $limite . ' relevés atteinte pour le ' . $jour . '.');
        }
        $ids = [];
        foreach ($this->tousLesReleves() as $existant) {
            $ids[] = $existant->id;
        }
        $releve->id = $releve->id !== '' ? $releve->id : identifiantSuivant('ENV', $ids);
        $lignes[] = $releve->toArray();
        $this->c->stockage2()->ecrireEnregistrements($relatif, $lignes);
        $etat = $this->etatDernier();
        $precedent = $etat['releve']['horodatage'] ?? '';
        if ($precedent === '' || $releve->horodatage >= $precedent) {
            $etat['releve'] = $releve->toArray();
            $this->c->stockage2()->ecrireObjet('environnement/dernier_releve.json', $etat);
        }
        if ($evaluer) {
            $this->evaluerEtEmettre($releve);
        }
    }

    private function evaluerEtEmettre(ReleveEnvironnement $releve): void
    {
        $mesures = [
            TypeMesureEnv::TEMPERATURE->value => $releve->temperatureC,
            TypeMesureEnv::HUMIDITE->value => $releve->humiditePourcent,
            TypeMesureEnv::VENT->value => $releve->ventKmh,
        ];
        $sortie = $this->c->sorties()->sortieEnCours();
        foreach ($mesures as $cle => $valeur) {
            if ($valeur === null) {
                continue;
            }
            $evaluation = $this->evaluerNiveau(TypeMesureEnv::from($cle), $valeur);
            $code = $evaluation['niveau'] === 'normal'
                ? 'normal'
                : $evaluation['niveau'] . '_' . ($evaluation['sens'] ?? 'haut');
            if ($code === 'normal' && $this->c->evenements()->niveauActuel('env:' . $cle) === null) {
                $this->c->evenements()->definirNiveau('env:' . $cle, 'normal');
                continue;
            }
            $type = $this->typeEvenement($cle, $evaluation);
            if ($type === null) {
                continue;
            }
            $this->c->evenements()->emettre([
                'sortie_id' => $sortie?->id,
                'type' => $type,
                'mesure' => $cle,
                'valeur' => $valeur,
                'unite' => TypeMesureEnv::from($cle)->unite(),
                'seuil_declenche' => $evaluation['seuil'],
                'niveau' => $evaluation['niveau'],
                'gravite' => $evaluation['niveau'] === 'critique' ? 'critique' : ($evaluation['niveau'] === 'attention' ? 'attention' : 'info'),
                'releve_id' => $releve->id,
                'source' => $releve->source->value,
                'fraicheur' => $this->calculerFraicheur($releve)->value,
                'description' => 'Valeur SIMULÉE ou saisie : ' . $cle . ' = ' . $valeur . ' (' . $evaluation['niveau'] . ').',
            ], 'env:' . $cle, $code);
        }
    }

    /** @param array{niveau: string, seuil: ?float, sens: ?string} $evaluation */
    private function typeEvenement(string $mesure, array $evaluation): ?string
    {
        if ($evaluation['niveau'] === 'normal') {
            return 'environnement_retour_normal';
        }
        return match ($mesure) {
            'temperature_c' => ($evaluation['sens'] ?? '') === 'bas' ? 'environnement_temperature_basse' : 'environnement_temperature_haute',
            'humidite_pourcent' => ($evaluation['sens'] ?? '') === 'bas' ? 'environnement_humidite_basse' : 'environnement_humidite_haute',
            'vent_kmh' => 'environnement_vent_fort',
            default => null,
        };
    }

    private function notifierFraicheur(FraicheurEnv $fraicheur): void
    {
        $etat = $this->etatDernier();
        $precedente = $etat['fraicheur_notifiee'] ?? null;
        if ($precedente === $fraicheur->value) {
            return;
        }
        $etat['fraicheur_notifiee'] = $fraicheur->value;
        $this->c->stockage2()->ecrireObjet('environnement/dernier_releve.json', $etat);
        if ($fraicheur === FraicheurEnv::OBSOLETE) {
            $this->c->evenements()->emettre([
                'type' => 'environnement_donnees_obsoletes',
                'mesure' => 'fraicheur',
                'gravite' => 'attention',
                'fraicheur' => $fraicheur->value,
                'description' => 'Dernière valeur connue conservée : données météo non actualisées.',
                'simulation' => true,
            ], 'env:fraicheur', 'obsolete');
        } elseif ($fraicheur === FraicheurEnv::A_JOUR && $precedente !== null) {
            $this->c->evenements()->emettre([
                'type' => 'environnement_retour_normal',
                'mesure' => 'fraicheur',
                'gravite' => 'info',
                'fraicheur' => 'a_jour',
                'description' => 'Les données météo simulées sont de nouveau considérées à jour.',
                'simulation' => true,
            ], 'env:fraicheur', 'a_jour');
        } else {
            $this->c->evenements()->definirNiveau('env:fraicheur', $fraicheur->value);
        }
    }

    /** @return array{releve: ?array, reseau_disponible: bool, fraicheur_notifiee: ?string} */
    private function etatDernier(): array
    {
        $defaut = ['releve' => null, 'reseau_disponible' => true, 'fraicheur_notifiee' => null];
        if (!is_file($this->c->stockage2()->chemin('environnement/dernier_releve.json'))) {
            return $defaut;
        }

        return array_merge($defaut, $this->c->stockage2()->lireObjet('environnement/dernier_releve.json'));
    }

    private function definirReseau(bool $disponible): void
    {
        $etat = $this->etatDernier();
        $etat['reseau_disponible'] = $disponible;
        $this->c->stockage2()->ecrireObjet('environnement/dernier_releve.json', $etat);
    }

    /** @param array<string, mixed> $partiel */
    private function mettreAJourConfig(array $partiel): void
    {
        $config = $this->config();
        foreach ($partiel as $cle => $valeur) {
            $config[$cle] = $valeur;
        }
        unset($config['schema_version']);
        $this->c->stockage2()->ecrireObjet('config_environnement.json', $config);
    }

    private function fournisseur(): MeteoProviderInterface
    {
        $config = $this->config();

        return match ($config['fournisseur'] ?? 'simulation') {
            'meteo_externe' => new MeteoProviderExterne($config),
            'saisie_manuelle' => throw new MeteoIndisponibleException('Le fournisseur manuel n\'actualise pas tout seul.'),
            default => new MeteoProviderSimulee($config),
        };
    }

    private function validerValeurs(?float $temperature, ?float $humidite, ?float $vent): void
    {
        if ($temperature !== null && ($temperature < -60 || $temperature > 60)) {
            throw new InvalidArgumentException('Température hors plage plausible (-60 à 60 °C).');
        }
        if ($humidite !== null && ($humidite < 0 || $humidite > 100)) {
            throw new InvalidArgumentException('L\'humidité doit être comprise entre 0 et 100 %.');
        }
        if ($vent !== null && $vent < 0) {
            throw new InvalidArgumentException('La vitesse du vent ne peut pas être négative.');
        }
    }

    /** @param array<string, mixed> $valeurs */
    private function validerCohérenceSeuils(string $mesure, array $valeurs): void
    {
        $basC = $valeurs['bas_critique'] ?? null;
        $basA = $valeurs['bas_attention'] ?? null;
        $hautA = $valeurs['haut_attention'] ?? null;
        $hautC = $valeurs['haut_critique'] ?? null;
        if ($basC !== null && $basA !== null && $basC > $basA) {
            throw new InvalidArgumentException('Seuil bas critique plus extrême que l\'attention requis pour ' . $mesure . '.');
        }
        if ($hautA !== null && $hautC !== null && $hautC < $hautA) {
            throw new InvalidArgumentException('Seuil haut critique plus extrême que l\'attention requis pour ' . $mesure . '.');
        }
        if ($basA !== null && $hautA !== null && $basA >= $hautA) {
            throw new InvalidArgumentException('Le seuil bas doit rester inférieur au seuil haut pour ' . $mesure . '.');
        }
    }

    /** @return array<string, mixed> */
    private function seuilsPublics(): array
    {
        $seuils = $this->seuils();
        unset($seuils['modifie_par'], $seuils['modifie_le'], $seuils['schema_version']);

        return $seuils;
    }

    /** @return list<ReleveEnvironnement> */
    private function tousLesReleves(): array
    {
        $releves = [];
        foreach ($this->fichiersReleves() as $relatif) {
            foreach ($this->c->stockage2()->lireEnregistrements($relatif) as $ligne) {
                $releves[] = ReleveEnvironnement::fromArray($ligne);
            }
        }
        usort($releves, static fn (ReleveEnvironnement $a, ReleveEnvironnement $b): int => strcmp($a->horodatage, $b->horodatage));

        return $releves;
    }

    /** @return list<string> */
    private function fichiersReleves(): array
    {
        $dossier = $this->c->stockage2()->chemin('environnement');
        if (!is_dir($dossier)) {
            return [];
        }
        $fichiers = glob($dossier . DIRECTORY_SEPARATOR . 'releves_*.json') ?: [];
        sort($fichiers);

        return array_map(static fn (string $fichier): string => 'environnement/' . basename($fichier), $fichiers);
    }
}
