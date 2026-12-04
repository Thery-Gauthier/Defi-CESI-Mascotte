<?php

declare(strict_types=1);

final class ChecklistSortie
{
    /** @param list<ElementChecklist> $elements */
    public function __construct(
        public string $sortieId,
        public array $elements,
        public string $dateCreation,
        public bool $gelee = false,
        public ?string $dateGel = null,
    ) {
    }

    public function trouver(string $elementId): ElementChecklist
    {
        foreach ($this->elements as $element) {
            if ($element->id === $elementId) {
                return $element;
            }
        }
        throw new InvalidArgumentException('Élément de checklist introuvable : ' . $elementId);
    }

    public function toArray(): array
    {
        return [
            'sortie_id' => $this->sortieId,
            'date_creation' => $this->dateCreation,
            'gelee' => $this->gelee,
            'date_gel' => $this->dateGel,
            'elements' => array_map(static fn (ElementChecklist $e): array => $e->toArray(), $this->elements),
        ];
    }

    public static function fromArray(array $ligne): self
    {
        return new self(
            (string) $ligne['sortie_id'],
            array_map(
                static fn (array $element): ElementChecklist => ElementChecklist::fromArray($element),
                $ligne['elements'] ?? []
            ),
            (string) $ligne['date_creation'],
            (bool) ($ligne['gelee'] ?? false),
            $ligne['date_gel'] ?? null,
        );
    }
}
