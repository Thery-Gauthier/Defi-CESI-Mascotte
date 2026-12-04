<?php

declare(strict_types=1);

final class ExpeditionService
{
    public function __construct(private Conteneur $c)
    {
    }

    public function creer(
        string $nomMission,
        string $destination,
        string $dateDepart,
        float $dureePrevueHeures,
        string $description,
    ): Expedition {
        $nomMission = trim($nomMission);
        $destination = trim($destination);
        if ($nomMission === '' || $destination === '') {
            throw new InvalidArgumentException('Le nom de la mission et la destination sont obligatoires.');
        }
        if ($dureePrevueHeures <= 0) {
            throw new InvalidArgumentException('La durée prévue doit être supérieure à 0.');
        }
        $date = normaliserDateIso($dateDepart);
        $toutes = $this->depot()->toutes();
        $expedition = new Expedition(
            identifiantSuivant('EXP', array_map(static fn (Expedition $e): string => $e->id, $toutes)),
            $nomMission,
            $destination,
            $date,
            $dureePrevueHeures,
            StatutExpedition::PREPARATION,
            trim($description),
        );
        $toutes[] = $expedition;
        $this->depot()->sauvegarderToutes($toutes);

        return $expedition;
    }

    public function trouver(string $id): Expedition
    {
        foreach ($this->depot()->toutes() as $expedition) {
            if ($expedition->id === $id) {
                return $expedition;
            }
        }
        throw new InvalidArgumentException('Expédition inconnue : ' . $id);
    }

    /** @return list<Expedition> */
    public function toutes(): array
    {
        return $this->depot()->toutes();
    }

    public function getMissionEnCours(): ?Expedition
    {
        $toutes = $this->depot()->toutes();
        foreach ($toutes as $expedition) {
            if ($expedition->statut === StatutExpedition::EN_COURS) {
                return $expedition;
            }
        }
        foreach ([StatutExpedition::PRETE, StatutExpedition::PREPARATION] as $statut) {
            foreach ($toutes as $expedition) {
                if ($expedition->statut === $statut) {
                    return $expedition;
                }
            }
        }

        return null;
    }

    /** @return list<Expedition> */
    public function listerSortiesPrecedentes(): array
    {
        $liste = array_values(array_filter(
            $this->depot()->toutes(),
            static fn (Expedition $e): bool => $e->statut === StatutExpedition::TERMINEE
                || $e->statut === StatutExpedition::INTERROMPUE
        ));
        usort($liste, static fn (Expedition $a, Expedition $b): int => strcmp($b->dateDepart, $a->dateDepart));

        return $liste;
    }

    public function changerStatut(string $id, string $nouveauStatut): Expedition
    {
        $cible = StatutExpedition::tryFrom($nouveauStatut);
        if ($cible === null) {
            throw new InvalidArgumentException('Statut d\'expédition inconnu.');
        }
        $toutes = $this->depot()->toutes();
        foreach ($toutes as $index => $expedition) {
            if ($expedition->id !== $id) {
                continue;
            }
            if (!$expedition->statut->peutAllerVers($cible)) {
                throw new InvalidArgumentException(
                    'Transition refusée : ' . $expedition->statut->libelle() . ' vers ' . $cible->libelle() . '.'
                );
            }
            $expedition->statut = $cible;
            $toutes[$index] = $expedition;
            $this->depot()->sauvegarderToutes($toutes);

            return $expedition;
        }
        throw new InvalidArgumentException('Expédition inconnue : ' . $id);
    }

    /** @param array<string, mixed> $champs */
    public function modifier(string $id, array $champs): Expedition
    {
        $toutes = $this->depot()->toutes();
        foreach ($toutes as $expedition) {
            if ($expedition->id !== $id) {
                continue;
            }
            if (isset($champs['nom_mission'])) {
                $nom = trim((string) $champs['nom_mission']);
                if ($nom === '') {
                    throw new InvalidArgumentException('Le nom de la mission est obligatoire.');
                }
                $expedition->nomMission = $nom;
            }
            if (isset($champs['destination'])) {
                $destination = trim((string) $champs['destination']);
                if ($destination === '') {
                    throw new InvalidArgumentException('La destination est obligatoire.');
                }
                $expedition->destination = $destination;
            }
            if (isset($champs['date_depart'])) {
                $expedition->dateDepart = normaliserDateIso((string) $champs['date_depart']);
            }
            if (isset($champs['duree_prevue_heures'])) {
                $duree = (float) $champs['duree_prevue_heures'];
                if ($duree <= 0) {
                    throw new InvalidArgumentException('La durée prévue doit être supérieure à 0.');
                }
                $expedition->dureePrevueHeures = $duree;
            }
            if (isset($champs['description'])) {
                $expedition->description = trim((string) $champs['description']);
            }
            $this->depot()->sauvegarderToutes($toutes);

            return $expedition;
        }
        throw new InvalidArgumentException('Expédition inconnue : ' . $id);
    }

    public function exporterPourAutresPoles(?string $id = null): ?array
    {
        $expedition = $id === null || $id === '' ? $this->getMissionEnCours() : $this->trouver($id);

        return $expedition?->toArray();
    }

    private function depot(): ExpeditionRepository
    {
        return new ExpeditionRepository($this->c->stockage2());
    }
}
