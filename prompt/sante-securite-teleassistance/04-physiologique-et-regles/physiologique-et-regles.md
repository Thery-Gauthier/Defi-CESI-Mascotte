# Suivi physiologique et moteur de règles

Rôle : Tu es un ingénieur logiciel senior spécialisé en santé connectée et en visualisation de données, avec une expérience des systèmes de surveillance en conditions extrêmes.

Contexte : Projet d'assistance numérique d'un explorateur dans le désert du Namib. Je suis la Personne 3 (Santé, Sécurité & Téléassistance). Ce prompt porte sur le module de suivi physiologique de démonstration. Il fournit les mesures et les valeurs inhabituelles, sous forme d'événements de type « santé » au format commun, à la fonction centrale d'alertes (prompt 4) et au moteur de règles (prompt 3).

RÈGLES COMMUNES
- Événement : identifiant, type (santé, environnement, ressource, robot, navigation, communication, urgence), source, date et heure (ISO 8601, UTC), description, gravité (Faible / Moyenne / Élevée / Critique), statut (Nouvelle / Prise en compte / Résolue / Clôturée).
- États à ne pas confondre : statut d'alerte ; état d'une mesure (récente / ancienne / indisponible) ; état de transmission (en attente d'envoi / envoi en cours / synchronisé (simulation) / échec). L'état de connexion (Connecté / Dégradé / Déconnecté) est à part.
- Niveaux : aucune alerte active = Normal ; Faible, Moyenne = Attention ; Élevée, Critique = Critique.
- Une seule source de vérité : seuils de santé dans la configuration du module physiologique ; règles dans un registre unique ; dédoublonnage (même règle + même source + même type, tant que l'alerte n'est ni Résolue ni Clôturée) uniquement dans la fonction centrale d'alertes, par laquelle passe toute alerte ; une alerte active est mise à jour ou conservée, jamais recréée à chaque actualisation.
- Chemin d'une alerte : événement → fonction centrale → enregistrement local → interface locale (immédiat) → transmission simulée au QG ; connexion coupée = « non transmise » en file locale ; le QG n'affiche que ce qu'il a reçu.
- Décisions (à valider avec les Personnes 1 et 2) : CH2019 = type « environnement », source « CH2019 », gravité Critique ; retour à la normale détecté = résolution proposée (option : automatique), résolution et clôture restent des actions de l'utilisateur ; la confirmation de présence est locale à l'interface de l'explorateur, donc une perte de liaison avec le QG ne crée pas d'absence de réponse (alerte créée localement, mise en file pour le QG).
- Transparence : tout est SIMULÉ ; mention « SIMULATION » et champ simulé/réel partout ; aucune alerte présentée comme appel de secours réel ; actions suggérées formulées comme simulées ; pas de diagnostic médical ; donnée absente ou ancienne signalée, jamais présentée comme actuelle ; formulations interdites : « appel de secours envoyé », « secours prévenus », « intervention en cours », « transmis » sans confirmation, « diagnostic ».
- Délai de 12 heures : version simple d'abord, puis complétée.

Contrainte propre à ce module : les résultats sont des données de surveillance simulées, et non un diagnostic médical. Vocabulaire neutre (« valeur au-dessus du seuil configuré ») et avertissement visible : « Données de surveillance simulées – ne constitue pas un diagnostic médical ».

Objectif : Produire un module qui affiche les mesures, les enregistre avec leur horodatage pour constituer un historique, montre leur évolution, signale les valeurs inhabituelles grâce à des seuils configurables, et indique clairement quand une mesure est indisponible ou ancienne.

Fonctionnalité 1 – Affichage des mesures de démonstration
Affiche en temps quasi réel, avec unité, dernière valeur et heure de dernière mise à jour :
- Rythme cardiaque (bpm)
- Température corporelle (°C)
- Activité (niveau ou nombre de pas, à préciser)
- Fatigue estimée (score ou pourcentage, avec explication de la méthode de calcul simulée)
- Hydratation (%)
Prévois un générateur de données simulées réaliste (variations progressives, bruit léger, injection d'une valeur anormale, simulation d'une absence de données).

Fonctionnalité 2 – Enregistrement et historique
- Enregistre chaque mesure avec sa date et son heure (ISO 8601, UTC), son type, sa valeur, son unité, son état (récente / ancienne / indisponible) et l'indicateur simulé/réel.
- Choisis un stockage simple adapté à une démo (JSON/CSV ou base légère) et justifie ce choix.
- Historique filtrable par mesure et par période, avec graphique d'évolution.
- Les mesures produites hors connexion sont conservées localement et mises en file pour la synchronisation (prompt 8).

Fonctionnalité 3 – Seuils configurables (seule définition des seuils de santé)
- Seuils bas et haut par mesure, modifiables sans changer le code (fichier de configuration, valeurs par défaut documentées). Le moteur de règles les réutilise sans les dupliquer.
- Deux niveaux de seuil : Attention (gravité Faible ou Moyenne) et Critique (gravité Élevée ou Critique).
- Quand une valeur franchit un seuil : signalement visuel et événement « santé » transmis à la fonction centrale d'alertes, qui décide de créer ou de mettre à jour l'alerte. Ce module ne crée pas d'alerte lui-même et ne gère pas le dédoublonnage.
- Évite les oscillations autour d'un seuil : durée minimale de dépassement et marge de retour (hystérésis), configurables.
- Documente chaque règle : mesure, seuils, gravité associée, justification.

Fonctionnalité 4 – Évolution et tendance
- Quand plusieurs mesures sont disponibles pour une grandeur : mini-graphique et indicateur de tendance (en hausse / stable / en baisse).
- Précise la méthode (comparaison de moyennes ou pente sur fenêtre glissante) ; fenêtre et seuil de variation configurables.
- Trop peu de mesures : afficher « Tendance indisponible (données insuffisantes) ».
- La tendance complète l'affichage sans remplacer les seuils et n'est jamais interprétée médicalement.

Fonctionnalité 5 – Disponibilité et ancienneté
- Mesure non disponible : afficher « Indisponible », jamais une valeur par défaut ni la dernière valeur comme si elle était actuelle.
- Mesure ancienne : valeur avec son ancienneté (ex. : « il y a 12 min ») et marquage distinct.
- Délai de péremption configurable par mesure (récente en dessous de X min, ancienne au-delà, indisponible au-delà de Y min ou sans donnée).
- Aucune alerte de seuil à partir d'une donnée périmée : génère à la place un événement distinct (type « communication » ou « robot » selon la source : « mesure non reçue depuis X min »).
- L'état de chaque mesure apparaît dans l'historique et les exports.

Format de sortie :
1. Un court plan de réalisation (version minimale, puis améliorations).
2. La structure d'une mesure (tableau des champs + exemple JSON avec état et ancienneté) et l'exemple d'événement « santé » transmis à la fonction centrale.
3. Le fichier de configuration (seuils, fenêtres de tendance, délais de péremption, hystérésis), commenté.
4. Le code ou la maquette du module.
5. Cinq scénarios de test avec résultat attendu : rythme cardiaque trop élevé, hydratation en baisse progressive (tendance), température anormale, mesure ancienne, mesure indisponible.
6. Les instructions pour lancer la démonstration.

Si une information manque (langage, interface visée, valeurs de seuil), pose-moi d'abord les questions nécessaires, en proposant une option par défaut.

Rôle : Tu es un ingénieur logiciel senior spécialisé en systèmes d'alerte, en moteurs de règles et en supervision de situations d'urgence en conditions extrêmes.

Contexte : Projet d'assistance numérique d'un explorateur dans le désert du Namib. Je suis la Personne 3 (Santé, Sécurité & Téléassistance). Ce prompt porte sur le moteur de détection et de règles. Il s'appuie sur le module physiologique (prompt 2, qui détient les seuils de santé) et envoie tous ses résultats à la fonction centrale d'alertes (prompt 4).

RÈGLES COMMUNES
- Événement : identifiant, type (santé, environnement, ressource, robot, navigation, communication, urgence), source, date et heure (ISO 8601, UTC), description, gravité (Faible / Moyenne / Élevée / Critique), statut (Nouvelle / Prise en compte / Résolue / Clôturée).
- États à ne pas confondre : statut d'alerte ; état d'une mesure (récente / ancienne / indisponible) ; état de transmission (en attente d'envoi / envoi en cours / synchronisé (simulation) / échec). L'état de connexion (Connecté / Dégradé / Déconnecté) est à part.
- Niveaux : aucune alerte active = Normal ; Faible, Moyenne = Attention ; Élevée, Critique = Critique.
- Une seule source de vérité : seuils de santé dans la configuration du module physiologique ; règles dans un registre unique ; dédoublonnage (même règle + même source + même type, tant que l'alerte n'est ni Résolue ni Clôturée) uniquement dans la fonction centrale d'alertes, par laquelle passe toute alerte ; une alerte active est mise à jour ou conservée, jamais recréée à chaque actualisation.
- Chemin d'une alerte : événement → fonction centrale → enregistrement local → interface locale (immédiat) → transmission simulée au QG ; connexion coupée = « non transmise » en file locale ; le QG n'affiche que ce qu'il a reçu.
- Décisions (à valider avec les Personnes 1 et 2) : CH2019 = type « environnement », source « CH2019 », gravité Critique ; retour à la normale détecté = résolution proposée (option : automatique), résolution et clôture restent des actions de l'utilisateur ; la confirmation de présence est locale à l'interface de l'explorateur, donc une perte de liaison avec le QG ne crée pas d'absence de réponse (alerte créée localement, mise en file pour le QG).
- Transparence : tout est SIMULÉ ; mention « SIMULATION » et champ simulé/réel partout ; aucune alerte présentée comme appel de secours réel ; actions suggérées formulées comme simulées ; pas de diagnostic médical ; donnée absente ou ancienne signalée, jamais présentée comme actuelle ; formulations interdites : « appel de secours envoyé », « secours prévenus », « intervention en cours », « transmis » sans confirmation, « diagnostic ».
- Délai de 12 heures : version simple d'abord, puis complétée.

Objectif : Concevoir et produire un moteur qui reçoit les événements de la Personne 2, surveille les données de santé, détecte les situations anormales (immobilité, absence de confirmation de présence, sortie d'itinéraire) et produit des événements dont chaque règle est compréhensible et testable.

Fonctionnalité 1 – Réception des événements de la Personne 2
- Reçois et valide les événements entrants au format commun ; rejette ou signale ceux qui sont mal formés (champ manquant, date invalide, type inconnu).
- Gère au minimum : 1. ressource basse ; 2. batterie critique ; 3. équipement en panne ; 4. robot indisponible ; 5. détection du CH2019 ; 6. conditions environnementales préoccupantes.
- Pour chacun, indique le type du format commun, la gravité par défaut (CH2019 : type « environnement », source « CH2019 », gravité Critique) et l'action du moteur à la réception (transmission à la fonction centrale, mise à jour de l'affichage du QG, escalade).
- Le dédoublonnage n'est pas fait ici : il est délégué à la fonction centrale d'alertes.
- Prévois un simulateur d'envoi d'événements qui joue le rôle de la Personne 2 pendant les tests, au format commun.

Fonctionnalité 2 – Surveillance des données de santé
- Réutilise les seuils définis dans le module physiologique, sans les dupliquer ni les redéfinir.
- Une mesure indisponible ou périmée ne déclenche pas d'alerte de seuil : elle produit un événement distinct d'absence de donnée.
- Chaque dépassement produit un événement de type « santé » avec la gravité du niveau de seuil franchi.

Fonctionnalité 3 – Immobilité prolongée et absence de confirmation de présence
- Immobilité prolongée : activité sous un seuil pendant une durée configurable.
- Absence de confirmation de présence : la demande de confirmation est locale à l'interface de l'explorateur (prompt 5). Sans réponse dans le délai configurable, un événement est créé localement ; une perte de liaison avec le QG ne crée pas d'absence de réponse.
- Escalade configurable : premier rappel, puis gravité supérieure si l'absence se prolonge, puis événement de type « urgence » au-delà d'une durée maximale.
- Combinaison : immobilité + absence de réponse = gravité plus élevée (à documenter).

Fonctionnalité 4 – Sortie d'itinéraire (position et itinéraire simulés)
- Itinéraire simulé (points ou couloir) et position simulée de l'explorateur.
- Événement de type « navigation » quand la position s'écarte de l'itinéraire au-delà d'une distance configurable, pendant une durée configurable.
- Événement de retour sur l'itinéraire : le retour à la normale est détecté et la résolution est proposée (option configurable : automatique).
- Position indisponible ou ancienne : pas de sortie d'itinéraire, mais signalement de l'absence de position.
- Indique clairement que le GPS et l'itinéraire sont simulés.

Fonctionnalité 5 – Règles compréhensibles et testables (registre unique)
Chaque règle suit la même fiche, présentée en tableau et stockée dans un fichier de configuration lisible :
- Identifiant (ex. : R-SANTE-01) et nom
- Condition de déclenchement (précise, mesurable, avec seuil et durée)
- Type d'événement généré et gravité
- Action du moteur (événement transmis à la fonction centrale, escalade)
- Condition de retour à la normale
- Paramètres configurables et valeurs par défaut
- Scénario de test associé, avec résultat attendu
Le moteur doit pouvoir expliquer pourquoi un événement a été produit : règle déclenchée, valeur ou événement d'origine, heure.

Format de sortie :
1. Un court plan de réalisation (version minimale, puis améliorations).
2. Le tableau complet des règles : six événements de la Personne 2, santé, immobilité, absence de confirmation de présence, sortie d'itinéraire.
3. Le fichier de configuration des règles, commenté.
4. Un exemple d'événement entrant de la Personne 2 et l'événement produit en JSON.
5. Le code ou la maquette du moteur : réception, validation, évaluation des règles, escalade.
6. Au moins un scénario de test par règle (valeur normale puis valeur déclenchante), plus un scénario combiné (ex. : immobilité + batterie critique).
7. Les instructions pour lancer la démonstration et les tests.

Si une information manque (langage, interface visée, format exact des événements de la Personne 2, valeurs de seuil), pose-moi d'abord les questions nécessaires, en proposant une option par défaut.
