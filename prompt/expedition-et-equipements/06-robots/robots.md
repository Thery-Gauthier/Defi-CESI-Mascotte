# Robots QrX16 et CH2019

6 ; CONTEXTE
Je continue le module "logique opérationnelle" (pôle 2) d'une application web PHP 8 de gestion d'expédition (sans framework, sans Composer, sauvegarde en fichiers JSON). Les parties 1 à 5 existent déjà : Expedition, Sortie, ChecklistService (catégorie "robots"), RessourceService (batteries des robots QrX16 et CH2019), EquipementService (catégorie "robot"), EvenementService (data/evenements_pole3.json), journal d'événements, repositories JSON, pages dans /pole2/public. Délai total de 12 h : version simple et fonctionnelle d'abord.
RÈGLE ABSOLUE : aucun robot, capteur, GPS ni API n'est réellement connecté. Tout est une SIMULATION et doit être présenté comme tel partout (interface, API, événements, journal). Ne jamais écrire ou afficher qu'un vrai robot est contrôlé ou qu'une vraie détection a eu lieu. Vocabulaire à utiliser : "demande simulée", "détection de démonstration", "position simulée", "observation simulée".
Reste cohérent avec le style des parties précédentes (declare(strict_types=1), commentaires en français, snake_case sans accents dans les JSON partagés, dates ISO 8601).

