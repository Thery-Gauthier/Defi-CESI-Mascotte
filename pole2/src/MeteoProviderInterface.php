<?php

declare(strict_types=1);

interface MeteoProviderInterface
{
    /** @throws MeteoIndisponibleException */
    public function lireMesures(): ReleveEnvironnement;
}
