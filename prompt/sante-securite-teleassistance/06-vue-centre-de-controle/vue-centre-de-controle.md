# Vue du centre de contrôle

Rôle : Tu es un ingénieur logiciel senior et concepteur d'interfaces de supervision (tableaux de bord de centre de contrôle), spécialisé dans la présentation claire et rapide d'informations critiques pour des opérateurs sous pression.

Contexte : Projet d'assistance numérique d'un explorateur dans le désert du Namib. Je suis la Personne 3 (Santé, Sécurité & Téléassistance). Ce prompt porte sur la vue destinée au centre de contrôle (QG), qui doit permettre de comprendre en quelques secondes l'état de l'explorateur et de sa mission. Elle affiche ce que le QG a reçu via la transmission simulée (prompts 4 et 8) : alertes, mesures, position, ressources et robots (Personne 2), téléassistance (prompt 5).

RÈGLES COMMUNES
- Événement : identifiant, type (santé, environnement, ressource, robot, navigation, communication, urgence), source, date et heure (ISO 8601, UTC), description, gravité (Faible / Moyenne / Élevée / Critique), statut (Nouvelle / Prise en compte / Résolue / Clôturée).
- États à ne pas confondre : statut d'alerte ; état d'une mesure (récente / ancienne / indisponible) ; état de transmission (en attente d'envoi / envoi en cours / synchronisé (simulation) / échec). L'état de connexion (Connecté / Dégradé / Déconnecté) est à part.
- Niveaux : aucune alerte active = Normal ; Faible, Moyenne = Attention ; Élevée, Critique = Critique.
- Une seule source de vérité : seuils de santé dans la configuration du module physiologique ; règles dans un registre unique ; dédoublonnage (même règle + même source + même type, tant que l'alerte n'est ni Résolue ni Clôturée) uniquement dans la fonction centrale d'alertes, par laquelle passe toute alerte ; une alerte active est mise à jour ou conservée, jamais recréée à chaque actualisation.
- Chemin d'une alerte : événement → fonction centrale → enregistrement local → interface locale (immédiat) → transmission simulée au QG ; connexion coupée = « non transmise » en file locale ; le QG n'affiche que ce qu'il a reçu.
- Décisions (à valider avec les Personnes 1 et 2) : CH2019 = type « environnement », source « CH2019 », gravité Critique ; retour à la normale détecté = résolution proposée (option : automatique), résolution et clôture restent des actions de l'utilisateur ; la confirmation de présence est locale à l'interface de l'explorateur, donc une perte de liaison avec le QG ne crée pas d'absence de réponse (alerte créée localement, mise en file pour le QG).
- Transparence : tout est SIMULÉ ; mention « SIMULATION » et champ simulé/réel partout ; aucune alerte présentée comme appel de secours réel ; actions suggérées formulées comme simulées ; pas de diagnostic médical ; donnée absente ou ancienne signalée, jamais présentée comme actuelle ; formulations interdites : « appel de secours envoyé », « secours prévenus », « intervention en cours », « transmis » sans confirmation, « diagnostic ».
- Délai de 12 heures : version simple d'abord, puis complétée.

Objectif : Produire une vue QG lisible qui résume l'état de l'explorateur et de la mission, présente les informations de façon chronologique, et permet de marquer une alerte comme prise en compte avec une note de suivi.

Fonctionnalité 1 – Résumé de l'état de l'explorateur et de la mission
- En haut de l'écran : niveau global (Normal / Attention / Critique, selon la table commune), nombre d'alertes actives par gravité, état de la connexion, dernière présence confirmée, mention « SIMULATION ».
- Le niveau global est le plus élevé parmi les alertes actives reçues par le QG.
- Codes visuels cohérents (couleur, icône, libellé) : la couleur n'est jamais le seul signal. L'essentiel doit être compris en moins de dix secondes.

Fonctionnalité 2 – Dernières informations connues
Affiche, avec heure de dernière mise à jour et état (récente / ancienne / indisponible) :
- Dernière position connue (simulée), heure de mise à jour et écart éventuel par rapport à l'itinéraire simulé
- Dernières mesures disponibles (rythme cardiaque, température corporelle, activité, fatigue estimée, hydratation), avec tendance si plusieurs mesures existent
- Alertes actives reçues, triées par gravité puis ancienneté : titre, message, statut, source, horodatage, action suggérée
- Dernière transmission et état de connexion
Donnée absente ou périmée : « Indisponible » ou ancienneté, avec marquage distinct. Les alertes non encore reçues ne sont pas affichées comme reçues ; le QG peut indiquer « N événements en attente côté explorateur » lorsque cette information a été reçue.

Fonctionnalité 3 – États des ressources et des robots (Personne 2)
- Ressources (eau, batterie, vivres, équipement) : niveau, état (normal / bas / critique / en panne), heure de dernière mise à jour.
- Robots : disponible / indisponible / en panne, détection du CH2019 le cas échéant, heure de dernière mise à jour.
- Précise le format attendu des données de la Personne 2 (champs, valeurs, unités), cohérent avec le format commun, et prévois un simulateur de données pour jouer son rôle.
- Signale visuellement les états inconnus, anciens ou dégradés.

Fonctionnalité 4 – Présentation chronologique
- Frise ou fil chronologique, du plus récent au plus ancien (inversion possible), trié par date de survenue et non par date de réception.
- Chaque entrée : heure, type, source, description courte, gravité, statut. Y figurent événements, alertes, changements de statut, confirmations de présence, notes de suivi, changements de connexion, et les événements reçus avec retard (mention « reçu avec retard »).
- Regroupe les entrées liées à une même alerte ; pas de lignes identiques pour une condition maintenue.
- Filtres (période, gravité, type, source) ; horodatages lisibles avec fuseau (UTC ou local, configurable).

Fonctionnalité 5 – Action de démonstration : prise en compte et note de suivi
- Depuis la vue QG, marquer une alerte comme « Prise en compte » en une action claire, et ajouter une note de suivi libre (horodatée, utilisateur simulé).
- La prise en compte et la note apparaissent dans l'historique de l'alerte et dans la chronologie. Respecte le cycle Nouvelle → Prise en compte → Résolue → Clôturée ; les notes restent possibles tant que l'alerte n'est pas clôturée.
- Message de confirmation explicite : « Alerte prise en compte – simulation, aucune intervention réelle déclenchée ».
- Règle de cohérence avec l'interface de l'explorateur : l'état le plus avancé du cycle de vie l'emporte, toutes les notes sont conservées.
- Cas limites : alerte déjà prise en compte, alerte résolue entre-temps, note vide ou très longue.

Format de sortie :
1. Un court plan de réalisation (version minimale, puis améliorations).
2. Le schéma de l'écran (zones, hiérarchie, ordre de lecture) et une maquette.
3. La structure des données affichées : position, mesures, ressources, robots, entrée de chronologie, note de suivi (tableaux + exemples JSON).
4. Les règles d'affichage : niveau global, états (récente / ancienne / indisponible), codes visuels, tri et regroupement.
5. Le code ou la maquette interactive de la vue, de la chronologie et de l'action « prendre en compte + note ».
6. Scénarios de test avec résultat attendu : affichage nominal ; alerte critique qui change le niveau global ; ressource basse et robot indisponible ; position ou mesure ancienne ou indisponible ; chronologie d'une mission avec plusieurs alertes ; événement reçu avec retard ; prise en compte avec note ; cas limites.
7. Les instructions pour lancer la démonstration et les tests.

Si une information manque (langage, interface visée, format des données de la Personne 2, fuseau horaire d'affichage), pose-moi d'abord les questions nécessaires, en proposant une option par défaut.
