# Défi CESI — Mascotte

## Objectif

Donner à un explorateur seul dans le désert du Namib un cockpit qu’il peut utiliser pendant le raid.

Le sujet vient du document `NI2018.pdf` : une personne part sans équipe, avec un robot mulet (QrX16), un robot capteur (CH2019), et un centre de contrôle loin du terrain. L’application réunit ce dont il a besoin avant de partir et pendant la marche : la mission, l’itinéraire, la carte, le cap, le matériel, l’eau, les capteurs, la santé, les alertes et le lien avec le centre.

ORION est la mascotte du projet et l’assistant de ce cockpit. On lui parle dans un chat. Il s’appuie uniquement sur les données déjà enregistrées par l’application. Il ne contacte pas les secours à la place de l’explorateur et il ne pose pas de diagnostic médical.

Le seul geste que l’explorateur a à organiser lui-même, c’est le lancement des missions et des raids. Une fois la sortie commencée, la météo, les capteurs, la physiologie et les robots évoluent dans l’application.

## Ce que l’on peut faire

- Suivre le raid depuis l’accueil : lieu, étapes, robots et météo.
- Lire la carte satellite : position, tracé, noms et robots. La boussole s’ouvre depuis le bouton Cap.
- Consulter les alertes, la santé, la téléassistance et ce qui a été transmis au centre de contrôle.
- Préparer une mission : checklist, eau, nourriture, énergie et matériel.
- Discuter avec ORION en glissant l’écran vers le bas, depuis n’importe quelle page.
- Découvrir l’application au premier lancement : trois écrans de présentation, puis un tutoriel qui désigne chaque bouton.

## Lancement

PHP 8.1 ou plus récent. Aucun Composer, aucun framework.

```text
php -S localhost:8000 router.php
```

Le cockpit est alors sur http://localhost:8000/ .

Pour qu’ORION réponde, copier `.env.example` vers `.env` et y placer `GEMINI_API_KEY`. Ce fichier n’est pas versionné : la clé reste sur la machine qui lance le serveur.

## Organisation

- `pole2` : missions, sorties, carte, robots, météo, ORION.
- `pole3` : santé, règles d’alerte, téléassistance, centre de contrôle.
- `prompt` : cahier des charges d’origine, laissé tel quel.
- `references` : maquettes utilisées pour l’interface.
- `NI2018.pdf` : le sujet du défi.

Les pages affichent les données de la sortie en cours. Au premier démarrage, si aucune mission n’est encore enregistrée, l’application prépare le raid de démonstration dans le Namib.
