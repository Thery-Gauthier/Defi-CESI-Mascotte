<?php

declare(strict_types=1);

/** Jeux de données fictifs, cohérents entre les modules. Tout est marqué simulation. */
final class DonneesDemo
{
    public function __construct(private Conteneur $c)
    {
    }

    /** @return list<string> */
    public function reinitialiser(string $scenario): array
    {
        if (!in_array($scenario, ['preparation', 'en_cours', 'historique'], true)) {
            throw new InvalidArgumentException('Scénario inconnu : ' . $scenario);
        }
        $this->vider();
        match ($scenario) {
            'preparation' => $this->scenarioPreparation(),
            'en_cours' => $this->scenarioEnCours(),
            'historique' => $this->scenarioHistorique(),
        };
        if (class_exists('DonneesDemoPole3')) {
            $this->c->demoPole3()->reinitialiser($scenario);
        }

        return $this->c->integrite()->verifierCoherence();
    }

    private function scenarioPreparation(): void
    {
        $this->c->environnement()->genererSerie(new DateTimeImmutable('now'), 16.0);
        $expedition = $this->creerExpedition('preparation');
        $sortie = $this->creerSortieDemo($expedition->id, 'Reconnaissance du camp (simulation)', 8);
        $this->cocherSauf($sortie->id, ['Réserve d\'eau suffisante', 'Radio testée', 'QrX16 vérifié']);
        $gps = $this->c->equipements()->trouverParNom($sortie->id, 'GPS de secours (simulé)');
        if ($gps !== null) {
            $this->c->equipements()->changerEtat($gps->id, EtatEquipement::A_VERIFIER->value, 'Contrôle ancien de démonstration.');
            $this->c->equipements()->antidaterControle($gps->id, (new DateTimeImmutable('now'))->modify('-30 hours')->format('Y-m-d\TH:i:s'));
        }
        foreach ($this->c->robots()->getRobots($sortie->id) as $robot) {
            $this->c->robots()->definirStatutDemo($robot->id, StatutRobot::EN_VEILLE->value);
        }
    }

    private function scenarioEnCours(): void
    {
        $this->c->environnement()->genererSerie(new DateTimeImmutable('now'), 45.0);
        $terminee = $this->creerExpedition('terminee', 'Raid court terminé (fictif)');
        $this->cloturerDemo($terminee->id, false, '-20 hours', '-16 hours');
        $interrompue = $this->creerExpedition('interrompue', 'Raid interrompu pour chaleur simulée');
        $this->cloturerDemo($interrompue->id, true, '-12 hours', '-10 hours');
        $courante = $this->creerExpedition('en_cours');
        $this->c->expeditions()->changerStatut($courante->id, StatutExpedition::PRETE->value);
        $sortie = $this->creerSortieDemo($courante->id, 'Raid de 4 jours — démonstration', 10);
        $this->ajusterRessourcesEnCours($sortie->id);
        $this->ajusterEquipementsEnCours($sortie->id);
        $this->cocherSauf($sortie->id, []);
        $this->c->sorties()->demarrerSortie($sortie->id);
        $this->c->sorties()->recalerDatesDemo(
            $sortie->id,
            (new DateTimeImmutable('now'))->modify('-2 hours')->format('Y-m-d\TH:i:s'),
            null
        );
        $this->marquerUnePartieDesEvenements();
    }

    private function scenarioHistorique(): void
    {
        $fin = (new DateTimeImmutable('now'))->modify('-3 days');
        $this->c->environnement()->genererSerie($fin, 18.0);
        $terminee = $this->creerExpedition('terminee', 'Mission terminée (archives fictives)');
        $this->cloturerDemo($terminee->id, false, '-5 days', '-4 days');
        $interrompue = $this->creerExpedition('interrompue', 'Mission interrompue (archives fictives)');
        $this->cloturerDemo($interrompue->id, true, '-8 days', '-7 days');
    }

