<?php

declare(strict_types=1);

final class SortieService
{
    public function __construct(private Conteneur $c)
    {
    }

    /**
     * @param list<array{nom: string, latitude: float, longitude: float}> $itineraire
     * @param array{nom: string, latitude: float, longitude: float} $pointRetour
     * @param list<array{titre: string, description?: string, heure_prevue?: string|null}> $etapes
     */
    public function creerSortie(
        string $expeditionId,
        string $objectif,
        string $dateDebut,
        string $dateFin,
        float $dureeHeures,
        array $itineraire,
        array $pointRetour,
        array $etapes,
    ): Sortie {
        $objectif = trim($objectif);
        if ($objectif === '') {
            throw new InvalidArgumentException('L\'objectif de la sortie est obligatoire.');
        }
        if ($dureeHeures <= 0) {
            throw new InvalidArgumentException('La durée estimée doit être supérieure à 0.');
        }
        $debut = normaliserDateIso($dateDebut);
        $fin = normaliserDateIso($dateFin);
        if ($fin < $debut) {
            throw new InvalidArgumentException('La date de fin doit être postérieure à la date de début.');
        }
        if ($itineraire === []) {
            throw new InvalidArgumentException('L\'itinéraire doit contenir au moins un point.');
        }
        if (trim((string) ($pointRetour['nom'] ?? '')) === '') {
            throw new InvalidArgumentException('Le point de retour est obligatoire.');
        }
        $expedition = $this->c->expeditions()->trouver($expeditionId);
        if ($expedition->statut === StatutExpedition::TERMINEE) {
            throw new InvalidArgumentException('Impossible de créer une sortie sur une expédition terminée.');
        }

        $points = [];
        foreach (array_values($itineraire) as $index => $point) {
            $points[] = [
                'ordre' => $index + 1,
                'nom' => trim((string) $point['nom']),
                'latitude' => (float) $point['latitude'],
                'longitude' => (float) $point['longitude'],
                'simulation' => true,
            ];
            if ($points[$index]['nom'] === '') {
                throw new InvalidArgumentException('Chaque point d\'itinéraire doit avoir un nom.');
            }
        }
        $retour = [
            'nom' => trim((string) $pointRetour['nom']),
            'latitude' => (float) $pointRetour['latitude'],
            'longitude' => (float) $pointRetour['longitude'],
            'simulation' => true,
        ];
        $toutes = $this->depot()->toutes();
        $id = identifiantSuivant('SRT', array_map(static fn (Sortie $s): string => $s->id, $toutes));
        $etapesNormalisees = [];
        foreach (array_values($etapes) as $index => $etape) {
            $titre = trim((string) ($etape['titre'] ?? ''));
            if ($titre === '') {
                continue;
            }
            $etapesNormalisees[] = [
                'id' => sprintf('ETP-%03d', $index + 1),
                'titre' => $titre,
                'description' => trim((string) ($etape['description'] ?? '')),
                'heure_prevue' => ($etape['heure_prevue'] ?? '') !== '' ? (string) $etape['heure_prevue'] : null,
                'etat' => 'a_faire',
            ];
        }
        $sortie = new Sortie(
            $id,
            $expeditionId,
            $objectif,
            $debut,
            $fin,
            $dureeHeures,
            $points,
            $retour,
            $retour,
            $etapesNormalisees,
            StatutSortie::PLANIFIEE,
        );
        $toutes[] = $sortie;
        $this->depot()->sauvegarderToutes($toutes);
        $this->c->journal()->ajouter($id, 'creation', ['objectif' => $objectif]);
        $this->c->checklist()->creerPourSortie($id);
        $this->c->ressources()->creerJeuDefaut($id);
        $this->c->equipements()->creerJeuDefaut($id);
        $this->c->robots()->creerJeuDefaut($id);

        return $sortie;
    }

    public function trouver(string $id): Sortie
    {
        foreach ($this->depot()->toutes() as $sortie) {
            if ($sortie->id === $id) {
                return $sortie;
            }
        }
        throw new InvalidArgumentException('Sortie inconnue : ' . $id);
    }

    /** @return list<Sortie> */
    public function parExpedition(string $expeditionId): array
    {
        return array_values(array_filter(
            $this->depot()->toutes(),
            static fn (Sortie $s): bool => $s->expeditionId === $expeditionId
        ));
    }

    public function sortieEnCours(?string $expeditionId = null): ?Sortie
    {
        foreach ($this->depot()->toutes() as $sortie) {
            if ($sortie->statut !== StatutSortie::EN_COURS) {
                continue;
            }
            if ($expeditionId === null || $sortie->expeditionId === $expeditionId) {
                return $sortie;
            }
        }

        return null;
    }