OBJECTIF DE CETTE PARTIE
Créer deux fiches robots fonctionnelles en simulation : le QrX16 (robot 4x4 autonome qui accompagne l'explorateur) et le CH2019 (petit robot de surveillance doté de capteurs), avec statut, batterie, disponibilité, position, observations, actions de démonstration, simulation de pannes, et événements transmis à la personne 3.

TRAVAIL DEMANDÉ
1. Enums (une seule définition chacune, réutilisée partout, avec une méthode libelle() en français) :
   - TypeRobot : QRX16="qrx16", CH2019="ch2019"
   - StatutRobot : EN_VEILLE="en_veille", ACTIF="actif", EN_DEPLACEMENT="en_deplacement", EN_RETOUR_CAMP="en_retour_camp", AU_CAMP="au_camp", EN_PANNE="en_panne", HORS_LIGNE="hors_ligne"
   - DisponibiliteRobot : DISPONIBLE="disponible", OCCUPE="occupe", INDISPONIBLE="indisponible" (calculée à partir du statut, de la batterie et de la communication, jamais saisie directement)
   - EtatCommunication : CONNECTEE="connectee", DEGRADEE="degradee", PERDUE="perdue"
   - NiveauBatterieRobot : "normal", "bas", "critique" (calculé à partir de seuils configurables)

2. Classe de base Robot avec :
   - id (ex. "ROB-QRX16", "ROB-CH2019"), sortie_id, type (TypeRobot), nom
   - statut (StatutRobot), disponibilite (calculée), etat_communication (EtatCommunication)
   - niveau_batterie_pourcent (float 0-100), seuil_batterie_bas, seuil_batterie_critique (configurables, critique <= bas)
   - ressource_id (lien vers la Ressource batterie de la partie 4) et equipement_id (lien vers l'Equipement de la partie 5) : SOURCE UNIQUE pour le niveau de batterie = la ressource. Le robot lit sa batterie depuis la ressource, jamais de doublon ni d'incohérence.
   - derniere_mise_a_jour (ISO 8601)
   - source_donnee : toujours "simulation"
   - notes (string, nullable)

3. Fiche QrX16 (classe QrX16 qui étend Robot), en plus :
   - description : "Robot 4x4 autonome accompagnant l'explorateur" (simulation)
   - position_actuelle {latitude, longitude, horodatage, simulation: true} et derniere_position_connue {latitude, longitude, horodatage, fiable: bool} : si la communication est perdue, la position affichée devient la dernière position connue avec la mention "dernière position connue, non mise à jour"
   - distance_au_camp_metres (calculée par formule de Haversine entre sa position simulée et le point de camp défini dans la sortie)
   - mission_en_cours : string ou null ("accompagnement", "retour_camp", "attente")
   - capacite_chargement_kg (float, donnée fictive, nullable)

4. Fiche CH2019 (classe CH2019 qui étend Robot), en plus :
   - description : "Petit robot de surveillance doté de capteurs" (simulation)
   - capteurs : liste de {id, nom, type, etat ("actif", "inactif", "defaillant"), derniere_valeur, unite, horodatage, simulation: true}. Capteurs de démonstration : temperature (°C), humidite (%), camera_infrarouge (détection de présence, sans valeur numérique), detecteur_mouvement, qualite_air (indice), niveau_sonore (dB). Les valeurs sont générées par une fonction de simulation clairement nommée genererValeurSimulee(), jamais présentées comme des mesures réelles.
   - observations : liste des dernières observations {id, horodatage, type ("mesure", "danger_detecte", "anomalie", "info"), description, capteur_id, gravite ("info", "attention", "critique"), simulation: true}, limitée aux 20 plus récentes à l'affichage, historique complet conservé.
   - position_actuelle et derniere_position_connue, comme le QrX16.

5. RobotService :
   - getRobots($sortieId), getRobot($id), getQrX16($sortieId), getCH2019($sortieId)
   - calculerDisponibilite($robotId) : indisponible si statut en_panne, hors_ligne, ou batterie critique ou communication perdue ; occupé si en_deplacement ou en_retour_camp ; sinon disponible. Retourne aussi la liste des raisons.
   - evaluerBatterie($robotId) : "normal", "bas" ou "critique" à partir de la ressource liée.
   - mettreAJourPositionSimulee($robotId, lat, lon) : met à jour position_actuelle ; refusée si le robot est en panne ou hors ligne (message clair).
   - ajouterObservation($robotId, ...) pour le CH2019.
   - Historique des changements de statut et de communication : chaque changement ajoute une entrée {horodatage, robot_id, type, ancien, nouveau, simulation: true} dans data/historique_robots.json et dans le journal de la sortie.

6. Actions de démonstration (toutes marquées simulation, aucune connexion matérielle) :
   a) QrX16 : demanderRetourCampSimule($robotId)
      - Refusée avec un message clair si le robot est en panne, hors ligne, ou si la communication est perdue (une "demande simulée" ne peut pas être "reçue").
      - Sinon : statut -> "en_retour_camp", mission_en_cours -> "retour_camp", enregistre un événement "robot_retour_camp_demande". Puis une méthode avancerSimulation($robotId) qui rapproche la position simulée du camp par pas, et passe le statut à "au_camp" à l'arrivée (événement "robot_arrive_au_camp", gravité "info"). Un bouton "Avancer la simulation" suffit, pas de temps réel.
      - Le message affiché doit être : "Demande de retour au camp SIMULÉE : aucun robot réel n'est contrôlé."
   b) CH2019 : simulerDetectionDanger($robotId, $typeDanger, $gravite)
      - Types de danger de démonstration : "serpent", "animal_dangereux", "chute_temperature", "air_degrade", "zone_instable" (liste centralisée dans une enum TypeDanger avec libelle()).
      - Crée une observation de type "danger_detecte", met à jour le capteur concerné (par exemple camera_infrarouge pour le serpent), et émet l'événement "danger_environnemental_detecte" pour la personne 3.
      - Le texte d'interface et de l'événement doit être : "Détection de DÉMONSTRATION : aucune détection réelle."
   c) simulerPanne($robotId, ?string $description) : statut -> "en_panne", disponibilité recalculée, équipement lié passé à "en_panne" via EquipementService (réutiliser signalerDefaillance), événement "robot_en_panne".
   d) simulerBatterieFaible($robotId, ?float $niveau) : abaisse la ressource batterie liée à un niveau sous le seuil bas (par défaut) ou au niveau donné, via RessourceService::corrigerQuantite avec une justification "simulation", ce qui déclenche l'événement de la partie 4. Ajouter un événement robot "robot_batterie_basse" ou "robot_batterie_critique" sans doublon avec celui de la ressource (un seul événement par changement de niveau ; réutiliser le même mécanisme anti-doublon, par exemple en dédupliquant sur ressource_id + niveau).
   e) simulerPerteCommunication($robotId) : etat_communication -> "perdue", statut -> "hors_ligne", la position devient "dernière position connue" (fiable: false), événement "robot_communication_perdue" (gravité "critique" pour le QrX16, "attention" pour le CH2019).
   f) simulerRetourCommunication($robotId) et reparerRobotSimule($robotId, $note obligatoire) : remettent le robot en état normal (statut "actif" ou "en_veille"), émettent "robot_retour_normal" (gravité "info"). Un bouton "Réinitialiser la simulation" restaure l'état de démonstration initial pour pouvoir rejouer le scénario.