    private function creerExpedition(string $profil, string $nom = 'Seul dans le Namib — démonstration'): Expedition
    {
        $depart = match ($profil) {
            'terminee' => '-6 days',
            'interrompue' => '-9 days',
            default => '-2 hours',
        };

        return $this->c->expeditions()->creer(
            $nom,
            'Désert du Namib (fictif)',
            (new DateTimeImmutable('now'))->modify($depart)->format('Y-m-d\TH:i:s'),
            $profil === 'en_cours' ? 96 : 48,
            'Données fictives de simulation. Aucun capteur réel n\'est connecté. Mission inspirée du sujet « Seul dans le Namib ».'
        );
    }

    private function creerSortieDemo(string $expeditionId, string $objectif, float $duree): Sortie
    {
        $debut = (new DateTimeImmutable('now'))->modify('+1 hour');

        return $this->c->sorties()->creerSortie(
            $expeditionId,
            $objectif,
            $debut->format('Y-m-d\TH:i:s'),
            $debut->modify('+' . (int) $duree . ' hours')->format('Y-m-d\TH:i:s'),
            $duree,
            [
                ['nom' => 'Camp de base (fictif)', 'latitude' => -24.7500, 'longitude' => 15.3000],
                ['nom' => 'Point rocheux fictif', 'latitude' => -24.7480, 'longitude' => 15.3050],
                ['nom' => 'Crête simulée', 'latitude' => -24.7440, 'longitude' => 15.3120],
                ['nom' => 'Balise fictive', 'latitude' => -24.7410, 'longitude' => 15.3180],
            ],
            ['nom' => 'Camp de base (fictif)', 'latitude' => -24.7500, 'longitude' => 15.3000],
            [
                ['titre' => 'Vérifier la radio', 'description' => 'Contrôle simulé avant le départ.', 'heure_prevue' => '08:00'],
                ['titre' => 'Relevé scientifique', 'description' => 'Protocole fictif.', 'heure_prevue' => '10:00'],
                ['titre' => 'Contrôle de l\'eau', 'description' => 'Lecture des réserves saisies.', 'heure_prevue' => '12:00'],
                ['titre' => 'Retour au camp', 'description' => 'Itinéraire simulé.', 'heure_prevue' => '16:00'],
            ],
        );
    }

    private function cloturerDemo(string $expeditionId, bool $interrompre, string $debut, string $fin): void
    {
        $this->c->expeditions()->changerStatut($expeditionId, StatutExpedition::PRETE->value);
        $sortie = $this->creerSortieDemo(
            $expeditionId,
            $interrompre ? 'Sortie interrompue (simulation)' : 'Sortie terminée (simulation)',
            6
        );
        if ($interrompre) {
            $this->cocherSauf($sortie->id, ['Radio testée']);
            $this->c->checklist()->modifierNote($sortie->id, $this->idElement($sortie->id, 'Radio testée'), 'Non vérifiée au départ forcé de démonstration.');
            $this->c->sorties()->demarrerSortieForce($sortie->id, 'Départ forcé de démonstration : radio non vérifiée.');
            $this->c->sorties()->interrompreSortie($sortie->id, 'Interruption simulée. Aucune situation réelle.');
            $this->c->expeditions()->changerStatut($expeditionId, StatutExpedition::INTERROMPUE->value);
        } else {
            $this->cocherSauf($sortie->id, []);
            $this->c->sorties()->demarrerSortie($sortie->id);
            $this->c->sorties()->terminerSortie($sortie->id);
            $this->c->expeditions()->changerStatut($expeditionId, StatutExpedition::TERMINEE->value);
        }
        $this->c->sorties()->recalerDatesDemo(
            $sortie->id,
            (new DateTimeImmutable('now'))->modify($debut)->format('Y-m-d\TH:i:s'),
            (new DateTimeImmutable('now'))->modify($fin)->format('Y-m-d\TH:i:s')
        );
    }