    /** @param array{titre: string, description?: string, heure_prevue?: string|null} $donnees */
    public function ajouterEtape(string $sortieId, array $donnees): void
    {
        $this->modifierSortie($sortieId, function (Sortie $sortie) use ($donnees): void {
            $this->verifierOuverte($sortie);
            $titre = trim((string) ($donnees['titre'] ?? ''));
            if ($titre === '') {
                throw new InvalidArgumentException('Le titre de l\'étape est obligatoire.');
            }
            $ids = array_map(static fn (array $e): string => (string) $e['id'], $sortie->etapes);
            $sortie->etapes[] = [
                'id' => identifiantSuivant('ETP', $ids),
                'titre' => $titre,
                'description' => trim((string) ($donnees['description'] ?? '')),
                'heure_prevue' => ($donnees['heure_prevue'] ?? '') !== '' ? (string) $donnees['heure_prevue'] : null,
                'etat' => 'a_faire',
            ];
        });
    }

    public function changerEtatEtape(string $sortieId, string $etapeId, string $etat): void
    {
        if (!in_array($etat, ['a_faire', 'en_cours', 'terminee', 'ignoree'], true)) {
            throw new InvalidArgumentException('État d\'étape inconnu.');
        }
        $this->modifierSortie($sortieId, function (Sortie $sortie) use ($etapeId, $etat): void {
            $this->verifierOuverte($sortie);
            $trouve = false;
            foreach ($sortie->etapes as &$etape) {
                if ($etape['id'] !== $etapeId) {
                    continue;
                }
                $etape['etat'] = $etat;
                $trouve = true;
            }
            unset($etape);
            if (!$trouve) {
                throw new InvalidArgumentException('Étape introuvable.');
            }
            $this->c->journal()->ajouter($sortie->id, 'etape_changee', ['etape_id' => $etapeId, 'etat' => $etat]);
        });
    }

    /** Recale des dates de démonstration déjà enregistrées, sans rouvrir la sortie. */
    public function recalerDatesDemo(string $id, ?string $debutReel, ?string $finReelle): void
    {
        $this->modifierSortie($id, function (Sortie $sortie) use ($debutReel, $finReelle): void {
            if ($debutReel !== null) {
                $sortie->dateDebutReelle = normaliserDateIso($debutReel);
            }
            if ($finReelle !== null) {
                $sortie->dateFinReelle = normaliserDateIso($finReelle);
            }
            if ($sortie->dateDebutReelle !== null && $sortie->dateFinReelle !== null) {
                $sortie->resumeEnvironnement = $this->c->environnement()->resumePourPeriode(
                    $sortie->dateDebutReelle,
                    $sortie->dateFinReelle
                );
            }
        });
    }

    public function calculerAvancement(string $sortieId): float
    {
        return $this->trouver($sortieId)->avancementPourcent();
    }

    /** @return array{autorise: bool, raisons: list<string>} */
    public function peutDemarrer(string $sortieId): array
    {
        $sortie = $this->trouver($sortieId);
        $raisons = [];
        if ($sortie->statut !== StatutSortie::PLANIFIEE) {
            $raisons[] = 'La sortie n\'est pas au statut « planifiée ».';
        }
        $expedition = $this->c->expeditions()->trouver($sortie->expeditionId);
        if (!in_array($expedition->statut, [StatutExpedition::PRETE, StatutExpedition::EN_COURS], true)) {
            $raisons[] = 'L\'expédition doit être « prête » ou « en cours » (actuellement : ' . $expedition->statut->libelle() . ').';
        }
        $evaluation = $this->c->checklist()->evaluerDepart($sortieId);
        foreach ($evaluation['bloquants'] as $bloquant) {
            $raisons[] = (string) ($bloquant['message'] ?? $bloquant['nom'] ?? 'Contrôle bloquant');
        }

        return ['autorise' => $raisons === [], 'raisons' => $raisons, 'evaluation' => $evaluation];
    }

    public function demarrerSortie(string $id): Sortie
    {
        $decision = $this->peutDemarrer($id);
        if (!$decision['autorise']) {
            $this->c->journal()->ajouter($id, 'controle_obligatoire_manquant', [
                'horodatage' => maintenantLocal(),
                'elements_manquants' => $decision['evaluation']['bloquants'],
                'gravite' => 'attention',
            ]);
            throw new InvalidArgumentException('Départ refusé. ' . implode(' ', $decision['raisons']));
        }

        return $this->passerEnCours($id, null);
    }

    public function demarrerSortieForce(string $id, string $justification): Sortie
    {
        $justification = trim($justification);
        if ($justification === '') {
            throw new InvalidArgumentException('Une justification est obligatoire pour un départ forcé.');
        }
        $sortie = $this->trouver($id);
        if ($sortie->statut !== StatutSortie::PLANIFIEE) {
            throw new InvalidArgumentException('Seule une sortie planifiée peut être démarrée.');
        }
        $expedition = $this->c->expeditions()->trouver($sortie->expeditionId);
        if (!in_array($expedition->statut, [StatutExpedition::PRETE, StatutExpedition::EN_COURS], true)) {
            throw new InvalidArgumentException('L\'expédition doit être prête ou en cours, même pour un départ forcé.');
        }
        $evaluation = $this->c->checklist()->evaluerDepart($id);

        return $this->passerEnCours($id, [
            'justification' => $justification,
            'controles_ignores' => $evaluation['bloquants'],
        ]);
    }

