<?php

declare(strict_types=1);

/** Journal des événements de sortie (data/historique_sorties.json). */
final class JournalSortie
{
    public function __construct(private Conteneur $c)
    {
    }

    private function stockage(): StorageManager
    {
        return $this->c->stockage2();
    }

    /** @param array<string, mixed> $detail */
    public function ajouter(string $sortieId, string $type, array $detail = []): void
    {
        $lignes = $this->stockage()->lireEnregistrements('historique_sorties.json');
        $lignes[] = [
            'horodatage' => maintenantLocal(),
            'sortie_id' => $sortieId,
            'type' => $type,
            'detail' => $detail,
            'simulation' => true,
        ];
        $this->stockage()->ecrireEnregistrements('historique_sorties.json', $lignes);
    }

    /** @return list<array<string, mixed>> */
    public function pourSortie(string $sortieId): array
    {
        $lignes = array_values(array_filter(
            $this->stockage()->lireEnregistrements('historique_sorties.json'),
            static fn (array $ligne): bool => ($ligne['sortie_id'] ?? '') === $sortieId
        ));
        usort($lignes, static fn (array $a, array $b): int => strcmp((string) $b['horodatage'], (string) $a['horodatage']));

        return $lignes;
    }

    public function vider(): void
    {
        $this->stockage()->ecrireEnregistrements('historique_sorties.json', []);
    }
}
