# Missions de l'expédition

1 ; CONTEXTE
Je développe le module "logique opérationnelle" (pôle 2) d'une application web de gestion d'expédition, dans un projet d'équipe en 3 pôles. Délai total : 12 h, donc je veux une version simple et fonctionnelle d'abord, extensible ensuite. Capteurs, robots, GPS et communications ne sont pas réellement connectés : tout est simulé et doit être présenté comme tel dans l'interface.
Techno : PHP 8 (sans framework, sans Composer), HTML/CSS simple, sauvegarde dans des fichiers JSON.

OBJECTIF DE CETTE PARTIE
Définir et gérer les données de l'expédition (mission), avec consultation de la mission en cours et des sorties précédentes.

STRUCTURE DE FICHIERS DEMANDÉE
/pole2/
  src/StatutExpedition.php   (enum PHP 8.1 des statuts)
  src/Expedition.php         (classe modèle)
  src/ExpeditionRepository.php (lecture/écriture JSON)
  src/ExpeditionService.php  (logique : création, transitions, requêtes)
  data/expeditions.json      (créé automatiquement)
  public/index.php           (mission en cours + liste de l'historique)
  public/creer.php           (formulaire de création)
  public/mission.php?id=...  (détail + changement de statut)
  public/api_expedition.php  (export JSON pour les autres pôles)
  public/style.css

TRAVAIL DEMANDÉ
1. Classe Expedition avec les propriétés :
   - id (identifiant unique, ex. "EXP-001", généré automatiquement)
   - nomMission (string)
   - destination (string)
   - dateDepart (format ISO 8601, ex. "2026-12-10T08:00:00")
   - dureePrevueHeures (float)
   - statut (StatutExpedition)
   - description (string)
2. Enum StatutExpedition (PHP 8.1) : PREPARATION="preparation", PRETE="prete", EN_COURS="en_cours", TERMINEE="terminee", INTERROMPUE="interrompue". Une seule définition, réutilisée partout.
3. Règles de transition : preparation -> prete -> en_cours -> terminee ; en_cours -> interrompue ; interrompue -> en_cours. Toute autre transition est refusée avec un message d'erreur clair.
4. ExpeditionService :
   - creer(...) avec validation (champs obligatoires, durée > 0, date valide, statut initial "preparation")
   - getMissionEnCours() : mission "en_cours", sinon la prochaine "prete" ou "preparation", sinon null
   - listerSortiesPrecedentes() : missions "terminee" ou "interrompue", de la plus récente à la plus ancienne
   - changerStatut($id, $nouveauStatut)
   - modifier($id, array $champs)
   - exporterPourAutresPoles($id) : tableau au format JSON partagé (ci-dessous)
5. ExpeditionRepository : lecture/écriture de data/expeditions.json avec file_put_contents + LOCK_EX, création automatique du fichier et du dossier s'ils n'existent pas, gestion d'un JSON corrompu (message d'erreur, pas de plantage).
6. Données de démonstration : 3 expéditions fictives (une terminée, une interrompue, une en préparation) insérées si le fichier est vide.
7. Pages web :
   - index.php : bloc "Mission en cours" + tableau des sorties précédentes + lien vers la création
   - creer.php : formulaire avec validation côté serveur, messages d'erreur, protection XSS (htmlspecialchars) et vérification des entrées
   - mission.php : détail d'une mission + boutons pour changer de statut (seules les transitions autorisées sont proposées)
   - Un bandeau visible "MODE SIMULATION : données non connectées à de vrais capteurs"
8. api_expedition.php : renvoie en JSON (header Content-Type: application/json) soit la mission en cours, soit une mission via ?id=..., avec code HTTP 404 si inconnue.

FORMAT JSON PARTAGÉ AVEC LES AUTRES PÔLES (contrat de données)
{
  "id": "EXP-001",
  "nom_mission": "...",
  "destination": "...",
  "date_depart": "2026-12-10T08:00:00",
  "duree_prevue_heures": 48,
  "statut": "preparation",
  "description": "...",
  "simulation": true
}
Conventions : champs en snake_case sans accents, dates en ISO 8601, durées en heures, statuts en minuscules sans accents. Ces noms doivent être centralisés dans un seul endroit du code (par exemple une méthode toArray() de Expedition) pour pouvoir les modifier facilement si les pôles 1 et 3 demandent un changement.

CONTRAINTES
- declare(strict_types=1) dans chaque fichier, typage des paramètres et retours.
- Code simple, lisible, commenté en français, découpé en classes et fonctions courtes.
- Séparer clairement : modèle / logique / sauvegarde / pages.
- Gestion des erreurs (fichier absent ou corrompu, id inconnu, valeur invalide).
- Fonctionne avec le serveur intégré de PHP : php -S localhost:8000 -t pole2/public

LIVRABLE
Le code complet de chaque fichier, la commande pour lancer le projet, et un court exemple de réponse JSON de api_expedition.php
