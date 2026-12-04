<?php

declare(strict_types=1);

final class SynchronisationService
{
    private const TAILLE_MAX = 200;

    public function __construct(private Conteneur $c)
    {
    }

    /** @param array<string, mixed> $alerte */
    public function publier(array $alerte): void
    {
        $survenue = (string) ($alerte['horodatage_survenue'] ?? maintenantUtc());
        if ($this->c->connexion()->etat() !== 'connecte') {
            $this->enfiler($alerte, $survenue, 'en_attente_envoi');
            $this->marquerAlerte($alerte['id'], 'en_attente_envoi');

            return;
        }
        $this->envoyer($alerte, $survenue);
    }

    /** @return array{envoyes: int, echecs: int, restants: int} */
    public function synchroniser(): array
    {
        if ($this->c->connexion()->etat() === 'deconnecte') {
            return ['envoyes' => 0, 'echecs' => 0, 'restants' => count($this->enAttente())];
        }
        $this->c->connexion()->definir('synchronisation', false);
        $file = $this->file();
        usort($file, static function (array $a, array $b): int {
            $cmp = strcmp((string) $a['horodatage_survenue'], (string) $b['horodatage_survenue']);

            return $cmp !== 0 ? $cmp : strcmp((string) $a['id'], (string) $b['id']);
        });
        $envoyes = 0;
        $echecs = 0;
        foreach ($file as $index => $element) {
            if (($element['etat_transmission'] ?? '') === 'synchronise_simulation') {
                continue;
            }
            $file[$index]['etat_transmission'] = 'envoi_en_cours';
            $file[$index]['tentatives'] = (int) ($element['tentatives'] ?? 0) + 1;
            $file[$index]['derniere_tentative'] = maintenantUtc();
            if ($this->c->connexion()->echecForce() && $file[$index]['tentatives'] < 3) {
                $file[$index]['etat_transmission'] = 'echec';
                $echecs++;
                $this->marquerAlerte((string) $element['element_id'], 'echec');
                continue;
            }
            $this->integrerQg($element['charge'], (string) $element['horodatage_survenue'], (string) $element['horodatage_mise_en_file']);
            $file[$index]['etat_transmission'] = 'synchronise_simulation';
            $file[$index]['horodatage_sync'] = maintenantUtc();
            $this->marquerAlerte((string) $element['element_id'], 'synchronise_simulation');
            $envoyes++;
        }
        $this->ecrireFile($file);
        $this->c->connexion()->definir('connecte', false);
        if ($envoyes > 0) {
            $this->c->connexion()->marquerTransmission(maintenantUtc());
        }

        return ['envoyes' => $envoyes, 'echecs' => $echecs, 'restants' => count($this->enAttente())];
    }

    /** @return list<array<string, mixed>> */
    public function enAttente(): array
    {
        return array_values(array_filter(
            $this->file(),
            static fn (array $e): bool => ($e['etat_transmission'] ?? '') !== 'synchronise_simulation'
        ));
    }

    /** @return array<string, mixed> */
    public function vueQg(): array
    {
        if (!is_file($this->c->stockage3()->chemin('qg_recu.json'))) {
            return ['alertes' => [], 'chronologie' => [], 'instantane' => null];
        }

        return array_merge(
            ['alertes' => [], 'chronologie' => [], 'instantane' => null],
            $this->c->stockage3()->lireObjet('qg_recu.json')
        );
    }

    public function vider(): void
    {
        $this->c->stockage3()->ecrireObjet('file_sync.json', ['elements' => []]);
        $this->c->stockage3()->ecrireObjet('qg_recu.json', ['alertes' => [], 'chronologie' => [], 'instantane' => null]);
    }

    /** @param array<string, mixed> $alerte */
    private function envoyer(array $alerte, string $survenue): void
    {
        $element = $this->enfiler($alerte, $survenue, 'envoi_en_cours');
        if ($element === null) {
            return;
        }
        if ($this->c->connexion()->echecForce()) {
            $this->majElement($element['id'], ['etat_transmission' => 'echec', 'tentatives' => 1, 'derniere_tentative' => maintenantUtc()]);
            $this->marquerAlerte($alerte['id'], 'echec');

            return;
        }
        $this->integrerQg($alerte, $survenue, maintenantUtc());
        $sync = maintenantUtc();
        $this->majElement($element['id'], [
            'etat_transmission' => 'synchronise_simulation',
            'horodatage_sync' => $sync,
            'tentatives' => 1,
            'derniere_tentative' => $sync,
        ]);
        $this->marquerAlerte($alerte['id'], 'synchronise_simulation');
        $this->c->connexion()->marquerTransmission($sync);
    }

