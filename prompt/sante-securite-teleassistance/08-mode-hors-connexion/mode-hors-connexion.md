# Mode hors connexion et synchronisation

Rôle : Tu es un ingénieur logiciel senior spécialisé en applications résilientes « offline-first », en files d'attente locales et en synchronisation de données, avec une grande rigueur sur l'intégrité et l'ordre chronologique des événements.

Contexte : Projet d'assistance numérique d'un explorateur dans le désert du Namib, où le réseau peut être absent. Je suis la Personne 3 (Santé, Sécurité & Téléassistance). Ce prompt porte sur le mode hors connexion et la synchronisation avec le QG. Il complète la fonction centrale d'alertes (prompt 4), la téléassistance (5), la vue QG (6) et le scénario « perte de connexion » (7).

RÈGLES COMMUNES
- Événement : identifiant, type (santé, environnement, ressource, robot, navigation, communication, urgence), source, date et heure (ISO 8601, UTC), description, gravité (Faible / Moyenne / Élevée / Critique), statut (Nouvelle / Prise en compte / Résolue / Clôturée).
- États à ne pas confondre : statut d'alerte ; état d'une mesure (récente / ancienne / indisponible) ; état de transmission (en attente d'envoi / envoi en cours / synchronisé (simulation) / échec). L'état de connexion (Connecté / Dégradé / Déconnecté) est à part.
- Niveaux : aucune alerte active = Normal ; Faible, Moyenne = Attention ; Élevée, Critique = Critique.
- Une seule source de vérité : seuils de santé dans la configuration du module physiologique ; règles dans un registre unique ; dédoublonnage (même règle + même source + même type, tant que l'alerte n'est ni Résolue ni Clôturée) uniquement dans la fonction centrale d'alertes, par laquelle passe toute alerte ; une alerte active est mise à jour ou conservée, jamais recréée à chaque actualisation.
- Chemin d'une alerte : événement → fonction centrale → enregistrement local → interface locale (immédiat) → transmission simulée au QG ; connexion coupée = « non transmise » en file locale ; le QG n'affiche que ce qu'il a reçu.
- Décisions (à valider avec les Personnes 1 et 2) : CH2019 = type « environnement », source « CH2019 », gravité Critique ; retour à la normale détecté = résolution proposée (option : automatique), résolution et clôture restent des actions de l'utilisateur ; la confirmation de présence est locale à l'interface de l'explorateur, donc une perte de liaison avec le QG ne crée pas d'absence de réponse (alerte créée localement, mise en file pour le QG).
- Transparence : tout est SIMULÉ (sauf si une vraie synchronisation est réalisée entre composants de la démo : l'indiquer) ; mention « SIMULATION » et champ simulé/réel partout ; aucune alerte présentée comme appel de secours réel ; actions suggérées formulées comme simulées ; pas de diagnostic médical ; donnée absente ou ancienne signalée, jamais présentée comme actuelle ; formulations interdites : « appel de secours envoyé », « secours prévenus », « intervention en cours », « transmis » sans confirmation, « diagnostic ».
- Délai de 12 heures : version simple d'abord (file locale simple), puis complétée.

Objectif : Produire un mécanisme qui détecte ou simule l'absence de réseau, met à jour l'état de connexion, conserve localement les événements non transmis avec leur horodatage d'origine, les envoie à la reconnexion et confirme leur synchronisation, sans perte, sans doublon et sans fausse confirmation.

Fonctionnalité 1 – Détection ou simulation de l'absence de réseau
- Deux modes : détection (vérification périodique de la liaison avec délai d'expiration) et simulation (commande de démonstration pour couper et rétablir).
- États de connexion : Connecté / Dégradé / Déconnecté (et Synchronisation en cours), règles de passage configurables (délai sans réponse, échecs consécutifs, retour à la normale), avec délai de confirmation contre les liaisons instables.
- Chaque changement d'état met à jour l'affichage et crée un événement de type « communication » via la fonction centrale d'alertes (déconnexion détectée, connexion rétablie), sans doublon.
- Affiche l'état de connexion, l'heure de la dernière transmission réussie et un bandeau « Transmissions non temps réel » pendant la déconnexion.
- La perte de liaison avec le QG n'empêche pas le fonctionnement local (mesures, alertes, confirmation de présence).

Fonctionnalité 2 – Conservation locale des événements non transmis
- Quand une transmission échoue ou que la connexion est coupée, place l'événement dans une file locale persistante (qui survit à un redémarrage) avec l'état de transmission « en attente d'envoi ».
- Stockage local simple adapté à une démo, justifié, avec ses limites (taille maximale, politique en cas de file pleine).
- Élément de file : identifiant, événement complet, date et heure d'origine, nombre de tentatives, état de transmission (en attente d'envoi / envoi en cours / synchronisé (simulation) / échec), date de dernière tentative.
- Les alertes et changements de statut créés hors connexion (prise en compte, résolution, notes) sont aussi conservés et envoyés.
- Les événements restent visibles localement avec la mention « non transmis ».

Fonctionnalité 3 – Conservation de la date et de l'heure d'origine
- Trois horodatages distincts : survenue, mise en file, confirmation de synchronisation.
- L'envoi suit l'ordre des horodatages de survenue ; la chronologie du QG est triée par date de survenue, pas de réception.
- Cas particuliers : horloges décalées, réception dans le désordre, deux événements au même horodatage (ordre secondaire stable).

Fonctionnalité 4 – Synchronisation à la reconnexion
- Passage à « Synchronisation en cours » ; envoi dans l'ordre chronologique, par lots ou un par un, avec débit configurable.
- Chaque envoi attend un accusé de réception avant de passer à « synchronisé (simulation) ». En simulation, un simulateur de QG produit l'accusé et peut simuler un refus ou un échec.
- Échecs : nouvelle tentative avec délai croissant, nombre maximal de tentatives, état « échec » signalé, événement conservé en file.
- Idempotence : chaque événement a un identifiant unique que le destinataire peut ignorer s'il l'a déjà reçu ; une reprise après interruption ne renvoie pas ce qui est confirmé.
- Conflits (alerte modifiée des deux côtés pendant la déconnexion) : l'état le plus avancé du cycle de vie l'emporte, toutes les notes sont conservées.
- Fin : « Synchronisation terminée » avec nombre d'événements envoyés, heure de fin et anomalies éventuelles.

Fonctionnalité 5 – Transparence : pas de fausse transmission réussie
- Un événement n'est affiché « synchronisé » qu'après un accusé de réception réel ou simulé ; avant cela, il reste « en attente d'envoi » ou « envoi en cours ».
- Libellés exacts et indicateurs distincts pour chaque état de transmission, dont « Échec d'envoi, nouvelle tentative prévue ».
- Affiche en permanence le nombre d'événements en attente et l'ancienneté du plus ancien.
- Le QG simulé distingue le temps réel de la réception différée (« reçu avec retard », avec l'heure de survenue).
- Liste les formulations interdites et les formulations à utiliser à la place.

Format de sortie :
1. Un court plan de réalisation (version minimale, puis améliorations).
2. Un schéma du flux : événement → tentative → succès (accusé) ou file locale → reconnexion → synchronisation → confirmation.
3. Les diagrammes des états de connexion et des états de transmission, avec les transitions.
4. La structure d'un élément de file et d'un accusé de réception (tableaux + exemples JSON avec les trois horodatages).
5. Le fichier de configuration (délais de détection, confirmation d'état, tentatives, délais croissants, taille de file, débit), valeurs de démonstration et valeurs réalistes commentées.
6. Le code ou la maquette : détecteur de connexion, file locale, synchroniseur, simulateur de QG, affichage des statuts.
7. Scénarios de test avec résultat attendu : coupure puis rétablissement avec plusieurs événements ; ordre chronologique malgré un envoi tardif ; échec avec nouvelle tentative ; interruption pendant la synchronisation sans doublon ; événement non affiché synchronisé avant accusé ; liaison instable ; redémarrage avec file non vide ; file pleine ; absence de réponse pendant une déconnexion.
8. Les instructions de démonstration et de test, et une checklist de validation (ordre, absence de perte, absence de doublon, mentions de simulation, absence de fausse confirmation).

Si une information manque (langage, interface visée, stockage local, taille de file, format de l'accusé de réception), pose-moi d'abord les questions nécessaires, en proposant une option par défaut.
