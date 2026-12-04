# Progression

## 1. Documents analysés

- `NI2018.pdf` : assistance d'un explorateur seul dans le Namib. Cockpit, checklist, robot mulet QrX16, robot capteur CH2019, environnement, physiologie, alertes et téléassistance vers un centre de contrôle. Tout est simulé.
- `prompt/orion-gemini.md`
- Huit prompts du dossier expédition et équipements.
- Neuf prompts du dossier santé, sécurité et téléassistance. Les cadrages 01 et 03 se recouvrent. Le suivi physiologique du prompt 02 est repris au début du prompt 04, qui ajoute le moteur de règles. Chaque sujet n'est implémenté qu'une fois.

Les prompts d'origine et le PDF n'ont pas été modifiés.

## 2. Prompts et ordre

1. Fondations PHP, stockage JSON, contrat.
2. Missions, sorties, checklist.
3. Ressources, équipements, robots, environnement.
4. Sauvegarde, données de démonstration, documentation.
5. Santé, règles, alertes, téléassistance.
6. Vue du centre de contrôle et mode hors connexion.
7. Six scénarios d'urgence.
8. ORION, côté serveur.
9. Interface temporaire et liaison des modules.

## 3. Fonctionnalités terminées

- Expédition, sorties, checklist, ressources, équipements, robots simulés, météo simulée, événements, sauvegarde, import, export, intégrité.
- Physiologie simulée, registre de règles, fonction centrale d'alertes, téléassistance, file hors connexion, vue QG, six scénarios.
- ORION lit les données de l'application et appelle Gemini sans exposer la clé. Sans clé, l'écran explique comment renseigner `.env`.
- Interface temporaire commune, logique séparée des pages.

## 4. En cours

Refonte de l'interface de pilotage, branchée sur les services existants. Le style reste provisoire : le graphiste remplacera l'habillage sans réécrire les services.

## 5. Restant

- Habillage définitif par le graphiste.
- Graphiques d'historique (santé, météo, ressources) : les historiques existent en pages, pas encore en courbes.
- Pause d'une mission : le service de mission change le statut par transitions autorisées, il n'ajoute pas une pause hors de ces transitions.
- Vent : direction et pression absentes du relevé simulé, donc non affichées.
- Renseigner `GEMINI_API_KEY` pour un appel réel. Le modèle se change dans `.env` si le nom configuré n'est pas disponible.
- Brancher de vrais capteurs, robots ou une météo externe. Les interfaces existent. Le fournisseur météo externe est désactivé par défaut et ne contient pas de clé.

## 6. Tests

- `php bin/tests_pole2.php` : 30 réussites.
- `php bin/tests_pole3.php` : 21 réussites.
- Les six scénarios d'urgence ont répondu conforme à leur fiche.
- `php bin/generer_docs.php --figer-contrat` puis `php bin/verifier_contrat.php` : OK.
- Navigateur : cockpit, centre d'alertes avec changement de statut, ORION. Sans clé, ORION indique de renseigner `.env` et n'affiche aucune clé.

## 7. Problèmes rencontrés

- Sous PowerShell, `php -r` avec des variables PHP est mal interprété. Les essais sont des fichiers.
- Une panne robot ne doit pas aussi émettre une panne équipement. Le signalement équipement est conservé, la notification d'événement est coupée.
- Une batterie liée n'émet qu'un événement : robot, sinon équipement, sinon ressource.
- La première lecture météo normale ne doit pas émettre un retour à la normale.
- L'import d'archive a été ajouté sur la page d'administration, avec confirmation et sauvegarde préalable.

## 8. Décisions

- PHP 8 sans framework, comme demandé par les prompts. Lancement unifié : `php -S localhost:8000 router.php`. Le lancement limité à `pole2/public` reste possible.
- La gravité `attention` du module expédition devient `moyenne` dans les alertes. `critique` reste `critique`.
- La détection CH2019 est de type environnement, source `CH2019`, gravité Critique, quelle que soit la gravité saisie pour l'observation.
- Une panne d'équipement qui n'est pas un robot utilise le type `urgence` et la règle R-P2-03, parce que le format commun n'a pas de type équipement.
- Le retour à la normale propose la résolution. La résolution automatique est désactivée dans `config_alertes.json`.
- La confirmation de présence est locale. Une coupure avec le QG ne l'empêche pas et ne crée pas, à elle seule, une absence de réponse.
- La distance à l'itinéraire est la distance au point le plus proche, en mètres. Ce n'est pas une projection sur chaque segment.
- Le mot de passe d'administration est un verrou de démonstration.
- Les seuils physiologiques proposés ne sont pas un avis médical.

## 9. Limites

- Aucune mesure réelle n'est produite.
- Sans clé Gemini, ORION répond par un message d'erreur explicite.
- Le QG n'affiche que les alertes dont l'accusé simulé a été reçu.
- L'archive exportée peut contenir les fichiers de données de démonstration. Elle ne contient pas la clé Gemini, lue seulement depuis `.env`.

## 10. Prochaine étape

Ouvrir http://localhost:8000/ après `php -S localhost:8000 router.php`, parcourir le cockpit, une sortie, la santé, les alertes, le QG et ORION. Déposer ensuite la clé dans `.env` si un échange avec Gemini est souhaité.
