# Équipements du camp

5 ; CONTEXTE
Je continue le module "logique opérationnelle" (pôle 2) d'une application web PHP 8 de gestion d'expédition (sans framework, sans Composer, sauvegarde en fichiers JSON). Les parties 1 à 4 existent déjà : Expedition, Sortie, ChecklistService, RessourceService (dont les ressources de type batterie), EvenementService (data/evenements_pole3.json), journal d'événements, repositories JSON, pages dans /pole2/public. Délai total de 12 h : version simple et fonctionnelle d'abord. Aucun équipement n'est réellement connecté : états et niveaux sont saisis manuellement ou simulés, et doivent être identifiés comme tels. Reste cohérent avec le style des parties précédentes (declare(strict_types=1), commentaires en français, snake_case sans accents dans les JSON partagés, dates ISO 8601).

OBJECTIF DE CETTE PARTIE
Gérer les équipements du camp : liste, catégories, états, niveau de batterie quand c'est applicable, date du dernier contrôle, signalement de défaillance avec notes de maintenance, et remontée des pannes ou niveaux critiques à la personne 3.

TRAVAIL DEMANDÉ
1. Enum EtatEquipement (une seule définition réutilisée partout) :
   OPERATIONNEL="operationnel", A_VERIFIER="a_verifier", EN_PANNE="en_panne", MAINTENANCE="maintenance", INDISPONIBLE="indisponible"
   Prévoir une méthode libelle() (français lisible) et une méthode estUtilisable() : vrai uniquement pour "operationnel" (et "a_verifier" retourne faux avec mention d'avertissement).

2. Enum CategorieEquipement :
   energie_solaire, energie_eolienne, communication, batterie, navigation, secours, robot, autre
   Prévoir libelle() (ex. "Énergie solaire", "Matériel de secours").

3. Classe Equipement avec :
   - id (ex. "EQP-001"), sortie_id (nullable si équipement du camp commun à plusieurs sorties)
   - nom (ex. "Panneau solaire pliable", "Éolienne portable", "Téléphone satellite (simulé)", "Radio VHF", "Batterie principale", "GPS de secours (simulé)", "Boussole", "Trousse de secours", "Balise de détresse")
   - categorie (CategorieEquipement)
   - etat (EtatEquipement)
   - batterie_applicable (bool)
   - niveau_batterie_pourcent (float 0-100, nullable, obligatoire si batterie_applicable = true)
   - ressource_id (nullable) : lien optionnel vers une Ressource de type batterie de la partie 4, pour éviter de saisir deux fois la même donnée. Si le lien existe, le niveau de batterie affiché est lu depuis la ressource (source unique) ; sinon il est saisi sur l'équipement.
   - seuil_batterie_bas et seuil_batterie_critique (configurables, en %, critique <= bas)
   - date_dernier_controle (ISO 8601, nullable)
   - note_maintenance (string, nullable : dernière note)
   - source_donnee : "saisie_manuelle" ou "simulation"
   - est_critique_mission (bool : équipement indispensable, par exemple radio ou trousse de secours, qui rend une panne plus grave)

4. Classe SignalementEquipement (historique des pannes et de la maintenance) avec :
   - id, equipement_id, horodatage (ISO 8601)
   - type : "panne", "defaut", "maintenance", "reparation", "controle", "changement_etat"
   - etat_avant, etat_apres, description (obligatoire pour panne/defaut/maintenance), auteur (string, saisi librement)
   - resolu (bool, nullable), source_donnee

5. EquipementService :
   - creerEquipement(...) avec validation (nom et catégorie obligatoires, niveau de batterie entre 0 et 100 si applicable, seuils cohérents)
   - changerEtat($equipementId, $nouvelEtat, ?string $note) : toute transition est autorisée, mais un passage vers "en_panne", "maintenance" ou "indisponible" exige une note non vide ; un changement vers "operationnel" depuis "en_panne" exige une note de réparation. Chaque changement crée un SignalementEquipement.
   - signalerDefaillance($equipementId, $description) : passe l'équipement en "en_panne" (ou "a_verifier" si un paramètre gravite = "doute" est fourni), enregistre le signalement, déclenche l'événement.
   - enregistrerControle($equipementId, ?string $note) : met à jour date_dernier_controle ; si le niveau de batterie est saisi à ce moment, le mettre à jour aussi.
   - mettreAJourBatterie($equipementId, $niveau) : refusé si l'équipement est lié à une ressource (modifier alors la ressource), validation 0-100.
   - ajouterNoteMaintenance($equipementId, $note) : ajoute au journal sans changer l'état.
   - getEquipements(?$categorie, ?$etat), getEquipement($id), getHistorique($equipementId)
   - getResume() : nombre d'équipements par état, par catégorie, liste des équipements non opérationnels, liste des équipements dont le dernier contrôle est ancien (seuil configurable, par défaut 24 h, ou jamais contrôlé).
   - evaluerNiveauBatterie($equipementId) : "normal", "bas", "critique" ou "non_applicable".

6. Événements pour la personne 3 (réutiliser EvenementService de la partie 4, mêmes règles anti-doublon : on n'émet qu'au CHANGEMENT d'état ou de niveau) :
   - Passage à "en_panne" ou "indisponible" -> événement "equipement_en_panne" (gravité "critique" si est_critique_mission, sinon "attention")
   - Passage à "a_verifier" ou "maintenance" pour un équipement critique de mission -> événement "equipement_a_verifier" (gravité "attention")
   - Batterie d'équipement passant à "bas" -> "equipement_batterie_basse" (gravité "attention") ; à "critique" -> "equipement_batterie_critique" (gravité "critique")
   - Retour à "operationnel" ou niveau de batterie revenu à normal -> "equipement_retour_normal" (gravité "info")
   - Format d'événement, compatible avec celui de la partie 4 :
     {
       "id": "EVT-xxx", "horodatage": "...", "sortie_id": "...",
       "type": "equipement_en_panne",
       "equipement_id": "EQP-004", "equipement_nom": "Radio VHF", "categorie": "communication",
       "etat": "en_panne", "niveau_batterie_pourcent": null,
       "est_critique_mission": true, "description": "...",
       "gravite": "critique", "simulation": true
     }
   - Ajouter aux événements du journal de la sortie, et exposer via les méthodes existantes getEvenementsNonTraites() / marquerCommeTraite().

7. Intégration avec les parties précédentes :
   - À la création d'une sortie, créer un jeu d'équipements par défaut de démonstration (marqués "simulation"), cohérent avec la checklist (radio, robots, navigation, secours) et lié aux ressources batterie de la partie 4 quand il y en a (batterie radio, QrX16, CH2019).
   - Dans evaluerDepart de la partie 3, ajouter : un avertissement (non bloquant) pour chaque équipement non opérationnel, et un élément BLOQUANT si un équipement est_critique_mission et "en_panne" ou "indisponible" avant le départ (message clair avec le nom de l'équipement). Conserver la possibilité de départ forcé avec justification de la partie 3.
   - Les panneaux solaires et éoliennes : ne pas inventer de production réelle. Ils n'ont qu'un état, une date de contrôle et des notes ; si une production est affichée, elle doit être saisie manuellement et marquée "saisie manuelle" ou "simulation".
   - Au statut "terminee" ou "interrompue" de la sortie, conserver une photographie de l'état des équipements (snapshot en lecture seule) pour que l'historique reste compréhensible.

8. Persistance : EquipementRepository (data/equipements.json), SignalementRepository (data/signalements_equipements.json) avec file_put_contents + LOCK_EX, création automatique, gestion d'un JSON corrompu.
   Données de démonstration COHÉRENTES, marquées "simulation" : au moins 10 équipements couvrant toutes les catégories et états : la plupart "operationnel", une batterie à niveau bas, un équipement "a_verifier" (contrôle ancien), un en "maintenance" avec note, un "en_panne" non critique, et un historique de signalements cohérent (horodatages dans l'ordre, états avant/après corrects).

9. Pages web (même style que les parties précédentes) :
   - equipements.php : tableau des équipements avec filtres par catégorie et par état, badge coloré par état (vert/orange/rouge/gris), niveau de batterie avec jauge si applicable, date du dernier contrôle (avec indication "contrôle ancien" ou "jamais contrôlé"), badge "simulé" ou "saisie manuelle", et un encadré en haut listant les équipements non opérationnels et les batteries basses ou critiques.
   - equipement.php?id=... : détail, historique des signalements, formulaires POST pour : changer l'état (note obligatoire selon les règles), signaler une défaillance, enregistrer un contrôle, mettre à jour la batterie (désactivé si lié à une ressource, avec lien vers la ressource), ajouter une note de maintenance.
   - creer_equipement.php : formulaire de création avec validation serveur.
   - Dans sortie.php : résumé (nombre d'équipements opérationnels / total, nombre en alerte) avec lien vers equipements.php.
   - Protection XSS (htmlspecialchars) et validation côté serveur. Bandeau "MODE SIMULATION : aucun équipement réellement connecté, états saisis manuellement ou simulés" conservé.

10. API pour les autres pôles :
   - public/api_equipements.php?sortie_id=... (filtres optionnels ?categorie= et ?etat=) renvoie la liste et le résumé en JSON (404 si la sortie est inconnue)
   - public/api_equipement.php?id=... renvoie un équipement et son historique
   - Les événements restent récupérés par public/api_evenements.php?non_traites=1 (partie 4)

FORMAT JSON PARTAGÉ (contrat de données)
{
  "sortie_id": "SRT-001",
  "equipements": [
    {"id": "EQP-004", "nom": "Radio VHF", "categorie": "communication",
     "etat": "operationnel", "batterie_applicable": true, "niveau_batterie_pourcent": 80.0,
     "niveau_alerte_batterie": "normal", "date_dernier_controle": "2026-12-10T07:30:00",
     "note_maintenance": null, "est_critique_mission": true,
     "source_donnee": "simulation"}
  ],
  "resume": {"total": 10, "operationnels": 7, "a_verifier": 1, "en_panne": 1, "maintenance": 1, "indisponibles": 0},
  "simulation": true
}
Le format doit être produit par des méthodes toArray() centralisées pour être facile à modifier si les pôles 1 et 3 demandent un changement.

CONTRAINTES
- Code simple, lisible, commenté en français, classes et fonctions courtes.
- Ne jamais inventer de mesure réelle : toute valeur est soit saisie, soit simulée et marquée comme telle.
- Une seule source de vérité pour le niveau de batterie quand l'équipement est lié à une ressource (pas de doublon ni d'incohérence).
- Réutiliser les classes des parties 1 à 4 sans les casser ; indiquer précisément les fichiers modifiés.
- Gérer les erreurs (id inconnu, état invalide, note manquante, niveau hors limites).
- Fonctionne avec : php -S localhost:8000 -t pole2/public

LIVRABLE
Le code complet des fichiers nouveaux ou modifiés (en indiquant clairement lesquels), la liste des pages et routes, un exemple de réponse JSON de api_equipements.php et d'un événement "equipement_en_panne", et un court scénario de test : signaler la radio en panne, constater l'événement critique unique et le blocage au départ, la réparer avec une note, constater le retour à normal et l'événement "info".
