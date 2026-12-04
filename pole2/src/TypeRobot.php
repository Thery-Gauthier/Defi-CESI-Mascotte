<?php

declare(strict_types=1);

enum TypeRobot: string
{
    case QRX16 = 'qrx16';
    case CH2019 = 'ch2019';

    public function libelle(): string
    {
        return match ($this) {
            self::QRX16 => 'QrX16',
            self::CH2019 => 'CH2019',
        };
    }
}