    private function ajusterRessourcesEnCours(string $sortieId): void
    {
        $eau = $this->c->ressources()->trouverParNom($sortieId, 'Eau potable');
        if ($eau !== null) {
            foreach ([4, 3, 2, 1] as $heures) {
                $quand = (new DateTimeImmutable('now'))->modify('-' . $heures . ' hours')->format('Y-m-d\TH:i:s');
                $this->c->ressources()->enregistrerConsommation($eau->id, 0.5, 'Consommation simulée', $quand, 'simulation');
            }
        }
        $this->poserQuantite($sortieId, 'Batterie radio', 45);
        $this->poserQuantite($sortieId, 'Batterie QrX16', 70);
        $this->poserQuantite($sortieId, 'Batterie CH2019', 20);
    }

    private function poserQuantite(string $sortieId, string $nom, float $quantite): void
    {
        $ressource = $this->c->ressources()->trouverParNom($sortieId, $nom);
        if ($ressource !== null && abs($ressource->quantiteActuelle - $quantite) > 0.01) {
            $this->c->ressources()->corrigerQuantite($ressource->id, $quantite, 'Ajustement du jeu de démonstration', null, 'simulation');
        }
    }

    private function ajusterEquipementsEnCours(string $sortieId): void
    {
        $gps = $this->c->equipements()->trouverParNom($sortieId, 'GPS de secours (simulé)');
        if ($gps !== null) {
            $this->c->equipements()->changerEtat($gps->id, EtatEquipement::A_VERIFIER->value, 'Dernier contrôle ancien (démonstration).');
            $this->c->equipements()->antidaterControle($gps->id, (new DateTimeImmutable('now'))->modify('-30 hours')->format('Y-m-d\TH:i:s'));
        }
        $lampe = $this->c->equipements()->trouverParNom($sortieId, 'Lampe de camp');
        if ($lampe !== null) {
            $this->c->equipements()->changerEtat($lampe->id, EtatEquipement::MAINTENANCE->value, 'Ampoule de rechange à poser (simulation).');
        }
        $chargeur = $this->c->equipements()->trouverParNom($sortieId, 'Chargeur USB');
        if ($chargeur !== null) {
            $this->c->equipements()->signalerDefaillance($chargeur->id, 'Connecteur simulé hors d\'usage. Équipement non critique.');
        }
    }

    /** @param list<string> $laisser */
    private function cocherSauf(string $sortieId, array $laisser): void
    {
        $checklist = $this->c->checklist()->getChecklist($sortieId);
        foreach ($checklist->elements as $element) {
            if ($element->obligatoire && !in_array($element->nom, $laisser, true)) {
                $this->c->checklist()->cocher($sortieId, $element->id, 'Vérifié pour la démonstration');
            }
        }
    }

    private function idElement(string $sortieId, string $nom): string
    {
        foreach ($this->c->checklist()->getChecklist($sortieId)->elements as $element) {
            if ($element->nom === $nom) {
                return $element->id;
            }
        }
        throw new RuntimeException('Élément de checklist introuvable : ' . $nom);
    }

    private function marquerUnePartieDesEvenements(): void
    {
        $evenements = $this->c->evenements()->tous();
        $limite = max(0, count($evenements) - 3);
        foreach (array_slice($evenements, 0, $limite) as $evenement) {
            $this->c->evenements()->marquerCommeTraite((string) $evenement['id']);
        }
    }

    private function vider(): void
    {
        $racine = $this->c->stockage2()->dossier();
        if (!is_dir($racine)) {
            mkdir($racine, 0775, true);
        }
        $iterateur = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($racine, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterateur as $fichier) {
            $chemin = $fichier->getPathname();
            if (str_contains($chemin, DIRECTORY_SEPARATOR . 'sauvegardes' . DIRECTORY_SEPARATOR)) {
                continue;
            }
            if (basename($chemin) === 'config_admin.json') {
                continue;
            }
            if ($fichier->isFile() && (str_ends_with($chemin, '.json') || str_ends_with($chemin, '.lock'))) {
                @unlink($chemin);
            }
        }
    }
}
