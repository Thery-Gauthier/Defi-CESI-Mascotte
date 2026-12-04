<?php

declare(strict_types=1);

final class RessourceService
{
    public function __construct(private Conteneur $c)
    {
    }

    public function creerRessource(
        string $sortieId,
        string $nom,
        string $type,
        float $quantite,
        string $unite,
        ?float $capaciteMax,
        float $seuilBas,
        float $seuilCritique,
        ?float $consommationHoraire,
        string $source = 'simulation',
        ?string $idForce = null,
    ): Ressource {
        $this->valider($nom, $quantite, $unite, $capaciteMax, $seuilBas, $seuilCritique, $consommationHoraire);
        $typeEnum = TypeRessource::tryFrom($type);
        if ($typeEnum === null) {
            throw new InvalidArgumentException('Type de ressource inconnu.');
        }
        if (!in_array($source, ['saisie_manuelle', 'simulation'], true)) {
            throw new InvalidArgumentException('Source de donnée inconnue.');
        }
        $toutes = $this->depot()->toutes();
        $id = $idForce ?? identifiantSuivant('RES', array_map(static fn (Ressource $r): string => $r->id, $toutes));
        $ressource = new Ressource(
            $id,
            $sortieId,
            trim($nom),
            $typeEnum,
            $quantite,
            $unite,
            $capaciteMax,
            $seuilBas,
            $seuilCritique,
            $consommationHoraire,
            $source,
            maintenantLocal(),
            $this->niveauDe($quantite, $seuilBas, $seuilCritique),
        );
        $toutes[] = $ressource;
        $this->depot()->sauvegarderToutes($toutes);
        $this->c->evenements()->definirNiveau($this->cle($ressource), $ressource->niveauAlerte);

        return $ressource;
    }

    public function creerJeuDefaut(string $sortieId): void
    {
        $jeu = [
            ['Eau potable', 'eau', 10.0, 'L', 10.0, 3.0, 1.5, null],
            ['Rations', 'nourriture', 8.0, 'rations', 12.0, 3.0, 1.0, null],
            ['Énergie du camp', 'energie', 500.0, 'Wh', 800.0, 150.0, 50.0, 20.0],
            ['Batterie radio', 'batterie', 80.0, '%', 100.0, 30.0, 15.0, null],
            ['Batterie QrX16', 'batterie', 80.0, '%', 100.0, 25.0, 10.0, null],
            ['Batterie CH2019', 'batterie', 80.0, '%', 100.0, 25.0, 10.0, null],
        ];
        foreach ($jeu as $ligne) {
            $this->creerRessource(
                $sortieId,
                $ligne[0],
                $ligne[1],
                $ligne[2],
                $ligne[3],
                $ligne[4],
                $ligne[5],
                $ligne[6],
                $ligne[7],
                'simulation'
            );
        }
    }

    /** @return array{ressource: Ressource, avertissement: ?string} */
    public function enregistrerConsommation(string $ressourceId, float $quantite, ?string $note = null, ?string $horodatage = null, string $source = 'saisie_manuelle'): array
    {
        return $this->mouvement($ressourceId, 'consommation', $quantite, $note, $horodatage, $source);
    }

    /** @return array{ressource: Ressource, avertissement: ?string} */
    public function enregistrerApport(string $ressourceId, float $quantite, ?string $note = null, ?string $horodatage = null, string $source = 'saisie_manuelle'): array
    {
        return $this->mouvement($ressourceId, 'apport', $quantite, $note, $horodatage, $source);
    }

