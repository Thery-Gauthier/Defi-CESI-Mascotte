<?php

declare(strict_types=1);

interface ChecklistProviderInterface
{
    /** @return array{valides: bool, manquants: list<array<string, mixed>>} */
    public function controlesObligatoiresValides(string $sortieId): array;
}
