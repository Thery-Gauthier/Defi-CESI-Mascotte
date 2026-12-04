<?php

declare(strict_types=1);

final class EquipementService
{
    private const CONTROLE_ANCIEN_HEURES = 24;

    public function __construct(private Conteneur $c)
    {
    }

    public function creerEquipement(
        ?string $sortieId,
        string $nom,
        string $categorie,
        string $etat,
        bool $batterieApplicable,
        ?float $niveauBatterie,
        ?string $ressourceId,
        float $seuilBas,
        float $seuilCritique,
        ?string $dateControle,
        ?string $note,
        bool $critiqueMission,
        string $source = 'simulation',
    ): Equipement {
        $nom = trim($nom);
        $cat = CategorieEquipement::tryFrom($categorie);
        $etatEnum = EtatEquipement::tryFrom($etat);
        if ($nom === '' || $cat === null || $etatEnum === null) {
            throw new InvalidArgumentException('Nom, catégorie et état sont obligatoires et doivent être valides.');
        }
        if ($seuilCritique > $seuilBas) {
            throw new InvalidArgumentException('Le seuil critique de batterie doit être inférieur ou égal au seuil bas.');
        }
        if ($batterieApplicable && $ressourceId === null && $niveauBatterie === null) {
            throw new InvalidArgumentException('Le niveau de batterie est obligatoire lorsqu\'il n\'est pas lié à une ressource.');
        }
        if ($niveauBatterie !== null && ($niveauBatterie < 0 || $niveauBatterie > 100)) {
            throw new InvalidArgumentException('Le niveau de batterie doit être compris entre 0 et 100.');
        }
        $tous = $this->depot()->tous();
        $equipement = new Equipement(
            identifiantSuivant('EQP', array_map(static fn (Equipement $e): string => $e->id, $tous)),
            $sortieId,
            $nom,
            $cat,
            $etatEnum,
            $batterieApplicable,
            $niveauBatterie,
            $ressourceId,
            $seuilBas,
            $seuilCritique,
            $dateControle,
            $note,
            $source,
            $critiqueMission,
        );
        $tous[] = $equipement;
        $this->depot()->sauvegarderTous($tous);
        if ($etatEnum !== EtatEquipement::OPERATIONNEL) {
            $this->ajouterSignalement($equipement, 'changement_etat', null, $etatEnum->value, $note ?: 'État initial de démonstration', 'simulation', null);
        }

        return $equipement;
    }

    public function creerJeuDefaut(string $sortieId): void
    {
        $radio = $this->c->ressources()->trouverParNom($sortieId, 'Batterie radio');
        $qrx = $this->c->ressources()->trouverParNom($sortieId, 'Batterie QrX16');
        $ch = $this->c->ressources()->trouverParNom($sortieId, 'Batterie CH2019');
        $maintenant = maintenantLocal();
        $definitions = [
            ['Panneau solaire pliable', 'energie_solaire', 'operationnel', false, null, null, false, $maintenant, null],
            ['Éolienne portable', 'energie_eolienne', 'operationnel', false, null, null, false, $maintenant, null],
            ['Téléphone satellite (simulé)', 'communication', 'operationnel', true, 90.0, null, false, $maintenant, null],
            ['Radio VHF', 'communication', 'operationnel', true, null, $radio?->id, true, $maintenant, null],
            ['Batterie principale', 'batterie', 'operationnel', true, 75.0, null, true, $maintenant, null],
            ['GPS de secours (simulé)', 'navigation', 'operationnel', true, 55.0, null, false, $maintenant, null],
            ['Boussole', 'navigation', 'operationnel', false, null, null, false, $maintenant, null],
            ['Trousse de secours', 'secours', 'operationnel', false, null, null, true, $maintenant, null],
            ['Balise de détresse', 'secours', 'operationnel', true, 65.0, null, true, $maintenant, null],
            ['QrX16', 'robot', 'operationnel', true, null, $qrx?->id, true, $maintenant, null],
            ['CH2019', 'robot', 'operationnel', true, null, $ch?->id, false, $maintenant, null],
            ['Lampe de camp', 'autre', 'operationnel', true, 50.0, null, false, $maintenant, null],
            ['Chargeur USB', 'autre', 'operationnel', false, null, null, false, $maintenant, null],
        ];
        foreach ($definitions as $ligne) {
            $this->creerEquipement(
                $sortieId,
                $ligne[0],
                $ligne[1],
                $ligne[2],
                $ligne[3],
                $ligne[4],
                $ligne[5],
                30,
                15,
                $ligne[7],
                $ligne[8],
                $ligne[6],
            );
        }
    }