    /** @return array{ressource: Ressource, avertissement: ?string} */
    public function corrigerQuantite(string $ressourceId, float $nouvelleQuantite, string $justification, ?string $horodatage = null, string $source = 'saisie_manuelle'): array
    {
        $justification = trim($justification);
        if ($justification === '') {
            throw new InvalidArgumentException('La justification de la correction est obligatoire.');
        }
        if ($nouvelleQuantite < 0) {
            throw new InvalidArgumentException('La quantité ne peut pas être négative.');
        }
        $ressource = $this->trouver($ressourceId);
        $ecart = abs($nouvelleQuantite - $ressource->quantiteActuelle);
        if ($ecart == 0.0) {
            return ['ressource' => $ressource, 'avertissement' => 'Quantité inchangée.'];
        }

        return $this->appliquer($ressource, 'correction', $ecart, $nouvelleQuantite, $justification, $horodatage, $source);
    }

    public function modifierSeuils(string $ressourceId, float $seuilBas, float $seuilCritique): Ressource
    {
        if ($seuilCritique > $seuilBas) {
            throw new InvalidArgumentException('Le seuil critique doit être inférieur ou égal au seuil bas.');
        }
        if ($seuilBas < 0 || $seuilCritique < 0) {
            throw new InvalidArgumentException('Les seuils doivent être positifs ou nuls.');
        }
        $toutes = $this->depot()->toutes();
        foreach ($toutes as $ressource) {
            if ($ressource->id !== $ressourceId) {
                continue;
            }
            $this->verifierModifiable($ressource);
            $avant = $ressource->niveauAlerte;
            $ressource->seuilBas = $seuilBas;
            $ressource->seuilCritique = $seuilCritique;
            $ressource->niveauAlerte = $this->niveauDe($ressource->quantiteActuelle, $seuilBas, $seuilCritique);
            $ressource->derniereMiseAJour = maintenantLocal();
            $this->depot()->sauvegarderToutes($toutes);
            $this->notifierChangement($ressource, $avant);

            return $ressource;
        }
        throw new InvalidArgumentException('Ressource inconnue : ' . $ressourceId);
    }

    public function evaluerNiveau(string $ressourceId): string
    {
        $ressource = $this->trouver($ressourceId);

        return $this->niveauDe($ressource->quantiteActuelle, $ressource->seuilBas, $ressource->seuilCritique);
    }

    /** @return list<Ressource> */
    public function getResourcesSortie(string $sortieId): array
    {
        return array_values(array_filter(
            $this->depot()->toutes(),
            static fn (Ressource $r): bool => $r->sortieId === $sortieId
        ));
    }

    public function trouver(string $id): Ressource
    {
        foreach ($this->depot()->toutes() as $ressource) {
            if ($ressource->id === $id) {
                return $ressource;
            }
        }
        throw new InvalidArgumentException('Ressource inconnue : ' . $id);
    }

    public function trouverParNom(string $sortieId, string $nom): ?Ressource
    {
        foreach ($this->getResourcesSortie($sortieId) as $ressource) {
            if ($ressource->nom === $nom) {
                return $ressource;
            }
        }

        return null;
    }

    /** @return list<MouvementRessource> */
    public function getMouvements(string $ressourceId): array
    {
        $liste = array_values(array_filter(
            (new MouvementRepository($this->c->stockage2()))->tous(),
            static fn (MouvementRessource $m): bool => $m->ressourceId === $ressourceId
        ));
        usort($liste, static fn (MouvementRessource $a, MouvementRessource $b): int => strcmp($a->horodatage, $b->horodatage));

        return $liste;
    }

