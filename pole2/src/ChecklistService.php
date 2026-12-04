<?php

declare(strict_types=1);

final class ChecklistService implements ChecklistProviderInterface
{
    public function __construct(private Conteneur $c)
    {
    }

    /** @return list<array<string, mixed>> */
    public static function modeleParDefaut(): array
    {
        $lignes = [
            ['Santé et secours', 'sante_secours', 'Trousse de premiers secours', true],
            ['Santé et secours', 'sante_secours', 'Couverture de survie', true],
            ['Santé et secours', 'sante_secours', 'Médicaments personnels', false],
            ['Eau', 'eau', 'Réserve d\'eau suffisante', true],
            ['Eau', 'eau', 'Purificateur d\'eau', true],
            ['Eau', 'eau', 'Gourde de secours', false],
            ['Nourriture', 'nourriture', 'Rations pour la durée prévue', true],
            ['Nourriture', 'nourriture', 'Ration de réserve', true],
            ['Nourriture', 'nourriture', 'Snacks énergétiques', false],
            ['Énergie', 'energie', 'Batteries chargées', true],
            ['Énergie', 'energie', 'Batterie de secours', true],
            ['Énergie', 'energie', 'Panneau solaire portable', false],
            ['Communication', 'communication', 'Radio testée', true],
            ['Communication', 'communication', 'Canal de contact avec la base défini', true],
            ['Communication', 'communication', 'Balise de détresse', false],
            ['Navigation', 'navigation', 'Itinéraire chargé', true],
            ['Navigation', 'navigation', 'Point de retour confirmé', true],
            ['Navigation', 'navigation', 'Boussole', false],
            ['Robots', 'robots', 'QrX16 vérifié', true],
            ['Robots', 'robots', 'CH2019 vérifié', true],
            ['Robots', 'robots', 'Batteries des robots chargées', true],
            ['Camp', 'camp_survie', 'Tente ou abri', true],
            ['Camp', 'camp_survie', 'Couteau multifonction', true],
            ['Camp', 'camp_survie', 'Lampe frontale', true],
            ['Camp', 'camp_survie', 'Cordage', false],
        ];
        $elements = [];
        foreach ($lignes as $index => $ligne) {
            $elements[] = [
                'id' => sprintf('CHK-%03d', $index + 1),
                'nom' => $ligne[2],
                'categorie' => $ligne[1],
                'obligatoire' => $ligne[3],
                'verifie' => false,
                'note' => null,
                'date_verification' => null,
            ];
        }

        return $elements;
    }

    public function creerPourSortie(string $sortieId): ChecklistSortie
    {
        $depot = $this->depot();
        $elements = array_map(
            static fn (array $ligne): ElementChecklist => ElementChecklist::fromArray($ligne),
            $depot->lireModele()
        );
        $checklist = new ChecklistSortie($sortieId, $elements, maintenantLocal(), false, null);
        $toutes = $depot->toutes();
        $toutes[] = $checklist;
        $depot->sauvegarderToutes($toutes);

        return $checklist;
    }

    public function getChecklist(string $sortieId): ChecklistSortie
    {
        foreach ($this->depot()->toutes() as $checklist) {
            if ($checklist->sortieId === $sortieId) {
                return $checklist;
            }
        }
        throw new InvalidArgumentException('Checklist introuvable pour la sortie ' . $sortieId);
    }

    public function cocher(string $sortieId, string $elementId, ?string $note = null): void
    {
        $this->modifierElement($sortieId, $elementId, function (ElementChecklist $element) use ($note): void {
            $element->verifie = true;
            $element->dateVerification = maintenantLocal();
            if ($note !== null) {
                $element->note = $note;
            }
        }, true);
    }

    public function decocher(string $sortieId, string $elementId): void
    {
        $this->modifierElement($sortieId, $elementId, function (ElementChecklist $element): void {
            $element->verifie = false;
            $element->dateVerification = null;
        }, false);
    }

    public function modifierNote(string $sortieId, string $elementId, string $note): void
    {
        $this->modifierElement($sortieId, $elementId, function (ElementChecklist $element) use ($note): void {
            $element->note = trim($note) === '' ? null : trim($note);
        }, null);
    }

    public function ajouterElement(string $sortieId, string $nom, string $categorie, bool $obligatoire): ElementChecklist
    {
        $nom = trim($nom);
        if ($nom === '') {
            throw new InvalidArgumentException('Le nom de l\'élément est obligatoire.');
        }
        $cat = CategorieChecklist::tryFrom($categorie);
        if ($cat === null) {
            throw new InvalidArgumentException('Catégorie de checklist inconnue.');
        }
        $toutes = $this->depot()->toutes();
        foreach ($toutes as $checklist) {
            if ($checklist->sortieId !== $sortieId) {
                continue;
            }
            if ($checklist->gelee) {
                throw new InvalidArgumentException('Checklist figée : modification refusée.');
            }
            $ids = array_map(static fn (ElementChecklist $e): string => $e->id, $checklist->elements);
            $element = new ElementChecklist(identifiantSuivant('CHK', $ids), $nom, $cat, $obligatoire);
            $checklist->elements[] = $element;
            $this->depot()->sauvegarderToutes($toutes);

            return $element;
        }
        throw new InvalidArgumentException('Checklist introuvable pour la sortie ' . $sortieId);
    }