    public function changerEtat(string $id, string $nouvelEtat, ?string $note, bool $notifier = true, string $auteur = 'explorateur'): Equipement
    {
        $cible = EtatEquipement::tryFrom($nouvelEtat);
        if ($cible === null) {
            throw new InvalidArgumentException('État d\'équipement inconnu.');
        }
        $note = $note !== null ? trim($note) : null;
        $equipement = $this->getEquipement($id);
        $this->verifierModifiable($equipement);
        $exigeNote = in_array($cible, [EtatEquipement::EN_PANNE, EtatEquipement::MAINTENANCE, EtatEquipement::INDISPONIBLE], true)
            || ($equipement->etat === EtatEquipement::EN_PANNE && $cible === EtatEquipement::OPERATIONNEL);
        if ($exigeNote && ($note === null || $note === '')) {
            throw new InvalidArgumentException('Une note est obligatoire pour ce changement d\'état.');
        }
        $avant = $equipement->etat;
        if ($avant === $cible) {
            return $equipement;
        }
        $equipement->etat = $cible;
        if ($note !== null && $note !== '') {
            $equipement->noteMaintenance = $note;
        }
        $this->sauver($equipement);
        $typeSignalement = $avant === EtatEquipement::EN_PANNE && $cible === EtatEquipement::OPERATIONNEL ? 'reparation' : 'changement_etat';
        $this->ajouterSignalement($equipement, $typeSignalement, $avant->value, $cible->value, $note, $auteur, $cible === EtatEquipement::OPERATIONNEL);
        if ($notifier) {
            $this->notifierEtat($equipement, $avant);
        }

        return $equipement;
    }

    public function signalerDefaillance(string $id, string $description, string $gravite = 'panne', bool $notifier = true): Equipement
    {
        $description = trim($description);
        if ($description === '') {
            throw new InvalidArgumentException('La description de la défaillance est obligatoire.');
        }
        $etat = $gravite === 'doute' ? EtatEquipement::A_VERIFIER : EtatEquipement::EN_PANNE;
        $equipement = $this->changerEtat($id, $etat->value, $description, false);
        $this->ajouterSignalement($equipement, $gravite === 'doute' ? 'defaut' : 'panne', null, $etat->value, $description, 'explorateur', false);
        if ($notifier) {
            $this->notifierEtat($equipement, EtatEquipement::OPERATIONNEL);
        }

        return $equipement;
    }

    public function enregistrerControle(string $id, ?string $note, ?float $niveauBatterie = null): Equipement
    {
        $equipement = $this->getEquipement($id);
        $this->verifierModifiable($equipement);
        $equipement->dateDernierControle = maintenantLocal();
        if ($note !== null && trim($note) !== '') {
            $equipement->noteMaintenance = trim($note);
        }
        if ($niveauBatterie !== null) {
            if ($equipement->ressourceId !== null) {
                throw new InvalidArgumentException('Batterie liée à une ressource : modifiez la ressource, pas l\'équipement.');
            }
            if (!$equipement->batterieApplicable) {
                throw new InvalidArgumentException('Cet équipement n\'a pas de batterie.');
            }
            if ($niveauBatterie < 0 || $niveauBatterie > 100) {
                throw new InvalidArgumentException('Le niveau de batterie doit être compris entre 0 et 100.');
            }
            $equipement->niveauBatteriePourcent = $niveauBatterie;
        }
        $this->sauver($equipement);
        $this->ajouterSignalement($equipement, 'controle', $equipement->etat->value, $equipement->etat->value, $note, 'explorateur', null);
        if ($niveauBatterie !== null) {
            $this->notifierBatterie($equipement);
        }

        return $equipement;
    }