    /** @return array<string, mixed> */
    public function calculerAutonomie(string $ressourceId): array
    {
        $ressource = $this->trouver($ressourceId);
        $consommations = array_values(array_filter(
            $this->getMouvements($ressourceId),
            static fn (MouvementRessource $m): bool => $m->typeMouvement === 'consommation'
        ));
        $taux = null;
        $hypotheses = [];
        if (count($consommations) >= 2) {
            $heures = (dateVersObjet($consommations[array_key_last($consommations)]->horodatage)->getTimestamp()
                - dateVersObjet($consommations[0]->horodatage)->getTimestamp()) / 3600;
            if ($heures >= 1) {
                $total = 0.0;
                foreach ($consommations as $mouvement) {
                    $total += $mouvement->quantite;
                }
                $taux = $total / $heures;
                $hypotheses[] = 'Consommation moyenne observée : ' . nombreFr($taux) . ' ' . $ressource->unite
                    . '/h sur ' . nombreFr($heures) . ' h';
            }
        }
        if ($taux === null && $ressource->consommationHoraireEstimee !== null && $ressource->consommationHoraireEstimee > 0) {
            $taux = $ressource->consommationHoraireEstimee;
            $hypotheses[] = 'Consommation horaire estimée saisie : ' . nombreFr($taux) . ' ' . $ressource->unite . '/h';
        }
        if ($taux === null || $taux <= 0) {
            return [
                'calculable' => false,
                'autonomie_heures' => null,
                'hypotheses' => [],
                'raison_non_calculable' => 'Autonomie non calculable : données insuffisantes.',
            ];
        }
        $hypotheses[] = 'Estimation simple, consommation supposée constante';

        return [
            'calculable' => true,
            'autonomie_heures' => round($ressource->quantiteActuelle / $taux, 1),
            'hypotheses' => $hypotheses,
            'raison_non_calculable' => null,
        ];
    }

    /** @return array<string, mixed> */
    public function calculerAutonomieGlobale(string $sortieId): array
    {
        $limitante = null;
        $minimum = null;
        $nonCalculables = [];
        foreach ($this->getResourcesSortie($sortieId) as $ressource) {
            if (!in_array($ressource->type, [TypeRessource::EAU, TypeRessource::NOURRITURE, TypeRessource::ENERGIE], true)) {
                continue;
            }
            $autonomie = $this->calculerAutonomie($ressource->id);
            if (!$autonomie['calculable']) {
                $nonCalculables[] = ['id' => $ressource->id, 'nom' => $ressource->nom, 'raison' => $autonomie['raison_non_calculable']];
                continue;
            }
            if ($minimum === null || $autonomie['autonomie_heures'] < $minimum) {
                $minimum = $autonomie['autonomie_heures'];
                $limitante = $ressource->id;
            }
        }
        if ($minimum === null) {
            return [
                'calculable' => false,
                'autonomie_heures' => null,
                'ressource_limitante' => null,
                'non_calculables' => $nonCalculables,
            ];
        }

        return [
            'calculable' => true,
            'autonomie_heures' => $minimum,
            'ressource_limitante' => $limitante,
            'non_calculables' => $nonCalculables,
        ];
    }

    /** @return array<string, mixed> */
    public function vue(Ressource $ressource): array
    {
        $autonomie = $this->calculerAutonomie($ressource->id);
        $ligne = $ressource->toArray();
        $ligne['autonomie'] = $autonomie;

        return $ligne;
    }

    /** @return array<string, mixed> */
    public function exporterSortie(string $sortieId): array
    {
        $ressources = [];
        foreach ($this->getResourcesSortie($sortieId) as $ressource) {
            $ressources[] = $this->vue($ressource);
        }

        return [
            'sortie_id' => $sortieId,
            'ressources' => $ressources,
            'autonomie_globale' => $this->calculerAutonomieGlobale($sortieId),
            'simulation' => true,
        ];
    }

    public function figerSortie(string $sortieId): void
    {
        $toutes = $this->depot()->toutes();
        foreach ($toutes as $ressource) {
            if ($ressource->sortieId === $sortieId) {
                $ressource->gelee = true;
            }
        }
        $this->depot()->sauvegarderToutes($toutes);
    }

