# Suivi physiologique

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
