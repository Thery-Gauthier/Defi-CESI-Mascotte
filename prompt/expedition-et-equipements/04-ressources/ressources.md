# Ressources de la sortie

4 ; CONTEXTE
Je continue le module "logique opérationnelle" (pôle 2) d'une application web PHP 8 de gestion d'expédition (sans framework, sans Composer, sauvegarde en fichiers JSON). Les parties 1 à 3 existent déjà : Expedition, Sortie, StatutSortie, ChecklistService, journal d'événements, repositories JSON, pages dans /pole2/public. Délai total de 12 h : version simple et fonctionnelle d'abord. Aucun capteur n'est réellement connecté : toutes les quantités sont saisies manuellement ou simulées, et doivent être identifiées comme telles. Reste cohérent avec le style des parties précédentes (declare(strict_types=1), commentaires en français, snake_case sans accents dans les JSON partagés, dates ISO 8601).

OBJECTIF DE CETTE PARTIE
Suivre les ressources de la sortie (eau, nourriture, énergie, batteries des équipements principaux), enregistrer les consommations et les apports, estimer l'autonomie quand c'est possible, gérer des seuils bas configurables et transmettre un événement à la personne 3 quand une ressource devient préoccupante.

TRAVAIL DEMANDÉ
1. Enum TypeRessource : EAU="eau", NOURRITURE="nourriture", ENERGIE="energie", BATTERIE="batterie". Une seule définition réutilisée partout.

