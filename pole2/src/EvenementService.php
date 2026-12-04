<?php

declare(strict_types=1);

/**
 * Événements destinés au module santé / sécurité.
 * Un événement n'est émis pour une clé donnée que si le niveau change.
 */
final class EvenementService
{
    public function __construct(private Conteneur $c)
    {
    }

    /** @param array<string, mixed> $evenement */
    public function emettre(array $evenement, ?string $cleNiveau = null, ?string $niveau = null): ?array
    {
        $etat = $this->etat();
        if ($cleNiveau !== null) {
            $precedent = $etat['niveaux'][$cleNiveau] ?? null;
            if ($precedent === $niveau) {
                return null;
            }
            $etat['niveaux'][$cleNiveau] = $niveau;
        }
        $ids = array_map(static fn (array $e): string => (string) ($e['id'] ?? ''), $etat['evenements']);
        $evenement['id'] = $evenement['id'] ?? identifiantSuivant('EVT', $ids);
        $evenement['horodatage'] = $evenement['horodatage'] ?? maintenantLocal();
        $evenement['simulation'] = true;
        $evenement['version_contrat'] = Contrat::VERSION;
        $evenement['traite'] = (bool) ($evenement['traite'] ?? false);
        $etat['evenements'][] = $evenement;
        $this->sauver($etat);
        $sortieId = (string) ($evenement['sortie_id'] ?? '');
        if ($sortieId !== '') {
            $this->c->journal()->ajouter($sortieId, (string) $evenement['type'], [
                'evenement_id' => $evenement['id'],
                'gravite' => $evenement['gravite'] ?? null,
                'description' => $evenement['description'] ?? null,
            ]);
        }

        return $evenement;
    }

    public function niveauActuel(string $cle): ?string
    {
        $niveaux = $this->etat()['niveaux'];

        return isset($niveaux[$cle]) ? (string) $niveaux[$cle] : null;
    }

    public function definirNiveau(string $cle, string $niveau): void
    {
        $etat = $this->etat();
        $etat['niveaux'][$cle] = $niveau;
        $this->sauver($etat);
    }

    /** @return list<array<string, mixed>> */
    public function getEvenementsNonTraites(): array
    {
        return array_values(array_filter(
            $this->etat()['evenements'],
            static fn (array $e): bool => empty($e['traite'])
        ));
    }

    /** @return list<array<string, mixed>> */
    public function tous(): array
    {
        return $this->etat()['evenements'];
    }

    public function marquerCommeTraite(string $id): void
    {
        $etat = $this->etat();
        $trouve = false;
        foreach ($etat['evenements'] as &$evenement) {
            if (($evenement['id'] ?? '') === $id) {
                $evenement['traite'] = true;
                $trouve = true;
            }
        }
        unset($evenement);
        if (!$trouve) {
            throw new InvalidArgumentException('Événement introuvable : ' . $id);
        }
        $this->sauver($etat);
    }

    public function vider(): void
    {
        $this->sauver(['evenements' => [], 'niveaux' => []]);
    }

    /** @return array{evenements: list<array<string, mixed>>, niveaux: array<string, string>} */
    private function etat(): array
    {
        if (!is_file($this->c->stockage2()->chemin('evenements_pole3.json'))) {
            return ['evenements' => [], 'niveaux' => []];
        }
        $objet = $this->c->stockage2()->lireObjet('evenements_pole3.json');

        return [
            'evenements' => array_values($objet['evenements'] ?? []),
            'niveaux' => $objet['niveaux'] ?? [],
        ];
    }

    /** @param array{evenements: list<array<string, mixed>>, niveaux: array<string, string>} $etat */
    private function sauver(array $etat): void
    {
        $this->c->stockage2()->ecrireObjet('evenements_pole3.json', $etat);
    }
}