    /** @return array{ressource: Ressource, avertissement: ?string} */
    private function mouvement(string $ressourceId, string $type, float $quantite, ?string $note, ?string $horodatage, string $source): array
    {
        if ($quantite <= 0) {
            throw new InvalidArgumentException('La quantité du mouvement doit être supérieure à 0.');
        }
        $ressource = $this->trouver($ressourceId);
        $this->verifierSortieOuverte($ressource);
        $avertissement = null;
        $nouvelle = $ressource->quantiteActuelle;
        if ($type === 'consommation') {
            if ($quantite > $ressource->quantiteActuelle + 0.0001) {
                throw new InvalidArgumentException('Quantité supérieure au stock disponible.');
            }
            $nouvelle = round($ressource->quantiteActuelle - $quantite, 4);
        } else {
            $nouvelle = $ressource->quantiteActuelle + $quantite;
            if ($ressource->capaciteMax !== null && $nouvelle > $ressource->capaciteMax) {
                $nouvelle = $ressource->capaciteMax;
                $avertissement = 'Apport plafonné à la capacité maximale (' . nombreFr($ressource->capaciteMax) . ' ' . $ressource->unite . ').';
                $quantite = round($nouvelle - $ressource->quantiteActuelle, 4);
                if ($quantite <= 0) {
                    return ['ressource' => $ressource, 'avertissement' => 'Capacité déjà atteinte.'];
                }
            }
        }

        return $this->appliquer($ressource, $type, $quantite, $nouvelle, $note, $horodatage, $source, $avertissement);
    }

    /** @return array{ressource: Ressource, avertissement: ?string} */
    private function appliquer(
        Ressource $ressource,
        string $type,
        float $quantiteMouvement,
        float $nouvelle,
        ?string $note,
        ?string $horodatage,
        string $source,
        ?string $avertissement = null,
    ): array {
        if ($ressource->capaciteMax !== null && $nouvelle > $ressource->capaciteMax + 0.0001) {
            throw new InvalidArgumentException('La quantité dépasse la capacité maximale.');
        }
        $avantNiveau = $ressource->niveauAlerte;
        $avantQ = $ressource->quantiteActuelle;
        $ressource->quantiteActuelle = round($nouvelle, 4);
        $ressource->niveauAlerte = $this->niveauDe($ressource->quantiteActuelle, $ressource->seuilBas, $ressource->seuilCritique);
        $ressource->derniereMiseAJour = $horodatage !== null ? normaliserDateIso($horodatage) : maintenantLocal();
        if ($source === 'saisie_manuelle') {
            $ressource->sourceDonnee = 'saisie_manuelle';
        }
        $this->sauver($ressource);
        $depotMouvements = new MouvementRepository($this->c->stockage2());
        $mouvements = $depotMouvements->tous();
        $mouvements[] = new MouvementRessource(
            identifiantSuivant('MVT', array_map(static fn (MouvementRessource $m): string => $m->id, $mouvements)),
            $ressource->id,
            $ressource->sortieId,
            $type,
            round($quantiteMouvement, 4),
            $ressource->derniereMiseAJour,
            $note !== null && trim($note) !== '' ? trim($note) : null,
            $source,
            $avantQ,
            $ressource->quantiteActuelle,
        );
        $depotMouvements->sauvegarderTous($mouvements);
        $this->notifierChangement($ressource, $avantNiveau);

        return ['ressource' => $this->trouver($ressource->id), 'avertissement' => $avertissement];
    }

    private function notifierChangement(Ressource $ressource, string $niveauAvant): void
    {
        if ($ressource->niveauAlerte === $niveauAvant) {
            return;
        }
        $type = $this->typeEvenement($ressource);
        $gravite = match ($ressource->niveauAlerte) {
            'critique' => 'critique',
            'bas' => 'attention',
            default => 'info',
        };
        $seuil = $ressource->niveauAlerte === 'critique' ? $ressource->seuilCritique : $ressource->seuilBas;
        $autonomie = $this->calculerAutonomie($ressource->id);
        $this->c->evenements()->emettre([
            'sortie_id' => $ressource->sortieId,
            'type' => $type,
            'ressource_id' => $ressource->id,
            'ressource_nom' => $ressource->nom,
            'type_ressource' => $ressource->type->value,
            'quantite_actuelle' => $ressource->quantiteActuelle,
            'unite' => $ressource->unite,
            'seuil_declenche' => $seuil,
            'gravite' => $gravite,
            'autonomie_heures' => $autonomie['autonomie_heures'],
            'description' => 'Niveau simulé ou saisi de « ' . $ressource->nom . ' » : ' . $ressource->niveauAlerte . '.',
            'simulation' => true,
        ], $this->cle($ressource), $ressource->niveauAlerte);
    }

