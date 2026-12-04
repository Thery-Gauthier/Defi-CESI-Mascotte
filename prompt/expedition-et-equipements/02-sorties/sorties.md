# Planification des sorties

2 ; CONTEXTE
Je continue le module "logique opérationnelle" (pôle 2) d'une application web PHP 8 de gestion d'expédition (sans framework, sans Composer, sauvegarde en fichiers JSON). La partie 1 existe déjà : classe Expedition, enum StatutExpedition, ExpeditionRepository, ExpeditionService, pages dans /pole2/public. Délai total de 12 h : version simple et fonctionnelle d'abord. GPS, cartographie et capteurs ne sont pas réellement connectés : tout doit être présenté comme une SIMULATION.
Reste cohérent avec le style, la structure et les conventions de la partie 1 (declare(strict_types=1), commentaires en français, snake_case sans accents dans les JSON partagés, dates ISO 8601, durées en heures).

OBJECTIF DE CETTE PARTIE
Planifier les sorties d'une expédition : préparer une sortie, afficher ses étapes et son avancement, la démarrer sous condition, la terminer ou l'interrompre, et conserver un historique.

TRAVAIL DEMANDÉ
1. Enum StatutSortie : PLANIFIEE="planifiee", EN_COURS="en_cours", TERMINEE="terminee", INTERROMPUE="interrompue".
   Transitions : planifiee -> en_cours ; en_cours -> terminee ; en_cours -> interrompue. Toute autre transition est refusée avec un message clair.

2. Classe Sortie avec :
   - id (ex. "SRT-001", généré), expedition_id (lien vers l'expédition)
   - objectif (string)
   - date_debut_prevue et date_fin_prevue (ISO 8601) ou periode
   - duree_estimee_heures (float)
   - itineraire : liste ordonnée de points {ordre, nom, latitude, longitude, simulation: true}
   - point_retour : {nom, latitude, longitude, simulation: true}
   - etapes : liste de {id, titre, description, heure_prevue, etat} où etat vaut "a_faire", "en_cours", "terminee" ou "ignoree"
   - statut (StatutSortie)
   - date_debut_reelle, date_fin_reelle (nullable)
   - motif_interruption (nullable, obligatoire si interrompue)

3. SortieService :
   - creerSortie(...) avec validation (objectif obligatoire, durée > 0, au moins 1 point d'itinéraire, point de retour obligatoire, dates cohérentes, l'expédition doit exister et ne pas être terminée)
   - ajouterEtape / modifierEtape / changerEtatEtape
   - calculerAvancement($sortieId) : pourcentage = étapes terminées / étapes non ignorées, plus l'étape en cours
   - peutDemarrer($sortieId) : retourne {autorise: bool, raisons: [...]}. Une sortie ne peut démarrer que si :
       a) elle est "planifiee" ;
       b) l'expédition est "prete" ou "en_cours" ;
       c) les contrôles obligatoires de la checklist sont validés.
     Pour c), crée une interface ChecklistProviderInterface avec la méthode controlesObligatoiresValides(string $sortieId): array (retourne {valides: bool, manquants: [...]}), et une implémentation temporaire ChecklistProviderSimulee qui lit data/checklist_simulee.json. Elle sera remplacée plus tard par la vraie checklist (partie suivante).
   - demarrerSortie($id) : refuse avec les raisons si peutDemarrer est faux ; sinon passe en "en_cours", enregistre date_debut_reelle et passe l'expédition à "en_cours" si elle était "prete"
   - terminerSortie($id) et interrompreSortie($id, $motif) : enregistrent date_fin_reelle, ajoutent un événement à l'historique
   - getHistorique($expeditionId) : liste des sorties terminées ou interrompues, de la plus récente à la plus ancienne, avec durée réelle

4. Journal d'événements de sortie (data/historique_sorties.json) : chaque changement de statut ou d'étape est enregistré sous la forme {horodatage ISO 8601, sortie_id, type, detail}. Types : creation, demarrage, etape_changee, interruption, fin.

5. Persistance : SortieRepository (data/sorties.json) avec file_put_contents + LOCK_EX, création automatique du fichier, gestion d'un JSON corrompu. Données de démonstration : 3 sorties fictives (une terminée, une interrompue, une planifiée avec 4 étapes) si le fichier est vide.

6. Pages web (même style que la partie 1) :
   - sorties.php?expedition_id=... : liste des sorties de l'expédition avec statut et barre d'avancement
   - creer_sortie.php : formulaire (objectif, dates, durée, itinéraire en ajoutant plusieurs points, point de retour, étapes) avec validation serveur et protection XSS (htmlspecialchars)
   - sortie.php?id=... : détail de la sortie avec itinéraire sous forme de tableau, étapes et leur état, barre de progression, journal d'événements, et boutons Démarrer / Terminer / Interrompre (motif obligatoire). Le bouton Démarrer est désactivé et affiche les raisons si peutDemarrer est faux.
   - historique.php : historique des sorties terminées ou interrompues
   - Sur toutes les pages concernées, un bandeau visible : "SIMULATION : aucun GPS ni service de cartographie réel connecté. Les coordonnées sont fictives." À côté de chaque coordonnée, un badge "simulé". Pas de vraie carte : affiche l'itinéraire en liste ordonnée, ou un schéma simple en SVG si c'est facile.

7. API pour les autres pôles : public/api_sortie.php renvoie en JSON (Content-Type: application/json) la sortie en cours ou une sortie via ?id=..., avec 404 si inconnue, et inclut "simulation": true.

FORMAT JSON PARTAGÉ (contrat de données)
{
  "id": "SRT-001",
  "expedition_id": "EXP-001",
  "objectif": "...",
  "date_debut_prevue": "2026-12-10T08:00:00",
  "date_fin_prevue": "2026-12-10T16:00:00",
  "duree_estimee_heures": 8,
  "statut": "planifiee",
  "avancement_pourcent": 0,
  "itineraire": [{"ordre": 1, "nom": "...", "latitude": 0.0, "longitude": 0.0, "simulation": true}],
  "point_retour": {"nom": "...", "latitude": 0.0, "longitude": 0.0, "simulation": true},
  "etapes": [{"id": "ETP-001", "titre": "...", "etat": "a_faire"}],
  "simulation": true
}
Ce format doit être produit par une seule méthode toArray() pour être facile à modifier si les pôles 1 et 3 demandent un changement.

CONTRAINTES
- Code simple, lisible, commenté en français, classes et fonctions courtes.
- Réutiliser les classes de la partie 1 sans les casser.
- Gérer les erreurs (id inconnu, transition interdite, valeur invalide).
- Fonctionne avec : php -S localhost:8000 -t pole2/public

LIVRABLE
Le code complet des fichiers nouveaux ou modifiés (indique clairement lesquels), la liste des routes/pages, et un exemple de réponse JSON de api_sortie.php.
