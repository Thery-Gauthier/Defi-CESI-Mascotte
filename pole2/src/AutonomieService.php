<?php

declare(strict_types=1);

/** Fait évoluer capteurs, météo et robots sans action de l'utilisateur. */
final class AutonomieService
{
    public function __construct(private Conteneur $c)
    {
    }

    public function battre(): void
    {
        $chemin = $this->c->data2() . '/autonomie.json';
        $etat = is_file($chemin) ? json_decode((string) file_get_contents($chemin), true) : [];
        $dernier = is_array($etat) ? strtotime((string) ($etat['horodatage'] ?? '')) : false;
        if ($dernier !== false && time() - $dernier < 45) {
            return;
        }
        file_put_contents($chemin, json_encode(['horodatage' => date(DATE_ATOM)], JSON_UNESCAPED_UNICODE));

        try {
            $this->c->environnement()->actualiser();
        } catch (Throwable) {
        }
        try {
            $mission = $this->c->expeditions()->getMissionEnCours();
            $sortie = $mission ? $this->c->sorties()->sortieEnCours($mission->id) : $this->c->sorties()->sortieEnCours();
            if ($sortie !== null && $sortie->statut->value === 'en_cours') {
                $this->c->robots()->evoluerAutonome($sortie);
            }
        } catch (Throwable) {
        }
        try {
            $this->c->physiologie()->evoluer();
        } catch (Throwable) {
        }
    }
}
