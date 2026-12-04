# Expédition et équipements

Module PHP 8.1+ sans framework et sans Composer. Il couvre la mission, les sorties, la checklist, les ressources, les équipements, les robots QrX16 et CH2019, et l'environnement. Les capteurs, le GPS, les robots et la météo sont simulés.

## Lancement

Application complète, avec le module santé :

```
php -S localhost:8000 router.php
```

Le cockpit est alors sur http://localhost:8000/ . Le module expédition reste utilisable seul :

```
php -S localhost:8000 -t pole2/public
```

## Arborescence

- `pole2/src` : modèles, services, stockage
- `pole2/public` : pages et API
- `pole2/data` : fichiers JSON
- `pole2/docs` : ce dossier
- `pole3` : santé, alertes, téléassistance

## Pages

Cockpit, missions, sorties, checklist, ressources, équipements, robots, environnement, scénarios, administration, ORION, documentation.

## Simulation

Chaque écran affiche un bandeau. Aucune valeur n'est une mesure réelle.
