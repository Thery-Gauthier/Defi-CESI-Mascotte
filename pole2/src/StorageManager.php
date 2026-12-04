<?php

declare(strict_types=1);

/**
 * Lecture et écriture JSON centralisées.
 * Écriture sous verrou, via un fichier temporaire puis remplacement.
 * Un JSON illisible est copié en .bak et signalé, sans être interprété.
 */
final class StorageManager
{
    public function __construct(private string $dossier)
    {
        $this->dossier = rtrim($dossier, '/\\');
    }

    public function dossier(): string
    {
        return $this->dossier;
    }

    public function chemin(string $relatif): string
    {
        $relatif = ltrim(str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $relatif), DIRECTORY_SEPARATOR);

        return $this->dossier . DIRECTORY_SEPARATOR . $relatif;
    }

    /** @return array<string, mixed> */
    public function lireObjet(string $relatif, array $defaut = []): array
    {
        $enveloppe = $this->lireEnveloppe($relatif, $defaut === [] ? null : $defaut);
        unset($enveloppe['schema_version']);

        return $enveloppe;
    }

    /** @param array<string, mixed> $objet */
    public function ecrireObjet(string $relatif, array $objet): void
    {
        $objet['schema_version'] = Contrat::SCHEMA;
        $this->ecrireJson($relatif, $objet);
    }

    /** @return list<array<string, mixed>> */
    public function lireEnregistrements(string $relatif): array
    {
        if (!is_file($this->chemin($relatif))) {
            return [];
        }
        $enveloppe = $this->lireEnveloppe($relatif, null);
        $lignes = $enveloppe['enregistrements'] ?? [];

        return is_array($lignes) ? array_values($lignes) : [];
    }

    /** @param list<array<string, mixed>> $lignes */
    public function ecrireEnregistrements(string $relatif, array $lignes): void
    {
        $this->ecrireJson($relatif, [
            'schema_version' => Contrat::SCHEMA,
            'enregistrements' => array_values($lignes),
        ]);
    }

    /** @return array{nom: string, taille: int, modifie: string, schema_version: int|null, valide: bool, message: string} */
    public function decrireFichier(string $relatif): array
    {
        $chemin = $this->chemin($relatif);
        if (!is_file($chemin)) {
            return [
                'nom' => $relatif,
                'taille' => 0,
                'modifie' => '',
                'schema_version' => null,
                'valide' => false,
                'message' => 'absent',
            ];
        }
        $brut = file_get_contents($chemin);
        $valide = true;
        $message = 'ok';
        $schema = null;
        try {
            $donnees = json_decode($brut === false ? '' : $brut, true, 512, JSON_THROW_ON_ERROR);
            if (is_array($donnees) && !array_is_list($donnees)) {
                $schema = isset($donnees['schema_version']) ? (int) $donnees['schema_version'] : null;
            }
        } catch (JsonException $e) {
            $valide = false;
            $message = 'JSON illisible';
        }

        return [
            'nom' => $relatif,
            'taille' => (int) filesize($chemin),
            'modifie' => date('Y-m-d\TH:i:s', (int) filemtime($chemin)),
            'schema_version' => $schema,
            'valide' => $valide,
            'message' => $message,
        ];
    }

    /** @param array<string, mixed>|null $defautSiAbsent */
    private function lireEnveloppe(string $relatif, ?array $defautSiAbsent): array
    {
        $chemin = $this->chemin($relatif);
        if (!is_file($chemin)) {
            if ($defautSiAbsent === null) {
                return ['schema_version' => Contrat::SCHEMA, 'enregistrements' => []];
            }

            return $defautSiAbsent + ['schema_version' => Contrat::SCHEMA];
        }

        return $this->avecVerrou($chemin, function () use ($chemin, $relatif): array {
            $brut = file_get_contents($chemin);
            if ($brut === false) {
                throw new RuntimeException('Lecture impossible : ' . $relatif);
            }
            try {
                $donnees = json_decode($brut, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                $this->copierBak($chemin);
                throw new RuntimeException(
                    'Fichier JSON illisible (« ' . $relatif . ' »). Une copie .bak a été créée. L\'application n\'utilise pas ce contenu. '
                    . $e->getMessage()
                );
            }
            if (!is_array($donnees)) {
                $this->copierBak($chemin);
                throw new RuntimeException('Fichier JSON inattendu : ' . $relatif);
            }
            if (array_is_list($donnees)) {
                $this->copierBak($chemin);
                $donnees = ['schema_version' => Contrat::SCHEMA, 'enregistrements' => $donnees];
                $this->ecrireContenu($chemin, $donnees);
            }
            $version = (int) ($donnees['schema_version'] ?? 0);
            if ($version < Contrat::SCHEMA) {
                $this->copierBak($chemin);
                $donnees = $this->migrer($donnees, $version);
                $this->ecrireContenu($chemin, $donnees);
            }

            return $donnees;
        });
    }

    /** @param array<string, mixed> $donnees */
    private function ecrireJson(string $relatif, array $donnees): void
    {
        $chemin = $this->chemin($relatif);
        $dossier = dirname($chemin);
        if (!is_dir($dossier) && !mkdir($dossier, 0775, true) && !is_dir($dossier)) {
            throw new RuntimeException('Impossible de créer le dossier de données.');
        }
        $this->avecVerrou($chemin, function () use ($chemin, $donnees): void {
            $this->ecrireContenu($chemin, $donnees);
        });
    }

    /** @param array<string, mixed> $donnees */
    private function ecrireContenu(string $chemin, array $donnees): void
    {
        $json = json_encode($donnees, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $temporaire = $chemin . '.tmp.' . getmypid();
        if (file_put_contents($temporaire, $json, LOCK_EX) === false) {
            throw new RuntimeException('Écriture temporaire impossible.');
        }
        if (is_file($chemin)) {
            $ancien = $chemin . '.remplace';
            @unlink($ancien);
            if (!rename($chemin, $ancien)) {
                @unlink($temporaire);
                throw new RuntimeException('Remplacement du fichier impossible.');
            }
            if (!rename($temporaire, $chemin)) {
                rename($ancien, $chemin);
                throw new RuntimeException('Remplacement du fichier impossible.');
            }
            @unlink($ancien);

            return;
        }
        if (!rename($temporaire, $chemin)) {
            @unlink($temporaire);
            throw new RuntimeException('Enregistrement impossible.');
        }
    }

    private function migrer(array $donnees, int $version): array
    {
        // Migrations nommées : aucune transformation pour l'instant (v0 -> v1 = ajout du numéro).
        $donnees['schema_version'] = Contrat::SCHEMA;

        return $donnees;
    }

    private function copierBak(string $chemin): void
    {
        if (is_file($chemin)) {
            @copy($chemin, $chemin . '.' . date('Ymd-His') . '.bak');
        }
    }

    private function avecVerrou(string $chemin, callable $action): mixed
    {
        $dossier = dirname($chemin);
        if (!is_dir($dossier) && !mkdir($dossier, 0775, true) && !is_dir($dossier)) {
            throw new RuntimeException('Impossible de créer le dossier de données.');
        }
        $verrou = fopen($chemin . '.lock', 'c');
        if ($verrou === false) {
            throw new RuntimeException('Impossible de poser un verrou.');
        }
        try {
            if (!flock($verrou, LOCK_EX)) {
                throw new RuntimeException('Impossible de poser un verrou.');
            }

            return $action();
        } finally {
            flock($verrou, LOCK_UN);
            fclose($verrou);
        }
    }
}
