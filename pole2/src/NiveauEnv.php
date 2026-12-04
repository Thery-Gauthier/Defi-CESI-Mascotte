<?php

declare(strict_types=1);

enum NiveauEnv: string
{
    case NORMAL = 'normal';
    case ATTENTION = 'attention';
    case CRITIQUE = 'critique';

    public function libelle(): string
    {
        return match ($this) {
            self::NORMAL => 'Normal',
            self::ATTENTION => 'Attention',
            self::CRITIQUE => 'Critique',
        };
    }
}