    public function mettreAJourBatterie(string $id, float $niveau): Equipement
    {
        $equipement = $this->getEquipement($id);
        $this->verifierModifiable($equipement);
        if ($equipement->ressourceId !== null) {
            throw new InvalidArgumentException('Cet équipement est lié à une ressource. Modifiez la ressource pour éviter deux saisies.');
        }
        if (!$equipement->batterieApplicable) {
            throw new InvalidArgumentException('Batterie non applicable pour cet équipement.');
        }
        if ($niveau < 0 || $niveau > 100) {
            throw new InvalidArgumentException('Le niveau de batterie doit être compris entre 0 et 100.');
        }
        $equipement->niveauBatteriePourcent = $niveau;
        $equipement->sourceDonnee = 'saisie_manuelle';
        $this->sauver($equipement);
        $this->notifierBatterie($equipement);

        return $equipement;
    }

    public function ajouterNoteMaintenance(string $id, string $note): void
    {
        $note = trim($note);
        if ($note === '') {
            throw new InvalidArgumentException('La note de maintenance est obligatoire.');
        }
        $equipement = $this->getEquipement($id);
        $this->verifierModifiable($equipement);
        $equipement->noteMaintenance = $note;
        $this->sauver($equipement);
        $this->ajouterSignalement($equipement, 'maintenance', $equipement->etat->value, $equipement->etat->value, $note, 'explorateur', null);
    }

    /** @return list<Equipement> */
    public function getEquipements(?string $sortieId, ?string $categorie, ?string $etat): array
    {
        return array_values(array_filter(
            $this->depot()->tous(),
            static function (Equipement $e) use ($sortieId, $categorie, $etat): bool {
                if ($sortieId !== null && $sortieId !== '' && $e->sortieId !== $sortieId) {
                    return false;
                }
                if ($categorie !== null && $categorie !== '' && $e->categorie->value !== $categorie) {
                    return false;
                }
                if ($etat !== null && $etat !== '' && $e->etat->value !== $etat) {
                    return false;
                }

                return true;
            }
        ));
    }

    public function getEquipement(string $id): Equipement
    {
        foreach ($this->depot()->tous() as $equipement) {
            if ($equipement->id === $id) {
                return $equipement;
            }
        }
        throw new InvalidArgumentException('Équipement inconnu : ' . $id);
    }

    public function trouverParNom(string $sortieId, string $nom): ?Equipement
    {
        foreach ($this->getEquipements($sortieId, null, null) as $equipement) {
            if ($equipement->nom === $nom) {
                return $equipement;
            }
        }

        return null;
    }

    public function trouverParRessource(string $ressourceId): ?Equipement
    {
        foreach ($this->depot()->tous() as $equipement) {
            if ($equipement->ressourceId === $ressourceId && $equipement->categorie !== CategorieEquipement::ROBOT) {
                return $equipement;
            }
        }
        foreach ($this->depot()->tous() as $equipement) {
            if ($equipement->ressourceId === $ressourceId) {
                return $equipement;
            }
        }

        return null;
    }

    /** @return list<SignalementEquipement> */
    public function getHistorique(string $equipementId): array
    {
        $liste = array_values(array_filter(
            (new SignalementRepository($this->c->stockage2()))->tous(),
            static fn (SignalementEquipement $s): bool => $s->equipementId === $equipementId
        ));
        usort($liste, static fn (SignalementEquipement $a, SignalementEquipement $b): int => strcmp($a->horodatage, $b->horodatage));

        return $liste;
    }