    private function typeEvenement(Ressource $ressource): string
    {
        $robot = $this->c->robots()->trouverParRessource($ressource->id);
        $equipement = $this->c->equipements()->trouverParRessource($ressource->id);
        $niveau = $ressource->niveauAlerte;
        if ($niveau === 'normal') {
            if ($robot) {
                return 'robot_retour_normal';
            }
            if ($equipement) {
                return 'equipement_retour_normal';
            }

            return 'ressource_retour_normal';
        }
        if ($niveau === 'critique') {
            if ($robot) {
                return 'robot_batterie_critique';
            }
            if ($equipement && $ressource->type === TypeRessource::BATTERIE) {
                return 'equipement_batterie_critique';
            }

            return 'ressource_critique';
        }
        if ($robot) {
            return 'robot_batterie_basse';
        }
        if ($equipement && $ressource->type === TypeRessource::BATTERIE) {
            return 'equipement_batterie_basse';
        }

        return 'ressource_basse';
    }

    private function cle(Ressource $ressource): string
    {
        return 'ressource:' . $ressource->id;
    }

    private function verifierModifiable(Ressource $ressource): void
    {
        if ($ressource->gelee) {
            throw new InvalidArgumentException('Ressources figées : cette sortie est terminée ou interrompue.');
        }
        $this->verifierSortieOuverte($ressource);
    }

    private function verifierSortieOuverte(Ressource $ressource): void
    {
        $sortie = $this->c->sorties()->trouver($ressource->sortieId);
        if ($sortie->statut->estFigee()) {
            throw new InvalidArgumentException('Sortie terminée ou interrompue : ressources en lecture seule.');
        }
        if (!in_array($sortie->statut, [StatutSortie::PLANIFIEE, StatutSortie::EN_COURS], true)) {
            throw new InvalidArgumentException('Mouvement refusé pour ce statut de sortie.');
        }
    }

    private function sauver(Ressource $ressource): void
    {
        $toutes = $this->depot()->toutes();
        foreach ($toutes as $index => $existant) {
            if ($existant->id === $ressource->id) {
                $toutes[$index] = $ressource;
            }
        }
        $this->depot()->sauvegarderToutes($toutes);
    }

    private function niveauDe(float $quantite, float $seuilBas, float $seuilCritique): string
    {
        if ($quantite <= $seuilCritique) {
            return 'critique';
        }
        if ($quantite <= $seuilBas) {
            return 'bas';
        }

        return 'normal';
    }

    private function valider(string $nom, float $quantite, string $unite, ?float $capacite, float $seuilBas, float $seuilCritique, ?float $conso): void
    {
        if (trim($nom) === '' || trim($unite) === '') {
            throw new InvalidArgumentException('Le nom et l\'unité sont obligatoires.');
        }
        if ($quantite < 0) {
            throw new InvalidArgumentException('La quantité ne peut pas être négative.');
        }
        if ($capacite !== null && $quantite > $capacite) {
            throw new InvalidArgumentException('La quantité dépasse la capacité maximale.');
        }
        if ($seuilCritique > $seuilBas) {
            throw new InvalidArgumentException('Le seuil critique doit être inférieur ou égal au seuil bas.');
        }
        if ($conso !== null && $conso < 0) {
            throw new InvalidArgumentException('La consommation horaire estimée ne peut pas être négative.');
        }
    }

    private function depot(): RessourceRepository
    {
        return new RessourceRepository($this->c->stockage2());
    }
}