    /** @param array<string, mixed> $alerte */
    private function enfiler(array $alerte, string $survenue, string $etatTransmission): ?array
    {
        $file = $this->file();
        foreach ($file as $index => $element) {
            if (($element['element_id'] ?? '') !== $alerte['id']) {
                continue;
            }
            $file[$index]['charge'] = $alerte;
            $file[$index]['etat_transmission'] = $etatTransmission;
            $file[$index]['horodatage_survenue'] = $survenue;
            $this->ecrireFile($file);

            return $file[$index];
        }
        $nonSync = count($this->enAttente());
        if ($nonSync >= self::TAILLE_MAX) {
            return null;
        }
        $ids = array_map(static fn (array $e): string => (string) $e['id'], $file);
        $element = [
            'id' => identifiantSuivant('FILE', $ids),
            'element_id' => $alerte['id'],
            'type_element' => 'alerte',
            'charge' => $alerte,
            'horodatage_survenue' => $survenue,
            'horodatage_mise_en_file' => maintenantUtc(),
            'horodatage_sync' => null,
            'tentatives' => 0,
            'etat_transmission' => $etatTransmission,
            'derniere_tentative' => null,
            'simulation' => true,
        ];
        $file[] = $element;
        $this->ecrireFile($file);

        return $element;
    }

    /** @param array<string, mixed> $charge */
    private function integrerQg(array $charge, string $survenue, string $miseEnFile): void
    {
        $qg = $this->vueQg();
        $fusionnee = $charge;
        foreach ($qg['alertes'] as $index => $existante) {
            if ($existante['id'] !== $charge['id']) {
                continue;
            }
            $fusionnee = $this->fusionner($existante, $charge);
            $qg['alertes'][$index] = $fusionnee;
            $this->ajouterChronologie($qg, $fusionnee, $survenue, $miseEnFile);
            $qg['instantane'] = $this->c->teleassistance()->dernieresInformations();
            $this->c->stockage3()->ecrireObjet('qg_recu.json', $qg);

            return;
        }
        $qg['alertes'][] = $fusionnee;
        $this->ajouterChronologie($qg, $fusionnee, $survenue, $miseEnFile);
        $qg['instantane'] = $this->c->teleassistance()->dernieresInformations();
        $this->c->stockage3()->ecrireObjet('qg_recu.json', $qg);
    }

    /** @param array<string, mixed> $locale @param array<string, mixed> $recue */
    private function fusionner(array $locale, array $recue): array
    {
        $rangLocal = ReferentielPole3::STATUTS[$locale['statut']] ?? 0;
        $rangRecu = ReferentielPole3::STATUTS[$recue['statut']] ?? 0;
        $base = $rangRecu >= $rangLocal ? $recue : $locale;
        $base['notes'] = $this->unionParCle($locale['notes'] ?? [], $recue['notes'] ?? [], 'texte');
        $base['historique'] = $this->unionParCle($locale['historique'] ?? [], $recue['historique'] ?? [], 'vers');

        return $base;
    }

    /** @param list<array<string, mixed>> $gauche @param list<array<string, mixed>> $droite @return list<array<string, mixed>> */
    private function unionParCle(array $gauche, array $droite, string $champ): array
    {
        $uniques = [];
        foreach (array_merge($gauche, $droite) as $entree) {
            $cle = (string) ($entree['horodatage'] ?? '') . '|' . (string) ($entree[$champ] ?? '') . '|' . (string) ($entree['de'] ?? '');
            $uniques[$cle] = $entree;
        }

        return array_values($uniques);
    }

    /** @param array<string, mixed> $qg @param array<string, mixed> $alerte */
    private function ajouterChronologie(array &$qg, array $alerte, string $survenue, string $miseEnFile): void
    {
        $id = 'CHR-' . $alerte['id'] . '-' . substr(sha1($survenue . $alerte['statut'] . $alerte['occurrences']), 0, 8);
        foreach ($qg['chronologie'] as $entree) {
            if (($entree['id'] ?? '') === $id) {
                return;
            }
        }
        $retard = $miseEnFile > $survenue;
        $qg['chronologie'][] = [
            'id' => $id,
            'alerte_id' => $alerte['id'],
            'horodatage_survenue' => $survenue,
            'horodatage_reception' => maintenantUtc(),
            'type' => $alerte['type'],
            'source' => $alerte['source'],
            'description' => $alerte['titre'],
            'gravite' => $alerte['gravite'],
            'statut' => $alerte['statut'],
            'recu_avec_retard' => $retard,
            'simulation' => true,
        ];
        usort($qg['chronologie'], static fn (array $a, array $b): int => strcmp((string) $b['horodatage_survenue'], (string) $a['horodatage_survenue']));
    }

    private function marquerAlerte(string $id, string $etatTransmission): void
    {
        try {
            $alerte = $this->c->alertes()->trouver($id);
        } catch (InvalidArgumentException) {
            return;
        }
        $alerte['etat_transmission'] = $etatTransmission;
        $this->c->alertes()->remplacerAlerte($alerte);
    }

    /** @param array<string, mixed> $champs */
    private function majElement(string $id, array $champs): void
    {
        $file = $this->file();
        foreach ($file as $index => $element) {
            if ($element['id'] === $id) {
                $file[$index] = array_merge($element, $champs);
            }
        }
        $this->ecrireFile($file);
    }

    /** @return list<array<string, mixed>> */
    private function file(): array
    {
        if (!is_file($this->c->stockage3()->chemin('file_sync.json'))) {
            return [];
        }

        return array_values($this->c->stockage3()->lireObjet('file_sync.json')['elements'] ?? []);
    }

    /** @param list<array<string, mixed>> $elements */
    private function ecrireFile(array $elements): void
    {
        $this->c->stockage3()->ecrireObjet('file_sync.json', ['elements' => array_values($elements)]);
    }
}