    public function terminerSortie(string $id): Sortie
    {
        return $this->cloturer($id, StatutSortie::TERMINEE, null);
    }

    public function interrompreSortie(string $id, string $motif): Sortie
    {
        $motif = trim($motif);
        if ($motif === '') {
            throw new InvalidArgumentException('Le motif d\'interruption est obligatoire.');
        }

        return $this->cloturer($id, StatutSortie::INTERROMPUE, $motif);
    }

    /** @return list<array<string, mixed>> */
    public function getHistorique(?string $expeditionId = null): array
    {
        $liste = [];
        foreach ($this->depot()->toutes() as $sortie) {
            if (!$sortie->statut->estFigee()) {
                continue;
            }
            if ($expeditionId !== null && $sortie->expeditionId !== $expeditionId) {
                continue;
            }
            $duree = null;
            if ($sortie->dateDebutReelle && $sortie->dateFinReelle) {
                $duree = round(
                    (dateVersObjet($sortie->dateFinReelle)->getTimestamp() - dateVersObjet($sortie->dateDebutReelle)->getTimestamp()) / 3600,
                    2
                );
            }
            $checklist = null;
            try {
                $checklist = $this->c->checklist()->calculerProgression($sortie->id);
            } catch (InvalidArgumentException) {
                $checklist = null;
            }
            $ligne = $sortie->toArray();
            $ligne['duree_reelle_heures'] = $duree;
            $ligne['preparation'] = $checklist;
            $liste[] = $ligne;
        }
        usort($liste, static function (array $a, array $b): int {
            return strcmp((string) ($b['date_fin_reelle'] ?? ''), (string) ($a['date_fin_reelle'] ?? ''));
        });

        return $liste;
    }

    /** @param array<string, mixed>|null $force */
    private function passerEnCours(string $id, ?array $force): Sortie
    {
        $sortie = $this->modifierSortie($id, function (Sortie $sortie) use ($force): void {
            $sortie->statut = StatutSortie::EN_COURS;
            $sortie->dateDebutReelle = maintenantLocal();
            $expedition = $this->c->expeditions()->trouver($sortie->expeditionId);
            if ($expedition->statut === StatutExpedition::PRETE) {
                $this->c->expeditions()->changerStatut($expedition->id, StatutExpedition::EN_COURS->value);
            }
            $this->c->checklist()->figer($sortie->id);
            $detail = ['date_debut_reelle' => $sortie->dateDebutReelle];
            if ($force !== null) {
                $detail['depart_force'] = true;
                $detail['justification'] = $force['justification'];
                $detail['controles_ignores'] = $force['controles_ignores'];
            }
            $this->c->journal()->ajouter($sortie->id, 'demarrage', $detail);
        });

        return $sortie;
    }

    private function cloturer(string $id, StatutSortie $statut, ?string $motif): Sortie
    {
        return $this->modifierSortie($id, function (Sortie $sortie) use ($statut, $motif): void {
            if (!$sortie->statut->peutAllerVers($statut)) {
                throw new InvalidArgumentException(
                    'Transition refusée : ' . $sortie->statut->libelle() . ' vers ' . $statut->libelle() . '.'
                );
            }
            $sortie->statut = $statut;
            $sortie->dateFinReelle = maintenantLocal();
            $sortie->motifInterruption = $motif;
            $this->c->ressources()->figerSortie($sortie->id);
            $this->c->equipements()->figerSortie($sortie->id);
            $this->c->robots()->figerSortie($sortie->id);
            $sortie->snapshot = [
                'equipements' => $this->c->equipements()->exporterListe($sortie->id)['equipements'],
                'robots' => $this->c->robots()->exporterListe($sortie->id)['robots'],
                'horodatage' => $sortie->dateFinReelle,
                'simulation' => true,
            ];
            $sortie->resumeEnvironnement = $this->c->environnement()->resumePourPeriode(
                $sortie->dateDebutReelle ?? $sortie->dateDebutPrevue,
                $sortie->dateFinReelle
            );
            $this->c->journal()->ajouter(
                $sortie->id,
                $statut === StatutSortie::INTERROMPUE ? 'interruption' : 'fin',
                ['motif' => $motif, 'date_fin_reelle' => $sortie->dateFinReelle]
            );
        });
    }

    private function verifierOuverte(Sortie $sortie): void
    {
        if ($sortie->statut->estFigee()) {
            throw new InvalidArgumentException('Cette sortie est terminée ou interrompue : modification refusée.');
        }
    }

    private function modifierSortie(string $id, callable $action): Sortie
    {
        $toutes = $this->depot()->toutes();
        foreach ($toutes as $sortie) {
            if ($sortie->id !== $id) {
                continue;
            }
            $action($sortie);
            $this->depot()->sauvegarderToutes($toutes);

            return $sortie;
        }
        throw new InvalidArgumentException('Sortie inconnue : ' . $id);
    }

    private function depot(): SortieRepository
    {
        return new SortieRepository($this->c->stockage2());
    }
}
