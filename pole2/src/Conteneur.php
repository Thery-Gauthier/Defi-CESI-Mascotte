<?php

declare(strict_types=1);

/** Point d'accès unique aux services. Les constructeurs ne s'appellent pas entre eux. */
final class Conteneur
{
    private ?StorageManager $stockage2 = null;
    private ?StorageManager $stockage3 = null;

    /** @var array<string, object> */
    private array $services = [];

    public function __construct(
        public readonly string $racine,
        public readonly ?string $dossierDonnees2 = null,
        public readonly ?string $dossierDonnees3 = null,
    ) {
    }

    public function data2(): string
    {
        return $this->dossierDonnees2 ?? $this->racine . '/pole2/data';
    }

    public function data3(): string
    {
        return $this->dossierDonnees3 ?? $this->racine . '/pole3/data';
    }

    public function stockage2(): StorageManager
    {
        return $this->stockage2 ??= new StorageManager($this->data2());
    }

    public function stockage3(): StorageManager
    {
        return $this->stockage3 ??= new StorageManager($this->data3());
    }

    public function expeditions(): ExpeditionService
    {
        return $this->service(ExpeditionService::class);
    }

    public function sorties(): SortieService
    {
        return $this->service(SortieService::class);
    }

    public function checklist(): ChecklistService
    {
        return $this->service(ChecklistService::class);
    }

    public function ressources(): RessourceService
    {
        return $this->service(RessourceService::class);
    }

    public function equipements(): EquipementService
    {
        return $this->service(EquipementService::class);
    }

    public function robots(): RobotService
    {
        return $this->service(RobotService::class);
    }

    public function environnement(): EnvironnementService
    {
        return $this->service(EnvironnementService::class);
    }

    public function evenements(): EvenementService
    {
        return $this->service(EvenementService::class);
    }

    public function journal(): JournalSortie
    {
        return $this->service(JournalSortie::class);
    }

    public function demo(): DonneesDemo
    {
        return $this->service(DonneesDemo::class);
    }

    public function integrite(): IntegriteService
    {
        return $this->service(IntegriteService::class);
    }

    public function sauvegardes(): SauvegardeService
    {
        return $this->service(SauvegardeService::class);
    }

    public function orion(): OrionService
    {
        return $this->service(OrionService::class);
    }

    public function demoPole3(): DonneesDemoPole3
    {
        return $this->service(DonneesDemoPole3::class);
    }

    public function physiologie(): PhysiologieService
    {
        return $this->service(PhysiologieService::class);
    }

    public function autonomie(): AutonomieService
    {
        return $this->service(AutonomieService::class);
    }

    public function regles(): MoteurRegles
    {
        return $this->service(MoteurRegles::class);
    }

    public function alertes(): AlerteService
    {
        return $this->service(AlerteService::class);
    }

    public function teleassistance(): TeleassistanceService
    {
        return $this->service(TeleassistanceService::class);
    }

    public function connexion(): ConnexionService
    {
        return $this->service(ConnexionService::class);
    }

    public function synchronisation(): SynchronisationService
    {
        return $this->service(SynchronisationService::class);
    }

    public function scenarios(): ScenariosUrgence
    {
        return $this->service(ScenariosUrgence::class);
    }

    public function pont(): PontPole2
    {
        return $this->service(PontPole2::class);
    }

    private function service(string $classe): object
    {
        return $this->services[$classe] ??= new $classe($this);
    }
}
