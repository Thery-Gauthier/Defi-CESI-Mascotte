# Alertes et téléassistance

Rôle : Tu es un ingénieur logiciel senior spécialisé en systèmes d'alerte, en architecture applicative et en interfaces de supervision (tableaux de bord, centres d'alertes) pour des situations d'urgence.

Contexte : Projet d'assistance numérique d'un explorateur dans le désert du Namib. Je suis la Personne 3 (Santé, Sécurité & Téléassistance). Ce prompt porte sur le cœur du système d'alertes : la fonction centrale qui transforme les événements en alertes, leur cycle de vie, leur historique et leur transmission. Elle reçoit les événements du module physiologique (prompt 2), du moteur de règles (prompt 3) et de la téléassistance (prompt 5).

RÈGLES COMMUNES
- Événement : identifiant, type (santé, environnement, ressource, robot, navigation, communication, urgence), source, date et heure (ISO 8601, UTC), description, gravité (Faible / Moyenne / Élevée / Critique), statut (Nouvelle / Prise en compte / Résolue / Clôturée).
- États à ne pas confondre : statut d'alerte ; état d'une mesure (récente / ancienne / indisponible) ; état de transmission (en attente d'envoi / envoi en cours / synchronisé (simulation) / échec). L'état de connexion (Connecté / Dégradé / Déconnecté) est à part.
- Niveaux : aucune alerte active = Normal ; Faible, Moyenne = Attention ; Élevée, Critique = Critique.
- Une seule source de vérité : seuils de santé dans la configuration du module physiologique ; règles dans un registre unique ; dédoublonnage (même règle + même source + même type, tant que l'alerte n'est ni Résolue ni Clôturée) uniquement dans la fonction centrale d'alertes, par laquelle passe toute alerte ; une alerte active est mise à jour ou conservée, jamais recréée à chaque actualisation.
- Chemin d'une alerte : événement → fonction centrale → enregistrement local → interface locale (immédiat) → transmission simulée au QG ; connexion coupée = « non transmise » en file locale ; le QG n'affiche que ce qu'il a reçu.
- Décisions (à valider avec les Personnes 1 et 2) : CH2019 = type « environnement », source « CH2019 », gravité Critique ; retour à la normale détecté = résolution proposée (option : automatique), résolution et clôture restent des actions de l'utilisateur ; la confirmation de présence est locale à l'interface de l'explorateur, donc une perte de liaison avec le QG ne crée pas d'absence de réponse (alerte créée localement, mise en file pour le QG).
- Transparence : tout est SIMULÉ ; mention « SIMULATION » et champ simulé/réel partout ; aucune alerte présentée comme appel de secours réel ; actions suggérées formulées comme simulées ; pas de diagnostic médical ; donnée absente ou ancienne signalée, jamais présentée comme actuelle ; formulations interdites : « appel de secours envoyé », « secours prévenus », « intervention en cours », « transmis » sans confirmation, « diagnostic ».
- Délai de 12 heures : version simple d'abord, puis complétée. Le signal sonore est une amélioration à ajouter seulement si le temps le permet.

Objectif : Produire le noyau du système d'alertes : une fonction centrale qui évalue les événements, des alertes complètes et compréhensibles, un cycle de vie géré par l'utilisateur, un historique exploitable pour présenter la mission, une transmission à l'interface locale puis au QG, et des notifications.

Fonctionnalité 1 – Fonction centrale de traitement des événements
Crée une fonction unique (ex. : traiter_evenement) qui :
1. reçoit un événement au format commun ;
2. le valide (champs obligatoires, date, type, gravité) et signale les événements invalides sans planter ;
3. vérifie, à l'aide des règles documentées, s'il doit produire une alerte ;
4. applique le dédoublonnage (alerte identique active : mise à jour ou conservation, avec compteur d'occurrences et heure de dernière détection) ;
5. enregistre le résultat (alerte créée, mise à jour, ignorée ou rejetée) dans l'historique, avec la raison de la décision ;
6. transmet l'alerte nouvelle ou modifiée à l'interface locale, puis à la file de transmission vers le QG.
Toutes les sources passent par cette fonction. Décris son entrée, sa sortie structurée et sa gestion des erreurs.

Fonctionnalité 2 – Contenu d'une alerte
Champs obligatoires : identifiant, titre court, message compréhensible (une ou deux phrases, sans jargon ni diagnostic), gravité, source, horodatage de survenue et de dernière mise à jour (ISO 8601, UTC), statut, action suggérée (formulée comme simulée), règle déclenchée, événement d'origine, compteur d'occurrences, état de transmission, indicateur simulé/réel. Fournis un modèle de message et d'action suggérée pour chaque type d'événement.

Fonctionnalité 3 – Niveaux normal, attention et critique
- Table unique : aucune alerte active = Normal ; Faible, Moyenne = Attention ; Élevée, Critique = Critique.
- Règles de passage d'un niveau à l'autre (conditions, durées, escalade, retour à la normale), documentées en tableau et en fichier de configuration commenté.
- Niveau global affiché au tableau de bord : le plus élevé parmi les alertes actives.

Fonctionnalité 4 – Cycle de vie géré par l'utilisateur
- L'utilisateur peut prendre en compte, résoudre et clôturer une alerte (depuis l'interface de l'explorateur ou depuis la vue QG, prompt 6). Précise qui peut faire quoi.
- Cycle : Nouvelle → Prise en compte → Résolue → Clôturée ; une alerte clôturée ne peut pas être rouverte.
- Retour à la normale détecté : le système propose la résolution (option configurable : automatique). La résolution et la clôture restent des actions de l'utilisateur par défaut.
- Chaque changement d'état enregistre l'heure, l'utilisateur (simulé) et un commentaire éventuel.
- Alerte critique non prise en compte après un délai configurable : relance visuelle et escalade.

Fonctionnalité 5 – Historique
- Conserve toutes les alertes, leurs changements d'état et les décisions de la fonction centrale, dans un stockage simple justifié.
- Filtres par période, gravité, type, source et statut ; vue « chronologie de la mission » ; export JSON ou CSV avec la mention « SIMULATION ».

Fonctionnalité 6 – Transmission à l'interface locale puis au QG
- Interface locale : les nouvelles alertes et mises à jour apparaissent immédiatement dans le tableau de bord (niveau global, alertes actives, dernière alerte) et dans le centre d'alertes (liste, filtres, actions).
- QG : la transmission est simulée et dépend de l'état de connexion. Connexion établie : envoi puis confirmation (état « synchronisé (simulation) »). Connexion coupée : l'alerte reste « non transmise » en file locale (prompt 8). Le QG n'affiche que ce qu'il a reçu.
- Choisis un mécanisme simple et justifié (événements internes, abonnement, WebSocket, actualisation régulière) et décris le flux.

Fonctionnalité 7 – Notifications
- Notification visuelle pour chaque nouvelle alerte (bandeau, pastille, couleur selon le niveau), plus marquée pour les alertes critiques.
- Si le temps le permet : signal sonore pour les alertes critiques, avec sourdine, et seulement pour une nouvelle alerte critique, pas à chaque actualisation.
- Mode de démonstration pour déclencher ces notifications à la demande.

Format de sortie :
1. Un court plan de réalisation (version minimale, puis améliorations dont le signal sonore).
2. L'architecture et le flux (événement → fonction centrale → stockage → interface locale → file → QG).
3. La structure d'une alerte (tableau + exemple JSON) et la table gravités / niveaux.
4. Le tableau des règles documentées et le fichier de configuration commenté.
5. Le code ou la maquette : fonction centrale, cycle de vie, historique, transmission, notifications.
6. Scénarios de test avec résultat attendu : création d'une alerte ; événement invalide rejeté ; événement répété sans doublon ; cycle Nouvelle → Prise en compte → Résolue → Clôturée ; alerte critique avec notification ; alerte non transmise puis transmise ; consultation de l'historique.
7. Les instructions pour lancer la démonstration et les tests.

Si une information manque (langage, interface visée, mécanisme de transmission, valeurs de seuil), pose-moi d'abord les questions nécessaires, en proposant une option par défaut.

Rôle : Tu es un ingénieur logiciel senior spécialisé en systèmes de téléassistance, en supervision à distance et en interfaces de centre de contrôle, avec une grande rigueur sur la transparence des systèmes simulés.

Contexte : Projet d'assistance numérique d'un explorateur dans le désert du Namib. Je suis la Personne 3 (Santé, Sécurité & Téléassistance). Ce prompt porte sur la téléassistance simulée : demande périodique de confirmation de présence, détection d'absence de réponse, et rassemblement des dernières informations connues. Elle envoie ses événements à la fonction centrale d'alertes (prompt 4) et alimente la vue QG (prompt 6).

RÈGLES COMMUNES
- Événement : identifiant, type (santé, environnement, ressource, robot, navigation, communication, urgence), source, date et heure (ISO 8601, UTC), description, gravité (Faible / Moyenne / Élevée / Critique), statut (Nouvelle / Prise en compte / Résolue / Clôturée).
- États à ne pas confondre : statut d'alerte ; état d'une mesure (récente / ancienne / indisponible) ; état de transmission (en attente d'envoi / envoi en cours / synchronisé (simulation) / échec). L'état de connexion (Connecté / Dégradé / Déconnecté) est à part.
- Niveaux : aucune alerte active = Normal ; Faible, Moyenne = Attention ; Élevée, Critique = Critique.
- Une seule source de vérité : seuils de santé dans la configuration du module physiologique ; règles dans un registre unique ; dédoublonnage (même règle + même source + même type, tant que l'alerte n'est ni Résolue ni Clôturée) uniquement dans la fonction centrale d'alertes, par laquelle passe toute alerte ; une alerte active est mise à jour ou conservée, jamais recréée à chaque actualisation.
- Chemin d'une alerte : événement → fonction centrale → enregistrement local → interface locale (immédiat) → transmission simulée au QG ; connexion coupée = « non transmise » en file locale ; le QG n'affiche que ce qu'il a reçu.
- Décisions (à valider avec les Personnes 1 et 2) : CH2019 = type « environnement », source « CH2019 », gravité Critique ; retour à la normale détecté = résolution proposée (option : automatique), résolution et clôture restent des actions de l'utilisateur ; la confirmation de présence est locale à l'interface de l'explorateur, donc une perte de liaison avec le QG ne crée pas d'absence de réponse (alerte créée localement, mise en file pour le QG).
- Transparence : tout est SIMULÉ ; mention « SIMULATION » et champ simulé/réel partout ; aucune alerte présentée comme appel de secours réel ; actions suggérées formulées comme simulées ; pas de diagnostic médical ; donnée absente ou ancienne signalée, jamais présentée comme actuelle ; formulations interdites : « appel de secours envoyé », « secours prévenus », « intervention en cours », « transmis » sans confirmation, « diagnostic ».
- Délai de 12 heures : version simple d'abord, puis complétée.

Objectif : Produire une téléassistance simulée qui demande périodiquement à l'explorateur de confirmer sa présence, détecte l'absence de réponse et fournit les dernières informations connues, sans jamais présenter la simulation comme un véritable secours.

Fonctionnalité 1 – Demande périodique de confirmation de présence
- Simule une demande envoyée à l'explorateur à intervalle régulier ; intervalle et délai de réponse configurables, avec des valeurs courtes pour la démonstration (ex. : demande toutes les 2 minutes, délai de 30 secondes) et des valeurs réalistes documentées en commentaire.
- Chaque demande a un identifiant, une heure d'envoi, un délai limite et un état (en attente / confirmée / sans réponse).
- La demande est affichée à l'explorateur de façon visible, avec compte à rebours (signal sonore si le temps le permet).
- Déclenchement manuel possible pour les tests.

Fonctionnalité 2 – Confirmation par l'explorateur
- L'explorateur confirme qu'il va bien depuis l'interface (bouton clair, une seule action). La confirmation est enregistrée avec son horodatage et met à jour la dernière présence confirmée.
- Le circuit est local à l'interface de l'explorateur : la demande et la confirmation fonctionnent même si la liaison avec le QG est coupée.
- Option (non obligatoire, à garder ou supprimer) : un second bouton « besoin d'aide » qui génère un événement de type « urgence » simulé, sans suggérer qu'un secours réel est prévenu.
- Confirmation tardive, reçue après le délai limite : enregistrée comme telle ; le retour à la normale est détecté et la résolution de l'alerte d'absence de réponse est proposée (option configurable : automatique).

Fonctionnalité 3 – Absence de réponse
- Sans confirmation dans le délai de démonstration, crée un événement d'absence de réponse au format commun (type « communication » ou « urgence » selon la règle, gravité définie) et transmets-le à la fonction centrale d'alertes.
- Une perte de liaison avec le QG ne crée pas d'absence de réponse. Si l'absence de réponse survient pendant la déconnexion, l'alerte est créée localement et mise en file pour le QG.
- Escalade configurable : premier manque de réponse (Attention), manque répété ou durée dépassée (Critique).
- Pas de duplication : l'alerte active est mise à jour (compteur, durée d'absence) par la fonction centrale.
- Combinaison avec les autres règles : absence de réponse + immobilité prolongée = gravité plus élevée.
- L'alerte indique la règle déclenchée, l'heure de la dernière présence confirmée et une action suggérée formulée comme simulée (ex. : « Contacter l'explorateur par un autre canal simulé »).

Fonctionnalité 4 – Dernières informations connues
Rassemble, chacune avec son horodatage et son état (récente / ancienne / indisponible) : position (simulée), dernière activité, mesures disponibles, état des ressources, état des robots, alertes actives, dernière présence confirmée et état de la téléassistance. Une information absente ou ancienne est affichée comme telle. Ce récapitulatif est joint à toute alerte d'absence de réponse et alimente la vue QG.

Fonctionnalité 5 – Dernière transmission et état de la connexion
- Affiche la date et l'heure de la dernière transmission vers le centre de contrôle et l'état de la connexion (Connecté / Dégradé / Déconnecté), avec délai configurable entre états.
- Moyen de simuler la perte et le retour de la connexion pour les tests.
- Déconnexion : événement de type « communication » via la fonction centrale, et indication que les données sont mises en file locale pour la synchronisation simulée (prompt 8).
- Bandeau permanent : « Simulation – centre de contrôle, communications et secours non réellement connectés ».

Fonctionnalité 6 – Transparence simulation / réel
- Texte exact et emplacement des mentions de simulation (bandeau, alertes, exports).
- Tableau des formulations interdites et des formulations à utiliser à la place. Les alertes et boutons de type « procédure » portent la mention « (simulation) » : aucun appel de secours réel ni intervention n'est suggéré.
- Ce qui devrait changer pour passer à un système réel (service de communication connecté, canal de secours validé), sans l'implémenter.

Format de sortie :
1. Un court plan de réalisation (version minimale, puis améliorations).
2. Le schéma du flux : demande → réponse ou absence de réponse → événement → fonction centrale → interface locale → QG.
3. Le fichier de configuration (intervalles, délais, escalade, états de connexion), valeurs de démonstration et valeurs réalistes commentées.
4. La structure d'une demande de confirmation et de l'événement d'absence de réponse (tableau + exemples JSON).
5. La maquette ou le code de l'interface explorateur (demande, bouton, compte à rebours) et du récapitulatif des dernières informations connues.
6. Les textes des mentions de simulation et le tableau des formulations autorisées / interdites.
7. Scénarios de test avec résultat attendu : confirmation dans le délai ; absence de réponse puis alerte ; escalade ; confirmation tardive ; perte de connexion puis retour ; absence de réponse pendant une déconnexion (alerte locale, mise en file) ; information absente ou ancienne ; absence de réponse combinée à l'immobilité.
8. Les instructions pour lancer la démonstration et les tests.

Si une information manque (langage, interface visée, valeurs d'intervalle, état des ressources et des robots fournis par la Personne 2), pose-moi d'abord les questions nécessaires, en proposant une option par défaut.
