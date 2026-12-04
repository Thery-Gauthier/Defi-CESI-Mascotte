<?php

declare(strict_types=1);

final class ElementChecklist
{
    public function __construct(
        public string $id,
        public string $nom,
        public CategorieChecklist $categorie,
        public bool $obligatoire,
        public bool $verifie = false,
        public ?string $note = null,
        public ?string $dateVerification = null,
    ) {
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'categorie' => $this->categorie->value,
            'obligatoire' => $this->obligatoire,
            'verifie' => $this->verifie,
            'note' => $this->note,
            'date_verification' => $this->dateVerification,
        ];
    }

    public static function fromArray(array $ligne): self
    {
        return new self(
            (string) $ligne['id'],
            (string) $ligne['nom'],
            CategorieChecklist::from((string) $ligne['categorie']),
            (bool) $ligne['obligatoire'],
            (bool) ($ligne['verifie'] ?? false),
            $ligne['note'] ?? null,
            $ligne['date_verification'] ?? null,
        );
    }
}