7. Événements pour la personne 3 (réutiliser EvenementService de la partie 4, mêmes règles anti-doublon : on n'émet qu'au CHANGEMENT d'état, de niveau ou de communication) :
   - Types : robot_en_panne, robot_batterie_basse, robot_batterie_critique, robot_communication_perdue, robot_retour_camp_demande, robot_arrive_au_camp, danger_environnemental_detecte, robot_retour_normal
   - Format, compatible avec les événements des parties 4 et 5 :
     {
       "id": "EVT-xxx", "horodatage": "...", "sortie_id": "...",
       "type": "danger_environnemental_detecte",
       "robot_id": "ROB-CH2019", "robot_nom": "CH2019",
       "danger": "serpent", "capteur_id": "...",
       "position": {"latitude": 0.0, "longitude": 0.0, "simulation": true},
       "description": "Détection de DÉMONSTRATION : serpent signalé",
       "gravite": "attention" ou "critique" ou "info",
       "simulation": true
     }
   - Les événements robots sont aussi ajoutés au journal de la sortie et récupérés via getEvenementsNonTraites() / marquerCommeTraite() existants.

8. Intégration avec les parties précédentes :
   - À la création d'une sortie, créer automatiquement les deux robots de démonstration, liés à leurs ressources batterie (partie 4) et à leurs équipements (partie 5) quand ils existent : QrX16 "actif" avec position simulée près du camp, batterie ~70 % ; CH2019 "actif" avec capteurs actifs et quelques observations de type "mesure" cohérentes, batterie ~20 % pour illustrer le niveau bas.
   - La checklist (partie 3) garde les éléments "QrX16 vérifié" et "CH2019 vérifié" : afficher dans checklist.php un lien vers la fiche robot correspondante, sans cocher automatiquement.
   - Dans evaluerDepart (partie 3) : avertissement (non bloquant) si un robot est en panne, hors ligne, indisponible ou à batterie basse ; l'élément reste bloquant seulement via la checklist obligatoire.
   - Au statut "terminee" ou "interrompue" de la sortie, conserver une photographie de l'état des robots (snapshot en lecture seule) pour l'historique.

9. Persistance : RobotRepository (data/robots.json), ObservationRepository (data/observations_ch2019.json), historique dans data/historique_robots.json, avec file_put_contents + LOCK_EX, création automatique, gestion d'un JSON corrompu. Données de démonstration COHÉRENTES et marquées "simulation" : horodatages dans l'ordre, valeurs de capteurs plausibles, positions proches du camp, historique de statuts compatible avec l'état actuel.

10. Pages web (même style que les parties précédentes) :
   - robots.php?sortie_id=... : vue d'ensemble des deux robots côte à côte (cartes) avec statut coloré, jauge de batterie, badge de communication, disponibilité, et lien vers chaque fiche.
   - robot_qrx16.php?sortie_id=... : fiche QrX16 : statut, batterie, disponibilité (avec raisons), position ou "dernière position connue" selon la communication, distance au camp, mission en cours, historique de statuts, et boutons de simulation : "Demander le retour au camp (simulé)", "Avancer la simulation", "Simuler une panne", "Simuler une batterie faible", "Simuler une perte de communication", "Rétablir / Réparer", "Réinitialiser la simulation".
   - robot_ch2019.php?sortie_id=... : fiche CH2019 : statut, batterie, liste des capteurs avec état et dernière valeur simulée, dernières observations (tableau trié du plus récent au plus ancien avec gravité colorée), formulaire "Simuler une détection de danger" (choix du type de danger et de la gravité), et les mêmes boutons de simulation de panne, batterie faible et perte de communication.
   - Bandeaux permanents : "MODE SIMULATION : aucun robot ni capteur réellement connecté" et, près de chaque bouton d'action, la mention "Action simulée : aucun robot réel n'est contrôlé".
   - Dans sortie.php : résumé (statut et batterie des deux robots, nombre d'événements robots non traités) avec lien vers robots.php.
   - Actions par formulaire POST, protection XSS (htmlspecialchars), validation serveur, messages de confirmation et d'erreur clairs (par exemple : retour au camp refusé car communication perdue).

11. API pour les autres pôles :
   - public/api_robots.php?sortie_id=... : renvoie les deux fiches robots en JSON (404 si la sortie est inconnue)
   - public/api_robot.php?id=... : renvoie une fiche robot avec historique et, pour le CH2019, ses capteurs et observations
   - Les événements restent récupérés par public/api_evenements.php?non_traites=1 (partie 4)

FORMAT JSON PARTAGÉ (contrat de données)
{
  "sortie_id": "SRT-001",
  "robots": [
    {"id": "ROB-QRX16", "type": "qrx16", "nom": "QrX16", "statut": "actif",
     "disponibilite": "disponible", "etat_communication": "connectee",
     "niveau_batterie_pourcent": 70.0, "niveau_alerte_batterie": "normal",
     "position": {"latitude": 0.0, "longitude": 0.0, "horodatage": "2026-12-10T10:00:00", "fiable": true, "simulation": true},
     "distance_au_camp_metres": 350, "mission_en_cours": "accompagnement",
     "source_donnee": "simulation"},
    {"id": "ROB-CH2019", "type": "ch2019", "nom": "CH2019", "statut": "actif",
     "disponibilite": "disponible", "etat_communication": "connectee",
     "niveau_batterie_pourcent": 20.0, "niveau_alerte_batterie": "bas",
     "capteurs": [{"id": "CAP-001", "nom": "Température", "etat": "actif", "derniere_valeur": 24.5, "unite": "°C", "simulation": true}],
     "dernieres_observations": [{"horodatage": "...", "type": "mesure", "description": "...", "gravite": "info", "simulation": true}],
     "source_donnee": "simulation"}
  ],
  "simulation": true
}
Le format doit être produit par des méthodes toArray() centralisées pour être facile à modifier si les pôles 1 et 3 demandent un changement.

CONTRAINTES
- Code simple, lisible, commenté en français, classes et fonctions courtes.
- Tout est simulé et doit être étiqueté comme tel ; aucune formulation laissant croire à un contrôle ou à une mesure réels.
- Une seule source de vérité pour la batterie (la ressource liée).
- Réutiliser les classes des parties 1 à 5 sans les casser ; indiquer précisément les fichiers modifiés.
- Gérer les erreurs (id inconnu, action impossible dans l'état actuel du robot, valeur hors limites, sortie terminée).
- Fonctionne avec : php -S localhost:8000 -t pole2/public

LIVRABLE
Le code complet des fichiers nouveaux ou modifiés (en indiquant clairement lesquels), la liste des pages et routes, un exemple de réponse JSON de api_robots.php et d'un événement "danger_environnemental_detecte", et un court scénario de test :
1) simuler une détection de serpent par le CH2019 et constater l'événement unique pour la personne 3 ;
2) demander le retour au camp du QrX16, avancer la simulation jusqu'à "au_camp" ;
3) simuler une perte de communication du QrX16, constater la "dernière position connue" et le refus d'une nouvelle demande de retour ;
4) rétablir la communication, simuler une batterie faible, puis une panne, constater les événements sans doublon, et réinitialiser la simulation.