    /** @return array<string, mixed> */
    public function calculerProgression(string $sortieId): array
    {
        $checklist = $this->getChecklist($sortieId);
        $total = count($checklist->elements);
        $verifies = count(array_filter($checklist->elements, static fn (ElementChecklist $e): bool => $e->verifie));
        $obligatoires = array_values(array_filter($checklist->elements, static fn (ElementChecklist $e): bool => $e->obligatoire));
        $obligatoiresVerifies = count(array_filter($obligatoires, static fn (ElementChecklist $e): bool => $e->verifie));
        $parCategorie = [];
        foreach (CategorieChecklist::cases() as $categorie) {
            $dansCat = array_values(array_filter(
                $checklist->elements,
                static fn (ElementChecklist $e): bool => $e->categorie === $categorie
            ));
            $totalCat = count($dansCat);
            $verifiesCat = count(array_filter($dansCat, static fn (ElementChecklist $e): bool => $e->verifie));
            $manquants = [];
            foreach ($dansCat as $element) {
                if ($element->obligatoire && !$element->verifie) {
                    $manquants[] = $element->nom;
                }
            }
            $parCategorie[$categorie->value] = [
                'libelle' => $categorie->libelle(),
                'verifies' => $verifiesCat,
                'total' => $totalCat,
                'pourcentage' => $totalCat === 0 ? 0.0 : round($verifiesCat / $totalCat * 100, 1),
                'obligatoires_manquants' => $manquants,
            ];
        }

        return [
            'pourcentage_global' => $total === 0 ? 0.0 : round($verifies / $total * 100, 1),
            'pourcentage_obligatoires' => $obligatoires === [] ? 100.0 : round($obligatoiresVerifies / count($obligatoires) * 100, 1),
            'par_categorie' => $parCategorie,
        ];
    }

    /** @return list<array<string, mixed>> */
    public function getObligatoiresManquants(string $sortieId): array
    {
        return $this->manquants($sortieId, true);
    }

    /** @return list<array<string, mixed>> */
    public function getFacultatifsManquants(string $sortieId): array
    {
        return $this->manquants($sortieId, false);
    }

    /** @return array<string, mixed> */
    public function evaluerDepart(string $sortieId): array
    {
        $progression = $this->calculerProgression($sortieId);
        $bloquants = $this->getObligatoiresManquants($sortieId);
        $avertissements = array_map(
            static fn (array $element): string => 'Contrôle facultatif non vérifié : ' . $element['nom'],
            $this->getFacultatifsManquants($sortieId)
        );

        foreach ($this->c->ressources()->getResourcesSortie($sortieId) as $ressource) {
            $vue = $this->c->ressources()->vue($ressource);
            if (in_array($vue['niveau_alerte'], ['bas', 'critique'], true)) {
                $avertissements[] = 'Ressource « ' . $ressource->nom . ' » déjà au niveau ' . $vue['niveau_alerte'] . '.';
            }
        }
        $sortie = $this->c->sorties()->trouver($sortieId);
        $autonomie = $this->c->ressources()->calculerAutonomieGlobale($sortieId);
        if ($autonomie['calculable'] && $autonomie['autonomie_heures'] !== null && $autonomie['autonomie_heures'] < $sortie->dureeEstimeeHeures) {
            $avertissements[] = 'Autonomie estimée (' . nombreFr((float) $autonomie['autonomie_heures'])
                . ' h) inférieure à la durée prévue de la sortie.';
        }

        foreach ($this->c->equipements()->getEquipements($sortieId, null, null) as $equipement) {
            $etat = $equipement->etat;
            if (!$etat->estUtilisable()) {
                $avertissements[] = 'Équipement non opérationnel : ' . $equipement->nom . ' (' . $etat->libelle() . ').';
            }
            if ($equipement->estCritiqueMission && ($etat === EtatEquipement::EN_PANNE || $etat === EtatEquipement::INDISPONIBLE)) {
                $bloquants[] = [
                    'id' => $equipement->id,
                    'nom' => $equipement->nom,
                    'categorie' => 'equipement',
                    'message' => 'Équipement critique indisponible : ' . $equipement->nom,
                ];
            }
        }

        foreach ($this->c->robots()->getRobots($sortieId) as $robot) {
            $fiche = $this->c->robots()->exporter($robot);
            $raisons = [];
            if (in_array($robot->statut, [StatutRobot::EN_PANNE, StatutRobot::HORS_LIGNE], true)) {
                $raisons[] = $robot->statut->libelle();
            }
            if (($fiche['disponibilite'] ?? '') === 'indisponible') {
                $raisons[] = 'indisponible';
            }
            if (in_array($fiche['niveau_alerte_batterie'] ?? '', ['bas', 'critique'], true)) {
                $raisons[] = 'batterie ' . $fiche['niveau_alerte_batterie'];
            }
            if ($raisons !== []) {
                $avertissements[] = $robot->nom . ' : ' . implode(', ', array_unique($raisons)) . '.';
            }
        }

        $meteo = $this->c->environnement()->synthese();
        if (!$meteo['disponible']) {
            $avertissements[] = 'Conditions météo non vérifiées.';
        } else {
            if (in_array($meteo['fraicheur'], ['obsolete', 'inconnue'], true)) {
                $avertissements[] = 'Conditions météo non vérifiées (données ' . $meteo['fraicheur'] . ').';
            }
            foreach ($meteo['niveaux'] as $mesure => $niveau) {
                if ($niveau === 'attention') {
                    $avertissements[] = 'Environnement en attention : ' . $mesure . '.';
                }
                if ($niveau === 'critique') {
                    $bloquants[] = [
                        'id' => 'ENV',
                        'nom' => $mesure,
                        'categorie' => 'environnement',
                        'message' => 'Condition environnementale critique : ' . $mesure,
                    ];
                }
            }
        }

        return [
            'autorise' => $bloquants === [],
            'bloquants' => $bloquants,
            'avertissements' => $avertissements,
            'pourcentage_global' => $progression['pourcentage_global'],
            'pourcentage_obligatoires' => $progression['pourcentage_obligatoires'],
        ];
    }

