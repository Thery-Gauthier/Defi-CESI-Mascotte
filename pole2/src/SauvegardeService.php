<?php

declare(strict_types=1);

final class SauvegardeService
{
    public function __construct(private Conteneur $c)
    {
    }

    /** @return array{chemin: string, format: string} */
    public function exporter(): array
    {
        $dossier = $this->c->stockage2()->dossier();
        $horodatage = date('Ymd-His');
        $fichiers = $this->fichiersDonnees();
        $manifeste = [
            'date' => maintenantLocal(),
            'schema_version' => Contrat::SCHEMA,
            'version_contrat' => Contrat::VERSION,
            'fichiers' => [],
        ];
        if (class_exists(ZipArchive::class)) {
            $chemin = $dossier . DIRECTORY_SEPARATOR . 'sauvegardes' . DIRECTORY_SEPARATOR . 'export-' . $horodatage . '.zip';
            $this->preparerDossierSauvegardes();
            $zip = new ZipArchive();
            if ($zip->open($chemin, ZipArchive::CREATE) !== true) {
                throw new RuntimeException('Export ZIP impossible.');
            }
            foreach ($fichiers as $relatif) {
                $absolu = $this->c->stockage2()->chemin($relatif);
                $zip->addFile($absolu, $relatif);
                $manifeste['fichiers'][] = ['nom' => $relatif, 'taille' => filesize($absolu)];
            }
            $zip->addFromString('manifeste.json', json_encode($manifeste, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            $zip->close();

            return ['chemin' => $chemin, 'format' => 'zip'];
        }
        $agregat = ['manifeste' => $manifeste, 'fichiers' => []];
        foreach ($fichiers as $relatif) {
            $brut = file_get_contents($this->c->stockage2()->chemin($relatif));
            $agregat['fichiers'][$relatif] = $brut === false ? null : $brut;
            $manifeste['fichiers'][] = ['nom' => $relatif, 'taille' => strlen((string) $brut)];
        }
        $agregat['manifeste'] = $manifeste;
        $chemin = $dossier . DIRECTORY_SEPARATOR . 'sauvegardes' . DIRECTORY_SEPARATOR . 'export-' . $horodatage . '.json';
        $this->preparerDossierSauvegardes();
        file_put_contents($chemin, json_encode($agregat, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        return ['chemin' => $chemin, 'format' => 'json'];
    }

    public function importer(string $chemin): void
    {
        if (!is_file($chemin)) {
            throw new InvalidArgumentException('Archive introuvable.');
        }
        $this->creerSauvegarde('avant-import');
        if (str_ends_with(strtolower($chemin), '.zip')) {
            if (!class_exists(ZipArchive::class)) {
                throw new RuntimeException('Extension ZIP absente : import impossible.');
            }
            $zip = new ZipArchive();
            if ($zip->open($chemin) !== true) {
                throw new RuntimeException('Archive ZIP illisible.');
            }
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $nom = $zip->getNameIndex($i);
                if ($nom === false || $nom === 'manifeste.json' || str_contains($nom, '..')) {
                    continue;
                }
                $contenu = $zip->getFromIndex($i);
                if ($contenu === false) {
                    continue;
                }
                $this->ecrireImporte($nom, $contenu);
            }
            $zip->close();

            return;
        }
        $json = json_decode((string) file_get_contents($chemin), true);
        if (!is_array($json) || !isset($json['fichiers']) || !is_array($json['fichiers'])) {
            throw new InvalidArgumentException('Fichier d\'import invalide.');
        }
        foreach ($json['fichiers'] as $nom => $contenu) {
            if (!is_string($nom) || !is_string($contenu) || str_contains($nom, '..')) {
                throw new InvalidArgumentException('Entrée d\'import refusée.');
            }
            $this->ecrireImporte($nom, $contenu);
        }
    }

    public function creerSauvegarde(string $prefixe = 'manuelle'): string
    {
        $this->preparerDossierSauvegardes();
        $export = $this->exporterVersNom($prefixe);
        $this->appliquerRetention();

        return $export;
    }

    public function restaurer(string $nomFichier): void
    {
        $chemin = $this->c->stockage2()->chemin('sauvegardes/' . basename($nomFichier));
        if (!is_file($chemin)) {
            throw new InvalidArgumentException('Sauvegarde introuvable.');
        }
        $this->creerSauvegarde('avant-restauration');
        $this->importerSansSauver($chemin);
    }

    /** @return list<string> */
    public function lister(): array
    {
        $dossier = $this->c->stockage2()->chemin('sauvegardes');
        if (!is_dir($dossier)) {
            return [];
        }
        $fichiers = glob($dossier . DIRECTORY_SEPARATOR . '*') ?: [];
        $noms = array_map('basename', array_filter($fichiers, 'is_file'));
        rsort($noms);

        return $noms;
    }

    /** @return list<array<string, mixed>> */
    public function etatFichiers(): array
    {
        $etat = [];
        foreach ($this->fichiersDonnees() as $relatif) {
            $etat[] = $this->c->stockage2()->decrireFichier($relatif);
        }

        return $etat;
    }

    private function exporterVersNom(string $prefixe): string
    {
        $resultat = $this->exporter();
        $extension = $resultat['format'] === 'zip' ? 'zip' : 'json';
        $cible = $this->c->stockage2()->chemin('sauvegardes/' . $prefixe . '-' . date('Ymd-His') . '.' . $extension);
        if ($resultat['chemin'] !== $cible) {
            rename($resultat['chemin'], $cible);
        }

        return $cible;
    }

    private function importerSansSauver(string $chemin): void
    {
        if (str_ends_with(strtolower($chemin), '.zip') && class_exists(ZipArchive::class)) {
            $zip = new ZipArchive();
            $zip->open($chemin);
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $nom = $zip->getNameIndex($i);
                if ($nom === false || $nom === 'manifeste.json' || str_contains($nom, '..')) {
                    continue;
                }
                $contenu = $zip->getFromIndex($i);
                if ($contenu !== false) {
                    $this->ecrireImporte($nom, $contenu);
                }
            }
            $zip->close();

            return;
        }
        $this->importer($chemin);
    }

    private function ecrireImporte(string $relatif, string $contenu): void
    {
        json_decode($contenu, true, 512, JSON_THROW_ON_ERROR);
        $chemin = $this->c->stockage2()->chemin($relatif);
        $dossier = dirname($chemin);
        if (!is_dir($dossier)) {
            mkdir($dossier, 0775, true);
        }
        file_put_contents($chemin, $contenu, LOCK_EX);
    }

    private function appliquerRetention(): void
    {
        $config = $this->configAdmin();
        $retention = (int) ($config['retention_sauvegardes'] ?? 10);
        $liste = $this->lister();
        if (count($liste) <= $retention) {
            return;
        }
        foreach (array_slice($liste, $retention) as $nom) {
            @unlink($this->c->stockage2()->chemin('sauvegardes/' . $nom));
        }
    }

    /** @return list<string> */
    private function fichiersDonnees(): array
    {
        $racine = $this->c->stockage2()->dossier();
        $liste = [];
        $iterateur = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($racine, FilesystemIterator::SKIP_DOTS));
        foreach ($iterateur as $fichier) {
            if (!$fichier->isFile()) {
                continue;
            }
            $chemin = $fichier->getPathname();
            if (!str_ends_with($chemin, '.json')) {
                continue;
            }
            if (str_contains($chemin, DIRECTORY_SEPARATOR . 'sauvegardes' . DIRECTORY_SEPARATOR)) {
                continue;
            }
            if (str_ends_with($chemin, '.bak')) {
                continue;
            }
            $relatif = ltrim(str_replace($racine, '', $chemin), '\\/');
            $relatif = str_replace('\\', '/', $relatif);
            if ($relatif === 'config_admin.json') {
                continue;
            }
            $liste[] = $relatif;
        }
        sort($liste);

        return $liste;
    }

    /** @return array<string, mixed> */
    public function configAdmin(): array
    {
        $chemin = $this->c->stockage2()->chemin('config_admin.json');
        if (!is_file($chemin)) {
            $exemple = $this->c->stockage2()->chemin('config_admin.exemple.json');
            if (is_file($exemple)) {
                copy($exemple, $chemin);
            } else {
                $this->c->stockage2()->ecrireObjet('config_admin.json', [
                    'mot_de_passe' => 'namib-demo',
                    'retention_sauvegardes' => 10,
                ]);
            }
        }
        $config = $this->c->stockage2()->lireObjet('config_admin.json');
        if (!isset($config['mot_de_passe'])) {
            $config['mot_de_passe'] = 'namib-demo';
        }
        if (!isset($config['retention_sauvegardes'])) {
            $config['retention_sauvegardes'] = 10;
        }

        return $config;
    }

    private function preparerDossierSauvegardes(): void
    {
        $dossier = $this->c->stockage2()->chemin('sauvegardes');
        if (!is_dir($dossier)) {
            mkdir($dossier, 0775, true);
        }
    }
}