2. Classe Ressource avec :
   - id (ex. "RES-001"), sortie_id
   - nom (ex. "Eau potable", "Rations", "Batterie radio", "Batterie QrX16")
   - type (TypeRessource)
   - quantite_actuelle (float)
   - unite (string : "L", "kg", "rations", "Wh", "%")
   - capacite_max (float, nullable : valeur inconnue autorisée)
   - seuil_bas (float, configurable, exprimé dans l'unité de la ressource)
   - seuil_critique (float, configurable, <= seuil_bas)
   - consommation_horaire_estimee (float, nullable : hypothèse saisie, jamais inventée)
   - source_donnee : "saisie_manuelle" ou "simulation"
   - derniere_mise_a_jour (ISO 8601)
   - niveau_alerte : "normal", "bas", "critique" (calculé, jamais saisi)

3. Classe MouvementRessource (journal des consommations et apports) avec :
   - id, ressource_id, sortie_id
   - type_mouvement : "consommation", "apport" ou "correction"
   - quantite (float > 0)
   - horodatage (ISO 8601), note (nullable), source_donnee ("saisie_manuelle" ou "simulation")
   - quantite_avant et quantite_apres

4. RessourceService :
   - creerRessource(...) avec validation (quantité >= 0, unité obligatoire, si capacité max connue alors quantité <= capacité max, seuil_critique <= seuil_bas)
   - enregistrerConsommation($ressourceId, $quantite, ?string $note) : refuse une quantité supérieure au stock disponible ; refusée si la sortie n'est pas "en_cours" ou "planifiee"
   - enregistrerApport($ressourceId, $quantite, ?string $note) : plafonné à la capacité max si elle est connue (avec avertissement)
   - corrigerQuantite($ressourceId, $nouvelleQuantite, $justification obligatoire) : pour un ajustement manuel, tracé comme "correction"
   - modifierSeuils($ressourceId, $seuilBas, $seuilCritique) avec validation
   - evaluerNiveau($ressourceId) : retourne "normal", "bas" (quantite <= seuil_bas) ou "critique" (quantite <= seuil_critique)
   - getResourcesSortie($sortieId) et getMouvements($ressourceId)
   - calculerAutonomie($ressourceId) : retourne {
         calculable: bool,
         autonomie_heures: float|null,
         hypotheses: [...],      (texte lisible),
         raison_non_calculable: string|null }
     Règles : l'autonomie = quantite_actuelle / consommation_horaire. La consommation utilisée est, par ordre de priorité, (a) la moyenne observée sur les mouvements de consommation enregistrés pour cette ressource si au moins 2 mouvements sur une période d'au moins 1 heure existent, sinon (b) consommation_horaire_estimee saisie par l'utilisateur, sinon l'autonomie n'est PAS calculable et raison_non_calculable l'explique. Ne jamais inventer une valeur par défaut. Les hypothèses indiquent toujours la méthode utilisée, la période d'observation et la mention "estimation simple, basée sur une consommation supposée constante".
   - calculerAutonomieGlobale($sortieId) : autonomie minimale parmi les ressources critiques (eau, nourriture, énergie) pour lesquelles elle est calculable, avec la ressource limitante et la liste des ressources non calculables ; null s'il n'y en a aucune de calculable.

5. Détection des seuils et événements pour la personne 3 :
   - Après chaque mouvement, correction ou modification de seuil, recalculer le niveau d'alerte.
   - Émettre un événement UNIQUEMENT lors d'un changement de niveau (normal -> bas, bas -> critique, retour à normal), pour éviter les doublons à chaque saisie.
   - Format de l'événement :
     {
       "id": "EVT-xxx", "horodatage": "...", "sortie_id": "...",
       "type": "ressource_basse" ou "ressource_critique" ou "ressource_retour_normal",
       "ressource_id": "...", "ressource_nom": "...", "type_ressource": "eau",
       "quantite_actuelle": 1.5, "unite": "L", "seuil_declenche": 2.0,
       "gravite": "attention" ou "critique" ou "info",
       "autonomie_heures": 3.0 ou null,
       "simulation": true
     }
   - Les événements sont stockés dans data/evenements_pole3.json et ajoutés au journal d'événements de la sortie. Prévoir une méthode EvenementService::getEvenementsNonTraites() et marquerCommeTraite($id) pour que la personne 3 puisse les récupérer sans doublon.

6. Intégration avec les parties précédentes :
   - À la création d'une sortie, créer un jeu de ressources par défaut (eau, nourriture, énergie, batteries radio / QrX16 / CH2019) avec quantités et seuils de démonstration, identifiés source_donnee = "simulation". La checklist de la partie 3 garde son rôle : elle vérifie que les ressources sont prêtes, ce module suit leur niveau.
   - Dans evaluerDepart de la partie 3, ajouter un avertissement (non bloquant) si une ressource est déjà au niveau "bas" ou "critique" avant le départ, et un avertissement si l'autonomie calculable est inférieure à la durée estimée de la sortie.
   - Au statut "terminee" ou "interrompue", figer les ressources de la sortie (lecture seule) pour conserver l'historique.

7. Persistance : RessourceRepository (data/ressources.json) et MouvementRepository (data/mouvements_ressources.json) avec file_put_contents + LOCK_EX, création automatique des fichiers, gestion d'un JSON corrompu.
   Données de démonstration COHÉRENTES et marquées "simulation" : par exemple, pour la sortie en cours, eau 8 L (capacité 10 L, seuil bas 3 L, critique 1,5 L) avec 4 mouvements de consommation horodatés sur plusieurs heures dont la moyenne correspond à la consommation horaire utilisée ; nourriture 6 rations ; batterie radio 45 % ; batterie QrX16 70 % ; batterie CH2019 20 % (niveau bas) pour illustrer une alerte. Une ressource sans consommation connue doit rester "non calculable" pour montrer le cas. Les quantités ne doivent jamais dépasser la capacité et chaque mouvement doit respecter quantite_avant -> quantite_apres.

8. Pages web (même style que les parties précédentes) :
   - ressources.php?sortie_id=... : tableau des ressources avec jauge de niveau colorée (vert / orange / rouge selon normal, bas, critique), quantité, unité, capacité max ("inconnue" si absente), seuils, autonomie estimée avec info-bulle ou ligne dépliable listant les hypothèses, badge "simulé" ou "saisie manuelle" selon source_donnee, et un encadré en haut listant les ressources en alerte.
   - Formulaires POST pour enregistrer une consommation, un apport, une correction (avec justification) et modifier les seuils, avec validation serveur et protection XSS (htmlspecialchars).
   - mouvements.php?ressource_id=... : historique des mouvements horodatés.
   - Dans sortie.php : résumé (nombre de ressources en alerte, autonomie globale ou "non calculable") avec lien vers ressources.php.
   - Bandeau "MODE SIMULATION : aucun capteur réel, quantités saisies manuellement ou simulées" conservé, et message explicite "Autonomie non calculable : données insuffisantes" quand c'est le cas.

9. API pour les autres pôles :
   - public/api_ressources.php?sortie_id=... : renvoie les ressources, niveaux d'alerte et autonomies en JSON (404 si la sortie est inconnue)
   - public/api_evenements.php?non_traites=1 : renvoie les événements destinés à la personne 3 ; POST avec id pour marquer un événement comme traité

FORMAT JSON PARTAGÉ (contrat de données)
{
  "sortie_id": "SRT-001",
  "ressources": [
    {"id": "RES-001", "nom": "Eau potable", "type": "eau",
     "quantite_actuelle": 8.0, "unite": "L", "capacite_max": 10.0,
     "seuil_bas": 3.0, "seuil_critique": 1.5, "niveau_alerte": "normal",
     "autonomie": {"calculable": true, "autonomie_heures": 16.0,
                   "hypotheses": ["Consommation moyenne observée : 0,5 L/h sur 4 h", "Estimation simple, consommation supposée constante"]},
     "source_donnee": "simulation", "derniere_mise_a_jour": "2026-12-10T10:00:00"}
  ],
  "autonomie_globale": {"calculable": true, "autonomie_heures": 12.0, "ressource_limitante": "RES-002"},
  "simulation": true
}
Le format doit être produit par des méthodes toArray() centralisées pour être facile à modifier si les pôles 1 et 3 demandent un changement.

CONTRAINTES
- Code simple, lisible, commenté en français, classes et fonctions courtes.
- Ne jamais inventer de consommation réelle : toute valeur est soit saisie, soit simulée et marquée comme telle.
- Réutiliser les classes des parties 1 à 3 sans les casser ; indiquer précisément les fichiers modifiés.
- Gérer les erreurs (id inconnu, quantité négative ou supérieure au stock, sortie terminée, seuils incohérents).
- Fonctionne avec : php -S localhost:8000 -t pole2/public

LIVRABLE
Le code complet des fichiers nouveaux ou modifiés (en indiquant clairement lesquels), la liste des pages et routes, un exemple de réponse JSON de api_ressources.php et d'un événement "ressource_critique", et un court scénario de test : consommer de l'eau jusqu'au seuil bas puis critique, constater un seul événement par changement de niveau, faire un apport, constater le retour à normal.
