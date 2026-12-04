<?php

declare(strict_types=1);

final class IntegriteService
{
    public function __construct(private Conteneur $c)
    {
    }

    /** @return list<string> */
    public function verifierCoherence(): array
    {
        $anomalies = [];
        $expeditions = [];
        foreach ($this->c->expeditions()->toutes() as $expedition) {
            $expeditions[$expedition->id] = $expedition;
            if (StatutExpedition::tryFrom($expedition->statut->value) === null) {
                $anomalies[] = 'Statut d\'expédition invalide : ' . $expedition->id;
            }
        }
        $sorties = [];
        foreach ((new SortieRepository($this->c->stockage2()))->toutes() as $sortie) {
            $sorties[$sortie->id] = $sortie;
            if (!isset($expeditions[$sortie->expeditionId])) {
                $anomalies[] = 'La sortie ' . $sortie->id . ' référence une expédition absente.';
            }
            if (StatutSortie::tryFrom($sortie->statut->value) === null) {
                $anomalies[] = 'Statut de sortie invalide : ' . $sortie->id;
            }
        }
        foreach ((new ChecklistRepository($this->c->stockage2()))->toutes() as $checklist) {
            if (!isset($sorties[$checklist->sortieId])) {
                $anomalies[] = 'Checklist sans sortie : ' . $checklist->sortieId;
            }
        }
        foreach ((new RessourceRepository($this->c->stockage2()))->toutes() as $ressource) {
            if (!isset($sorties[$ressource->sortieId])) {
                $anomalies[] = 'Ressource sans sortie : ' . $ressource->id;
            }
            if ($ressource->capaciteMax !== null && $ressource->quantiteActuelle > $ressource->capaciteMax + 0.001) {
                $anomalies[] = 'Quantité supérieure à la capacité : ' . $ressource->id;
            }
            if ($ressource->type === TypeRessource::BATTERIE && ($ressource->quantiteActuelle < 0 || $ressource->quantiteActuelle > 100)) {
                $anomalies[] = 'Batterie hors de 0 à 100 : ' . $ressource->id;
            }
        }
        $precedent = [];
        foreach ((new MouvementRepository($this->c->stockage2()))->tous() as $mouvement) {
            $cle = $mouvement->ressourceId;
            if (isset($precedent[$cle]) && $mouvement->horodatage < $precedent[$cle]) {
                $anomalies[] = 'Mouvements dans le désordre pour ' . $cle;
            }
            $precedent[$cle] = $mouvement->horodatage;
        }
        foreach ($this->c->equipements()->getEquipements(null, null, null) as $equipement) {
            if ($equipement->sortieId !== null && !isset($sorties[$equipement->sortieId])) {
                $anomalies[] = 'Équipement sans sortie : ' . $equipement->id;
            }
            if ($equipement->ressourceId !== null) {
                try {
                    $this->c->ressources()->trouver($equipement->ressourceId);
                } catch (InvalidArgumentException) {
                    $anomalies[] = 'Équipement lié à une ressource absente : ' . $equipement->id;
                }
            }
            $niveau = $equipement->niveauBatteriePourcent;
            if ($niveau !== null && ($niveau < 0 || $niveau > 100)) {
                $anomalies[] = 'Niveau de batterie hors limites : ' . $equipement->id;
            }
        }
        foreach ((new RobotRepository($this->c->stockage2()))->tous() as $robot) {
            if (!isset($sorties[$robot->sortieId])) {
                $anomalies[] = 'Robot sans sortie : ' . $robot->id;
            }
            if ($robot->ressourceId !== null) {
                try {
                    $this->c->ressources()->trouver($robot->ressourceId);
                } catch (InvalidArgumentException) {
                    $anomalies[] = 'Robot lié à une ressource absente : ' . $robot->id;
                }
            }
            if (StatutRobot::tryFrom($robot->statut->value) === null) {
                $anomalies[] = 'Statut robot invalide : ' . $robot->id;
            }
        }
        $precedentReleve = '';
        try {
            foreach ($this->c->environnement()->getHistorique(null, null, null) as $releve) {
                // getHistorique est trié du plus récent au plus ancien : on vérifie l'ordre inverse.
            }
            $croissants = $this->c->environnement()->getHistorique(null, null, null);
            $croissants = array_reverse($croissants);
            foreach ($croissants as $releve) {
                if ($precedentReleve !== '' && $releve->horodatage < $precedentReleve) {
                    $anomalies[] = 'Relevés environnement dans le désordre.';
                    break;
                }
                $precedentReleve = $releve->horodatage;
            }
        } catch (RuntimeException $e) {
            $anomalies[] = 'Environnement illisible : ' . $e->getMessage();
        }

        return $anomalies;
    }
}
