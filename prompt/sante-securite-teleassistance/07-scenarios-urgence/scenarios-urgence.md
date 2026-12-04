# Scénarios d'urgence

Rôle : Tu es un ingénieur logiciel senior spécialisé en tests de systèmes d'alerte et en scénarios de démonstration pour des systèmes de supervision en conditions extrêmes.

Contexte : Projet d'assistance numérique d'un explorateur dans le désert du Namib. Je suis la Personne 3 (Santé, Sécurité & Téléassistance). Ce prompt porte sur les six scénarios d'urgence qui démontrent le fonctionnement de bout en bout du système : module physiologique (prompt 2), moteur de règles (3), fonction centrale d'alertes (4), téléassistance (5), vue QG (6), mode hors connexion (8).

RÈGLES COMMUNES
- Événement : identifiant, type (santé, environnement, ressource, robot, navigation, communication, urgence), source, date et heure (ISO 8601, UTC), description, gravité (Faible / Moyenne / Élevée / Critique), statut (Nouvelle / Prise en compte / Résolue / Clôturée).
- États à ne pas confondre : statut d'alerte ; état d'une mesure (récente / ancienne / indisponible) ; état de transmission (en attente d'envoi / envoi en cours / synchronisé (simulation) / échec). L'état de connexion (Connecté / Dégradé / Déconnecté) est à part.
- Niveaux : aucune alerte active = Normal ; Faible, Moyenne = Attention ; Élevée, Critique = Critique.
- Une seule source de vérité : seuils de santé dans la configuration du module physiologique ; règles dans un registre unique ; dédoublonnage (même règle + même source + même type, tant que l'alerte n'est ni Résolue ni Clôturée) uniquement dans la fonction centrale d'alertes, par laquelle passe toute alerte ; une alerte active est mise à jour ou conservée, jamais recréée à chaque actualisation.
- Chemin d'une alerte : événement → fonction centrale → enregistrement local → interface locale (immédiat) → transmission simulée au QG ; connexion coupée = « non transmise » en file locale ; le QG n'affiche que ce qu'il a reçu.
- Décisions (à valider avec les Personnes 1 et 2) : CH2019 = type « environnement », source « CH2019 », gravité Critique ; retour à la normale détecté = résolution proposée (option : automatique), résolution et clôture restent des actions de l'utilisateur ; la confirmation de présence est locale à l'interface de l'explorateur, donc une perte de liaison avec le QG ne crée pas d'absence de réponse (alerte créée localement, mise en file pour le QG).
- Transparence : tout est SIMULÉ ; mention « SIMULATION » et champ simulé/réel partout ; aucune alerte présentée comme appel de secours réel ; actions suggérées formulées comme simulées ; pas de diagnostic médical ; donnée absente ou ancienne signalée, jamais présentée comme actuelle ; formulations interdites : « appel de secours envoyé », « secours prévenus », « intervention en cours », « transmis » sans confirmation, « diagnostic ».
- Délai de 12 heures : version simple d'abord, puis complétée.

Objectif : Concevoir six scénarios déclenchables à la demande, rejouables et vérifiables, avec pour chacun les données d'entrée, le déroulement, les résultats observables et les critères de réussite.

Scénario 1 – Serpent
Le CH2019 détecte un serpent, l'événement est transmis, une alerte de sécurité apparaît et la position connue est jointe.
- Entrée : détection du CH2019 (type « environnement », source « CH2019 », gravité Critique), horodatage et position simulée.
- Attendu : alerte de sécurité avec titre, message compréhensible, gravité, source, horodatage et action suggérée simulée ; position connue et heure de sa dernière mise à jour jointes ; alerte visible immédiatement dans l'interface locale, puis dans la vue QG et sa chronologie une fois transmise ; notification visuelle.
- Cas particulier : position indisponible ou ancienne (la mention est affichée, aucune position périmée n'est présentée comme actuelle).

Scénario 2 – Absence de réponse
L'explorateur ne confirme pas sa présence, le système crée une alerte et le QG reçoit les dernières informations disponibles.
- Déroulement : demande de confirmation, délai de démonstration écoulé sans réponse.
- Attendu : événement d'absence de réponse, alerte avec escalade configurable ; récapitulatif joint (position, dernière activité, mesures disponibles, état des ressources et des robots, alertes actives, dernière présence confirmée) avec horodatages ; pas de doublon aux actualisations suivantes.
- Cas : confirmation tardive qui propose la résolution ; combinaison avec immobilité prolongée (gravité supérieure) ; absence de réponse pendant une déconnexion (alerte créée localement, mise en file pour le QG).

Scénario 3 – Santé
Une mesure dépasse le seuil configuré, le système affiche une alerte et conserve la mesure qui l'a déclenchée.
- Déroulement : injection d'une valeur anormale (rythme cardiaque, température corporelle ou hydratation).
- Attendu : alerte « santé » de niveau Attention ou Critique selon le seuil franchi ; mesure déclenchante (valeur, unité, horodatage, seuil franchi, règle) conservée dans l'alerte et l'historique ; formulation neutre, sans diagnostic ; retour à la normale détecté avec résolution proposée.
- Cas : mesure indisponible ou périmée (aucune alerte de seuil, événement d'absence de donnée) ; valeur qui oscille autour du seuil (une seule alerte active, mise à jour).

Scénario 4 – Ressources
Une réserve d'eau ou une batterie passe sous le seuil convenu, une alerte est créée et l'action recommandée est affichée.
- Entrée : ressource basse ou batterie critique transmise par la Personne 2, avec niveau et seuil convenu.
- Attendu : alerte de type « ressource », gravité selon le seuil, action recommandée affichée et formulée comme simulée (ex. : « Réduire la consommation (simulation) »), état de la ressource mis à jour dans la vue QG.
- Cas : deux seuils successifs (basse puis critique) : l'alerte existante est mise à jour, pas de seconde alerte.

Scénario 5 – Panne robot
Un robot devient indisponible, l'événement est affiché et transmis au QG.
- Entrée : robot indisponible ou équipement en panne, transmis par la Personne 2.
- Attendu : événement affiché dans l'interface locale, alerte associée, état du robot mis à jour dans la vue QG après transmission, événement dans la chronologie avec son état de transmission, action suggérée simulée.
- Cas : retour du robot à l'état disponible (résolution proposée) ; état du robot ancien ou inconnu.

Scénario 6 – Perte de connexion
La liaison est interrompue, l'interface indique que les transmissions ne sont plus en temps réel et les événements sont mis en attente.
- Déroulement : coupure simulée de la liaison avec le QG pendant que d'autres événements surviennent.
- Attendu : état de connexion et bandeau « Transmissions non temps réel » ; événement de type « communication » ; événements et alertes enregistrés localement avec l'état de transmission « en attente d'envoi » ; la confirmation de présence continue de fonctionner localement ; au retour de la liaison, synchronisation simulée dans l'ordre chronologique, sans perte ni doublon, puis état « synchronisé (simulation) » seulement après confirmation.
- Cas : coupure pendant un autre scénario (ex. : serpent), puis retour de la liaison.

Exigences transverses :
- Chaque scénario est déclenchable depuis un panneau de démonstration et réinitialisable ; possibilité d'enchaîner plusieurs scénarios pour produire une chronologie de mission.
- Fiche identique pour chaque scénario : identifiant, objectif, pré-conditions, données d'entrée, étapes, résultats attendus (alerte, message, gravité, action suggérée, affichage local, transmission au QG, historique), critères de réussite et d'échec, cas particuliers, méthode de vérification.
- Les événements de la Personne 2 sont produits par un simulateur au format commun.

Format de sortie :
1. Un court plan de réalisation (version minimale, puis améliorations).
2. Un tableau récapitulatif des six scénarios (déclencheur, événement, type, gravité attendue, alerte attendue, action suggérée, affichage local et QG).
3. La fiche détaillée de chaque scénario, avec les événements d'entrée en JSON.
4. Le jeu de données ou la configuration qui permet de lancer chaque scénario.
5. Le code ou la maquette du panneau de démonstration : lancement, réinitialisation, enchaînement, résultats attendus et observés.
6. Une checklist de validation des six scénarios (mentions de simulation, absence de doublons, absence de diagnostic médical, absence de fausse promesse de secours, absence de fausse transmission réussie).
7. Les instructions pour lancer la démonstration.

Si une information manque (langage, interface visée, seuils convenus pour l'eau et la batterie, format des événements du CH2019), pose-moi d'abord les questions nécessaires, en proposant une option par défaut.
