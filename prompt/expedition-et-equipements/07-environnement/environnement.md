# Environnement et météo

7 ; CONTEXTE
Je continue le module "logique opérationnelle" (pôle 2) d'une application web PHP 8 de gestion d'expédition (sans framework, sans Composer, sauvegarde en fichiers JSON). Les parties 1 à 6 existent déjà : Expedition, Sortie, ChecklistService, RessourceService, EquipementService, RobotService (CH2019 avec capteurs simulés), EvenementService (data/evenements_pole3.json, anti-doublon, getEvenementsNonTraites / marquerCommeTraite), repositories JSON, pages dans /pole2/public. Délai total de 12 h : version simple et fonctionnelle d'abord.
RÈGLE ABSOLUE : aucune source météo réelle n'est intégrée par défaut. Les valeurs sont SIMULÉES (ou saisies manuellement) et doivent être présentées comme fictives partout (interface, API, événements). Ne jamais présenter une valeur simulée comme une mesure réelle.
Reste cohérent avec le style des parties précédentes (declare(strict_types=1), commentaires en français, snake_case sans accents dans les JSON partagés, dates ISO 8601).

OBJECTIF DE CETTE PARTIE
Suivre l'environnement extérieur : température, humidité, vitesse du vent, avec date et heure de mise à jour, conservation de la dernière valeur connue si le réseau est indisponible (avec signalement qu'elle n'est plus actualisée), historique horodaté sauvegardé, et transmission à la personne 3 des événements qui dépassent des seuils définis en commun.

TRAVAIL DEMANDÉ
1. Enums (une seule définition chacune, réutilisée partout, avec libelle() en français) :
   - TypeMesureEnv : TEMPERATURE="temperature_c", HUMIDITE="humidite_pourcent", VENT="vent_kmh"
   - SourceEnv : SIMULATION="simulation", SAISIE_MANUELLE="saisie_manuelle", METEO_EXTERNE="meteo_externe"
   - FraicheurEnv : A_JOUR="a_jour", ANCIENNE="ancienne", OBSOLETE="obsolete", INCONNUE="inconnue" (calculée, jamais saisie)
   - NiveauEnv : NORMAL="normal", ATTENTION="attention", CRITIQUE="critique"

2. Classe ReleveEnvironnement avec :
   - id (ex. "ENV-001"), sortie_id (nullable si relevé global au camp)
   - temperature_c (float, nullable), humidite_pourcent (float 0-100, nullable), vent_kmh (float >= 0, nullable)
   - horodatage (ISO 8601, obligatoire : date et heure de mise à jour de la mesure)
   - source (SourceEnv), est_simulation (bool, vrai si source = simulation)
   - lieu (string, ex. "Camp de base (fictif)"), note (nullable)
   - Une valeur absente reste null, jamais remplacée par une valeur inventée.

