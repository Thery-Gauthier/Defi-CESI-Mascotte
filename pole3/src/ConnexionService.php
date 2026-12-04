<?php

declare(strict_types=1);

final class ConnexionService
{
    public function __construct(private Conteneur $c)
    {
    }

    public function etat(): string
    {
        return (string) ($this->lire()['etat'] ?? 'connecte');
    }

    public function echecForce(): bool
    {
        return !empty($this->lire()['simuler_echec']);
    }

    public function definirEchecForce(bool $actif): void
    {
        $etat = $this->lire();
        $etat['simuler_echec'] = $actif;
        $this->ecrire($etat);
    }

    public function derniereTransmission(): ?string
    {
        return $this->lire()['derniere_transmission'] ?? null;
    }

    public function marquerTransmission(string $horodatage): void
    {
        $etat = $this->lire();
        $etat['derniere_transmission'] = $horodatage;
        $this->ecrire($etat);
    }

    public function definir(string $nouvelEtat, bool $notifier = true): void
    {
        if (!in_array($nouvelEtat, ['connecte', 'degrade', 'deconnecte', 'synchronisation'], true)) {
            throw new InvalidArgumentException('État de connexion inconnu.');
        }
        $etat = $this->lire();
        $ancien = (string) $etat['etat'];
        if ($ancien === $nouvelEtat) {
            return;
        }
        $etat['etat'] = $nouvelEtat;
        $etat['change_le'] = maintenantUtc();
        $this->ecrire($etat);
        if (!$notifier) {
            return;
        }
        $gravite = $nouvelEtat === 'deconnecte' ? 'elevee' : 'faible';
        $description = $nouvelEtat === 'connecte'
            ? 'Liaison de démonstration rétablie. Les envois en attente peuvent être synchronisés.'
            : 'Liaison de démonstration interrompue. Les transmissions ne sont plus en temps réel.';
        $this->c->alertes()->traiterEvenement([
            'type' => 'communication',
            'source' => 'liaison-qg',
            'date_heure' => maintenantUtc(),
            'description' => $description,
            'gravite' => $gravite,
            'regle_id' => 'R-COM',
            'retour_normal' => $nouvelEtat === 'connecte',
            'simulation' => true,
            'donnees' => ['etat' => $nouvelEtat],
        ]);
    }

    public function sonder(): string
    {
        $config = $this->config();
        if (($config['mode'] ?? 'simulation') !== 'detection') {
            return $this->etat();
        }
        $hote = (string) ($config['hote_sonde'] ?? 'example.com');
        $errno = 0;
        $err = '';
        $socket = @fsockopen($hote, 443, $errno, $err, 2.0);
        if ($socket === false) {
            $this->definir('deconnecte');
        } else {
            fclose($socket);
            $this->definir('connecte');
        }

        return $this->etat();
    }

    /** @return array<string, mixed> */
    public function config(): array
    {
        $defaut = [
            'mode' => 'simulation',
            'hote_sonde' => 'example.com',
            'delai_confirmation_secondes' => 5,
            'commentaire' => 'Mode simulation par défaut. La détection réseau est optionnelle et ne contacte pas un centre de secours.',
        ];
        if (!is_file($this->c->stockage3()->chemin('config_connexion.json'))) {
            $this->c->stockage3()->ecrireObjet('config_connexion.json', $defaut);
        }

        return array_merge($defaut, $this->c->stockage3()->lireObjet('config_connexion.json'));
    }

    public function reinitialiser(): void
    {
        $this->ecrire([
            'etat' => 'connecte',
            'simuler_echec' => false,
            'derniere_transmission' => null,
            'change_le' => maintenantUtc(),
        ]);
    }

    /** @return array<string, mixed> */
    private function lire(): array
    {
        if (!is_file($this->c->stockage3()->chemin('connexion.json'))) {
            $this->reinitialiser();
        }

        return $this->c->stockage3()->lireObjet('connexion.json');
    }

    /** @param array<string, mixed> $etat */
    private function ecrire(array $etat): void
    {
        $this->c->stockage3()->ecrireObjet('connexion.json', $etat);
    }
}