    /** @return array<string, mixed> */
    public function getResume(?string $sortieId): array
    {
        $liste = $this->getEquipements($sortieId, null, null);
        $parEtat = [];
        foreach (EtatEquipement::cases() as $etat) {
            $parEtat[$etat->value] = 0;
        }
        $nonOperationnels = [];
        $controlesAnciens = [];
        foreach ($liste as $equipement) {
            $parEtat[$equipement->etat->value]++;
            if (!$equipement->etat->estUtilisable()) {
                $nonOperationnels[] = $equipement->nom . ' (' . $equipement->etat->libelle() . ')';
            }
            if ($this->controleAncien($equipement)) {
                $controlesAnciens[] = $equipement->nom;
            }
        }

        return [
            'total' => count($liste),
            'operationnels' => $parEtat['operationnel'],
            'a_verifier' => $parEtat['a_verifier'],
            'en_panne' => $parEtat['en_panne'],
            'maintenance' => $parEtat['maintenance'],
            'indisponibles' => $parEtat['indisponible'],
            'non_operationnels' => $nonOperationnels,
            'controles_anciens' => $controlesAnciens,
        ];
    }

    public function evaluerNiveauBatterie(Equipement $equipement): string
    {
        if (!$equipement->batterieApplicable) {
            return 'non_applicable';
        }
        $niveau = $this->niveauAffiche($equipement);
        if ($niveau === null) {
            return 'non_applicable';
        }
        if ($equipement->ressourceId !== null) {
            return $this->c->ressources()->trouver($equipement->ressourceId)->niveauAlerte;
        }
        if ($niveau <= $equipement->seuilBatterieCritique) {
            return 'critique';
        }
        if ($niveau <= $equipement->seuilBatterieBas) {
            return 'bas';
        }

        return 'normal';
    }

    public function niveauAffiche(Equipement $equipement): ?float
    {
        if (!$equipement->batterieApplicable) {
            return null;
        }
        if ($equipement->ressourceId !== null) {
            $quantite = $this->c->ressources()->trouver($equipement->ressourceId)->quantiteActuelle;

            return max(0.0, min(100.0, $quantite));
        }

        return $equipement->niveauBatteriePourcent;
    }

    public function controleAncien(Equipement $equipement): bool
    {
        if ($equipement->dateDernierControle === null) {
            return true;
        }

        return ageMinutes($equipement->dateDernierControle) > self::CONTROLE_ANCIEN_HEURES * 60;
    }

    /** @return array<string, mixed> */
    public function exporter(Equipement $equipement): array
    {
        $ligne = $equipement->toArray();
        $ligne['niveau_batterie_pourcent'] = $this->niveauAffiche($equipement);
        $ligne['niveau_alerte_batterie'] = $this->evaluerNiveauBatterie($equipement);
        $ligne['controle_ancien'] = $this->controleAncien($equipement);
        $ligne['utilisable'] = $equipement->etat->estUtilisable();

        return $ligne;
    }

    /** @return array<string, mixed> */
    public function exporterListe(?string $sortieId, ?string $categorie = null, ?string $etat = null): array
    {
        $equipements = array_map(fn (Equipement $e): array => $this->exporter($e), $this->getEquipements($sortieId, $categorie, $etat));

        return [
            'sortie_id' => $sortieId,
            'equipements' => $equipements,
            'resume' => $this->getResume($sortieId),
            'simulation' => true,
        ];
    }

    public function antidaterControle(string $id, string $horodatage): void
    {
        $equipement = $this->getEquipement($id);
        $equipement->dateDernierControle = normaliserDateIso($horodatage);
        $this->sauver($equipement);
    }

    public function figerSortie(string $sortieId): void
    {
        $tous = $this->depot()->tous();
        foreach ($tous as $equipement) {
            if ($equipement->sortieId === $sortieId) {
                $equipement->fige = true;
            }
        }
        $this->depot()->sauvegarderTous($tous);
    }