3. Interface MeteoProviderInterface avec : lireMesures(): ReleveEnvironnement (lève une exception MeteoIndisponibleException si le réseau ou la source est indisponible). Implémentations :
   - MeteoProviderSimulee (par défaut) : génère des valeurs COHÉRENTES : température suivant un cycle jour/nuit (par exemple sinusoïde entre un minimum de nuit et un maximum d'après-midi, configurable), humidité inversement corrélée à la température avec un léger bruit borné, vent évoluant par petites variations bornées (marche aléatoire limitée, jamais de saut brutal d'un relevé à l'autre). Graine configurable pour des résultats reproductibles pendant la démonstration. Peut simuler des événements météo de démonstration ("coup de chaleur", "vague de froid", "rafales").
   - MeteoProviderManuelle : valeurs saisies par l'utilisateur via un formulaire.
   - (Optionnel, seulement si le temps le permet, désactivé par défaut) MeteoProviderExterne : squelette qui appelle une API météo publique via cURL avec délai d'attente court, étiqueté source "meteo_externe" ; toute erreur réseau lève MeteoIndisponibleException. Ne pas écrire de clé d'API dans le code ; lecture depuis un fichier de configuration.
   - Une configuration data/config_environnement.json choisit le fournisseur actif et les durées de fraîcheur.

4. EnvironnementService :
   - actualiser() : appelle le fournisseur actif, valide les valeurs (humidité 0-100, vent >= 0, température plausible entre -60 et 60 °C), enregistre le relevé et évalue les seuils. En cas de MeteoIndisponibleException : NE PAS écraser la dernière valeur connue, enregistrer un événement de journal "echec_actualisation" et marquer l'état comme "réseau indisponible".
   - getDernierReleve() : retourne le dernier relevé valide avec sa fraîcheur.
   - calculerFraicheur($releve) : a_jour si âgé de moins de N minutes (par défaut 15), ancienne entre N et M minutes (par défaut 15 à 60), obsolète au-delà de M, inconnue si aucun relevé. N et M configurables dans config_environnement.json.
   - getHistorique(?$debut, ?$fin, ?$limite) : relevés horodatés du plus récent au plus ancien.
   - getStatistiques($periode) : min, max et moyenne de chaque mesure sur la période, calculées uniquement à partir des relevés existants, avec le nombre de relevés utilisés (aucune extrapolation).
   - simulerReseauIndisponible(bool $actif) : mode de démonstration qui force MeteoIndisponibleException pour montrer la conservation de la dernière valeur connue.
   - enregistrerManuellement(temperature, humidite, vent, note) : crée un relevé "saisie_manuelle" horodaté à l'instant.

5. Seuils définis en commun (data/seuils_environnement.json, modifiables par formulaire, avec validation de cohérence) :
   Pour chaque mesure : seuil_bas_attention, seuil_bas_critique, seuil_haut_attention, seuil_haut_critique (nullable si non applicable, par exemple pas de seuil bas pour le vent). Valeurs par défaut PROPOSÉES (à valider avec les personnes 1 et 3, à afficher comme telles dans l'interface) :
   - température : attention <= 5 °C ou >= 32 °C ; critique <= -5 °C ou >= 38 °C
   - humidité : attention <= 20 % ou >= 85 % ; critique <= 10 % ou >= 95 %
   - vent : attention >= 40 km/h ; critique >= 60 km/h
   Prévoir la validation : critique plus extrême qu'attention, bas < haut. Chaque seuil enregistre qui l'a modifié et quand (champ libre "modifie_par", horodatage).
   - evaluerNiveau(mesure, valeur) : retourne NiveauEnv et le seuil dépassé.

6. Événements pour la personne 3 (réutiliser EvenementService, mêmes règles anti-doublon : un événement uniquement au CHANGEMENT de niveau pour chaque mesure) :
   - Types : environnement_temperature_haute, environnement_temperature_basse, environnement_humidite_haute, environnement_humidite_basse, environnement_vent_fort, environnement_retour_normal, environnement_donnees_obsoletes
   - Gravités : "attention" ou "critique" selon le seuil franchi, "info" pour le retour à la normale, "attention" pour des données devenues obsolètes
   - environnement_donnees_obsoletes est émis une seule fois quand la fraîcheur passe à "obsolete" (et un événement "info" quand elle redevient "a_jour")
   - Format, compatible avec les événements des parties 4 à 6 :
     {
       "id": "EVT-xxx", "horodatage": "...", "sortie_id": "...",
       "type": "environnement_vent_fort",
       "mesure": "vent_kmh", "valeur": 52.0, "unite": "km/h",
       "seuil_declenche": 40.0, "niveau": "attention",
       "gravite": "attention",
       "releve_id": "ENV-012", "source": "simulation",
       "fraicheur": "a_jour",
       "description": "Valeur SIMULÉE : vent au-dessus du seuil d'attention",
       "simulation": true
     }
   - Les événements sont stockés dans data/evenements_pole3.json, ajoutés au journal de la sortie, et récupérés par getEvenementsNonTraites() / marquerCommeTraite() existants.

7. Sauvegarde adaptée (mécanisme demandé par le cahier des charges) :
   - Relevés dans data/environnement/releves_AAAA-MM-JJ.json (un fichier par jour) pour garder des fichiers petits et des écritures rapides, avec file_put_contents + LOCK_EX.
   - Un fichier data/environnement/dernier_releve.json contenant la dernière valeur connue (mis à jour à chaque relevé valide, jamais écrasé en cas d'échec d'actualisation).
   - Création automatique des dossiers et fichiers, gestion d'un JSON corrompu (message d'erreur, sauvegarde du fichier fautif en .bak, pas de plantage).
   - Rétention configurable (par défaut 30 jours) : une méthode purgerAnciensReleves() supprime les fichiers plus anciens que la rétention, appelée à la demande depuis une page d'administration (pas de tâche planifiée requise).
   - Limite par fichier journalier (par exemple 2000 relevés) avec message clair si dépassée.
   - Données de démonstration : 48 relevés simulés sur les dernières 24 h (un toutes les 30 minutes), cohérents avec le cycle jour/nuit, un épisode de vent fort pour illustrer un événement, tous marqués "simulation". Ne les générer que si aucun relevé n'existe.

8. Intégration avec les parties précédentes :
   - Dans evaluerDepart (partie 3) : avertissement (non bloquant) si le niveau environnemental actuel est "attention", et élément BLOQUANT pour un départ normal si un niveau "critique" est actif ; le départ forcé avec justification de la partie 3 reste possible. Ajouter aussi un avertissement si les données sont "obsolete" ou "inconnue" ("conditions météo non vérifiées").
   - Le CH2019 (partie 6) : ses capteurs simulés de température et d'humidité doivent rester cohérents avec le dernier relevé d'environnement (lire la valeur du module environnement plutôt que générer une valeur indépendante), pour éviter deux températures différentes à l'écran.
   - Au statut "terminee" ou "interrompue" d'une sortie, associer à l'historique un résumé environnemental de la période de la sortie (min, max, moyenne, événements déclenchés), calculé à partir des relevés conservés.

9. Pages web (même style que les parties précédentes) :
   - environnement.php : cartes pour température, humidité et vent avec valeur, unité, horodatage de mise à jour, badge de niveau (vert/orange/rouge), badge de fraîcheur et badge de source ("SIMULATION", "saisie manuelle", "météo externe"). Si la fraîcheur n'est plus "a_jour" : message visible "Dernière valeur connue du [date et heure] : données non actualisées". Si le réseau est indisponible : message "Réseau indisponible : dernière valeur connue conservée".
   - Boutons : "Actualiser", "Simuler un réseau indisponible / le rétablir", "Simuler un épisode météo (chaleur, froid, vent fort)", "Saisir un relevé manuellement" (formulaire avec validation).
   - environnement_historique.php : tableau des relevés avec filtre par période et statistiques (min, max, moyenne et nombre de relevés), plus un graphique simple en SVG généré côté serveur (sans bibliothèque externe) pour la température du jour, avec les zones de seuil visibles.
   - seuils_environnement.php : formulaire de modification des seuils avec validation, affichage de la mention "seuils par défaut proposés, à valider avec les pôles 1 et 3", date et auteur de la dernière modification.
   - Dans sortie.php : résumé environnemental (température, vent, niveau global, fraîcheur) avec lien vers environnement.php.
   - Bandeau permanent : "MODE SIMULATION : valeurs météo fictives, aucune source réelle connectée". Protection XSS (htmlspecialchars), validation côté serveur.

10. API pour les autres pôles :
   - public/api_environnement.php : renvoie le dernier relevé avec fraîcheur, niveaux et seuils actifs en JSON (Content-Type: application/json). Si aucun relevé n'existe : code 200 avec "disponible": false (et non une valeur inventée).
   - public/api_environnement_historique.php?debut=...&fin=...&limite=... : renvoie les relevés
   - Les événements restent récupérés par public/api_evenements.php?non_traites=1 (partie 4)

FORMAT JSON PARTAGÉ (contrat de données)
{
  "disponible": true,
  "releve": {
    "id": "ENV-048",
    "lieu": "Camp de base (fictif)",
    "temperature_c": 27.5,
    "humidite_pourcent": 48.0,
    "vent_kmh": 18.0,
    "horodatage": "2026-12-10T10:00:00",
    "source": "simulation"
  },
  "fraicheur": "a_jour",
  "age_minutes": 4,
  "reseau_disponible": true,
  "niveaux": {"temperature_c": "normal", "humidite_pourcent": "normal", "vent_kmh": "normal"},
  "seuils": {
    "temperature_c": {"bas_attention": 5, "bas_critique": -5, "haut_attention": 32, "haut_critique": 38},
    "humidite_pourcent": {"bas_attention": 20, "bas_critique": 10, "haut_attention": 85, "haut_critique": 95},
    "vent_kmh": {"haut_attention": 40, "haut_critique": 60}
  },
  "simulation": true
}
Le format doit être produit par des méthodes toArray() centralisées pour être facile à modifier si les pôles 1 et 3 demandent un changement. Unités fixes : °C, %, km/h.

CONTRAINTES
- Code simple, lisible, commenté en français, classes et fonctions courtes.
- Ne jamais inventer une mesure : toute valeur est soit simulée, soit saisie, soit issue d'une source externe, et la source est toujours indiquée.
- Une valeur manquante reste null ; jamais de valeur par défaut présentée comme réelle.
- Réutiliser les classes des parties 1 à 6 sans les casser ; indiquer précisément les fichiers modifiés.
- Gérer les erreurs (valeur hors limites, JSON corrompu, réseau indisponible, seuils incohérents).
- Fonctionne avec : php -S localhost:8000 -t pole2/public

LIVRABLE
Le code complet des fichiers nouveaux ou modifiés (en indiquant clairement lesquels), la liste des pages et routes, un exemple de réponse JSON de api_environnement.php et d'un événement "environnement_vent_fort", et un court scénario de test :
1) actualiser plusieurs fois et vérifier la cohérence des valeurs simulées ;
2) simuler un épisode de vent fort et constater un seul événement pour la personne 3, puis le retour à la normale ;
3) simuler un réseau indisponible, constater que la dernière valeur est conservée, signalée comme non actualisée, puis l'événement "données obsolètes" ;
4) rétablir le réseau et vérifier le retour à "a_jour" ;
5) modifier un seuil et constater son effet sur le niveau affiché.
