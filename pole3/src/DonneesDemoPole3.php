<?php

declare(strict_types=1);

/** Remet le module santé à zéro après les données d'expédition. Ne rappelle pas le reset du pôle 2. */
final class DonneesDemoPole3
{
    public function __construct(private Conteneur $c)
    {
    }

    public function reinitialiser(string $scenario): void
    {
        $this->c->alertes()->vider();
        $this->c->synchronisation()->vider();
        $this->c->connexion()->reinitialiser();
        $this->c->physiologie()->initialiserNormal();
        $this->c->teleassistance()->initialiser();
        $this->c->regles()->registre();
        if (is_file($this->c->stockage3()->chemin('scenarios.json'))) {
            $this->c->stockage3()->ecrireObjet('scenarios.json', ['journal' => []]);
        }
        if ($scenario === 'en_cours') {
            $this->c->pont()->importer();
        }
    }
}