    private function notifierEtat(Equipement $equipement, EtatEquipement $avant): void
    {
        $etat = $equipement->etat;
        $type = null;
        $gravite = 'attention';
        if ($etat === EtatEquipement::EN_PANNE || $etat === EtatEquipement::INDISPONIBLE) {
            $type = 'equipement_en_panne';
            $gravite = $equipement->estCritiqueMission ? 'critique' : 'attention';
        } elseif (
            ($etat === EtatEquipement::A_VERIFIER || $etat === EtatEquipement::MAINTENANCE)
            && $equipement->estCritiqueMission
        ) {
            $type = 'equipement_a_verifier';
        } elseif ($etat === EtatEquipement::OPERATIONNEL && $avant !== EtatEquipement::OPERATIONNEL) {
            $type = 'equipement_retour_normal';
            $gravite = 'info';
        }
        if ($type === null) {
            return;
        }
        $this->c->evenements()->emettre([
            'sortie_id' => $equipement->sortieId,
            'type' => $type,
            'equipement_id' => $equipement->id,
            'equipement_nom' => $equipement->nom,
            'categorie' => $equipement->categorie->value,
            'etat' => $etat->value,
            'niveau_batterie_pourcent' => $this->niveauAffiche($equipement),
            'est_critique_mission' => $equipement->estCritiqueMission,
            'description' => $equipement->noteMaintenance,
            'gravite' => $gravite,
        ], 'equipement-etat:' . $equipement->id, $etat->value);
    }

    private function notifierBatterie(Equipement $equipement): void
    {
        $niveau = $this->evaluerNiveauBatterie($equipement);
        $type = match ($niveau) {
            'bas' => 'equipement_batterie_basse',
            'critique' => 'equipement_batterie_critique',
            'normal' => 'equipement_retour_normal',
            default => null,
        };
        if ($type === null) {
            return;
        }
        $this->c->evenements()->emettre([
            'sortie_id' => $equipement->sortieId,
            'type' => $type,
            'equipement_id' => $equipement->id,
            'equipement_nom' => $equipement->nom,
            'categorie' => $equipement->categorie->value,
            'etat' => $equipement->etat->value,
            'niveau_batterie_pourcent' => $this->niveauAffiche($equipement),
            'est_critique_mission' => $equipement->estCritiqueMission,
            'description' => 'Niveau de batterie saisi : ' . $niveau . '.',
            'gravite' => $niveau === 'critique' ? 'critique' : ($niveau === 'bas' ? 'attention' : 'info'),
        ], 'equipement-batterie:' . $equipement->id, $niveau);
    }

    private function ajouterSignalement(Equipement $e, string $type, ?string $avant, ?string $apres, ?string $description, string $auteur, ?bool $resolu): void
    {
        $depot = new SignalementRepository($this->c->stockage2());
        $tous = $depot->tous();
        $tous[] = new SignalementEquipement(
            identifiantSuivant('SIG', array_map(static fn (SignalementEquipement $s): string => $s->id, $tous)),
            $e->id,
            maintenantLocal(),
            $type,
            $avant,
            $apres,
            $description,
            $auteur,
            $resolu,
            $e->sourceDonnee,
        );
        $depot->sauvegarderTous($tous);
    }

    private function verifierModifiable(Equipement $equipement): void
    {
        if ($equipement->fige) {
            throw new InvalidArgumentException('Équipement figé : sortie terminée ou interrompue.');
        }
    }

    private function sauver(Equipement $equipement): void
    {
        $tous = $this->depot()->tous();
        foreach ($tous as $index => $existant) {
            if ($existant->id === $equipement->id) {
                $tous[$index] = $equipement;
            }
        }
        $this->depot()->sauvegarderTous($tous);
    }

    private function depot(): EquipementRepository
    {
        return new EquipementRepository($this->c->stockage2());
    }
}