    public function figer(string $sortieId): void
    {
        $toutes = $this->depot()->toutes();
        foreach ($toutes as $checklist) {
            if ($checklist->sortieId !== $sortieId) {
                continue;
            }
            $checklist->gelee = true;
            $checklist->dateGel = $checklist->dateGel ?? maintenantLocal();
            $this->depot()->sauvegarderToutes($toutes);

            return;
        }
        throw new InvalidArgumentException('Checklist introuvable pour la sortie ' . $sortieId);
    }

    public function controlesObligatoiresValides(string $sortieId): array
    {
        $evaluation = $this->evaluerDepart($sortieId);

        return [
            'valides' => $evaluation['bloquants'] === [],
            'manquants' => $evaluation['bloquants'],
        ];
    }

    /** @return array<string, mixed> */
    public function exporter(string $sortieId): array
    {
        $checklist = $this->getChecklist($sortieId);
        $progression = $this->calculerProgression($sortieId);
        $manquants = $this->getObligatoiresManquants($sortieId);

        return [
            'sortie_id' => $sortieId,
            'gelee' => $checklist->gelee,
            'date_gel' => $checklist->dateGel,
            'pourcentage_global' => $progression['pourcentage_global'],
            'pourcentage_obligatoires' => $progression['pourcentage_obligatoires'],
            'depart_autorise' => $manquants === [],
            'obligatoires_manquants' => array_map(static fn (array $e): array => [
                'id' => $e['id'],
                'nom' => $e['nom'],
                'categorie' => $e['categorie'],
            ], $manquants),
            'elements' => array_map(static fn (ElementChecklist $e): array => $e->toArray(), $checklist->elements),
            'simulation' => true,
        ];
    }

    private function modifierElement(string $sortieId, string $elementId, callable $action, ?bool $nouvelEtat): void
    {
        $toutes = $this->depot()->toutes();
        foreach ($toutes as $checklist) {
            if ($checklist->sortieId !== $sortieId) {
                continue;
            }
            if ($checklist->gelee) {
                throw new InvalidArgumentException('Checklist figée : modification refusée.');
            }
            $element = $checklist->trouver($elementId);
            $action($element);
            $this->depot()->sauvegarderToutes($toutes);
            if ($nouvelEtat !== null) {
                $this->c->journal()->ajouter($sortieId, 'checklist_modifiee', [
                    'element_id' => $element->id,
                    'element' => $element->nom,
                    'nouvel_etat' => $nouvelEtat ? 'verifie' : 'non_verifie',
                    'horodatage' => maintenantLocal(),
                ]);
            }

            return;
        }
        throw new InvalidArgumentException('Checklist introuvable pour la sortie ' . $sortieId);
    }

    /** @return list<array<string, mixed>> */
    private function manquants(string $sortieId, bool $obligatoire): array
    {
        $liste = [];
        foreach ($this->getChecklist($sortieId)->elements as $element) {
            if ($element->obligatoire === $obligatoire && !$element->verifie) {
                $liste[] = $element->toArray();
            }
        }

        return $liste;
    }

    private function depot(): ChecklistRepository
    {
        return new ChecklistRepository($this->c->stockage2());
    }
}
