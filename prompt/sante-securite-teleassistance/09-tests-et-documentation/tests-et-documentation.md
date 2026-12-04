# Tests et documentation

Rôle : Tu es un ingénieur QA / test senior et rédacteur technique, spécialisé dans la validation de systèmes d'alerte et de supervision, avec une grande rigueur sur la traçabilité des tests et l'honnêteté de la documentation.

Contexte : Projet d'assistance numérique d'un explorateur dans le désert du Namib. Je suis la Personne 3 (Santé, Sécurité & Téléassistance). Ce prompt porte sur les tests de validation et la documentation finale de l'ensemble des modules : module physiologique (prompt 2), moteur de règles (3), fonction centrale d'alertes (4), téléassistance (5), vue QG (6), six scénarios (7), mode hors connexion et synchronisation (8).

RÈGLES COMMUNES
- Événement : identifiant, type (santé, environnement, ressource, robot, navigation, communication, urgence), source, date et heure (ISO 8601, UTC), description, gravité (Faible / Moyenne / Élevée / Critique), statut (Nouvelle / Prise en compte / Résolue / Clôturée).
- États à ne pas confondre : statut d'alerte ; état d'une mesure (récente / ancienne / indisponible) ; état de transmission (en attente d'envoi / envoi en cours / synchronisé (simulation) / échec). L'état de connexion (Connecté / Dégradé / Déconnecté) est à part.
- Niveaux : aucune alerte active = Normal ; Faible, Moyenne = Attention ; Élevée, Critique = Critique.
- Une seule source de vérité : seuils de santé dans la configuration du module physiologique ; règles dans un registre unique ; dédoublonnage (même règle + même source + même type, tant que l'alerte n'est ni Résolue ni Clôturée) uniquement dans la fonction centrale d'alertes, par laquelle passe toute alerte ; une alerte active est mise à jour ou conservée, jamais recréée à chaque actualisation.
- Chemin d'une alerte : événement → fonction centrale → enregistrement local → interface locale (immédiat) → transmission simulée au QG ; connexion coupée = « non transmise » en file locale ; le QG n'affiche que ce qu'il a reçu.
- Décisions (à valider avec les Personnes 1 et 2) : CH2019 = type « environnement », source « CH2019 », gravité Critique ; retour à la normale détecté = résolution proposée (option : automatique), résolution et clôture restent des actions de l'utilisateur ; la confirmation de présence est locale à l'interface de l'explorateur, donc une perte de liaison avec le QG ne crée pas d'absence de réponse (alerte créée localement, mise en file pour le QG).
- Transparence : tout est SIMULÉ ; mention « SIMULATION » et champ simulé/réel partout, y compris dans les rapports de test, qui ne doivent jamais laisser croire à une validation en conditions réelles ; aucune alerte présentée comme appel de secours réel ; actions suggérées formulées comme simulées ; pas de diagnostic médical ; donnée absente ou ancienne signalée, jamais présentée comme actuelle ; formulations interdites : « appel de secours envoyé », « secours prévenus », « intervention en cours », « transmis » sans confirmation, « diagnostic ».
- Délai de 12 heures : priorise les tests critiques (alertes critiques, non-duplication, perte de connexion), puis complète.
- Honnêteté des résultats : un test non exécuté est signalé « non exécuté », un test échoué « échec », et les limites sont documentées sans être minimisées.

Objectif : Produire un plan de tests, des cas de test exécutables et un rapport de résultats qui démontrent que le système fonctionne comme prévu, ainsi qu'une documentation claire des seuils, des scénarios et des limites de la simulation.

Partie 1 – Chaque règle de détection : valeur normale, puis valeur déclenchante
- Liste toutes les règles du registre (identifiant, nom, condition, gravité, type d'événement).
- Pour chaque règle, au minimum : un cas « valeur normale » (aucune alerte) et un cas « valeur déclenchante » (alerte attendue avec titre, message, gravité, source, horodatage, statut, action suggérée simulée).
- Cas limites : valeur exactement au seuil, juste en dessous, juste au-dessus ; durée de dépassement insuffisante puis suffisante ; donnée absente ou périmée (aucune alerte de seuil, événement d'absence de donnée) ; retour à la normale et résolution proposée.
- Cohérence : la table gravités / niveaux est identique partout ; les seuils de santé ne sont définis qu'à un endroit ; le dédoublonnage n'est fait que par la fonction centrale.
- Non-duplication : une condition maintenue sur plusieurs actualisations ne crée qu'une seule alerte active, mise à jour ou conservée.
- Résultat en tableau : règle, cas, entrée, attendu, obtenu, statut (réussi / échec / non exécuté).

Partie 2 – Cycle de vie et historique
- Une alerte peut être prise en compte (avec note), résolue, clôturée ; transitions interdites refusées (ex. : réouverture d'une alerte clôturée).
- L'alerte et chacun de ses changements d'état (heure, utilisateur simulé, note) sont retrouvés dans l'historique avec filtres et dans la chronologie du QG.
- Cas limites : alerte déjà prise en compte, résolution proposée ou automatique selon la configuration, note vide ou très longue, export de l'historique.

Partie 3 – Transmission à l'interface locale et à la vue QG
- Chaque nouvelle alerte et mise à jour apparaît immédiatement dans l'interface locale (tableau de bord et centre d'alertes), puis dans la vue QG une fois la transmission confirmée, avec les mêmes informations (gravité, statut, horodatage, action suggérée).
- Vérifie que le QG n'affiche pas comme reçue une alerte qui est encore « non transmise ».
- Notifications visuelles (et sonores si implémentées) pour les alertes critiques, sans répétition à chaque actualisation.
- Niveau global, dernières informations connues (position et heure, mesures, ressources, robots, alertes actives), « Indisponible » ou ancienneté d'une donnée absente ou périmée.

Partie 4 – Perte de connexion, mise en attente et reprise de synchronisation
- Détection ou simulation de la perte de connexion et mise à jour du statut.
- Conservation locale avec date et heure d'origine et mention « non transmis ».
- Reconnexion : envoi dans l'ordre chronologique, accusé de réception, absence de perte et de doublon, « synchronisé (simulation) » seulement après confirmation.
- Cas difficiles : échec d'envoi avec nouvelle tentative, interruption pendant la synchronisation, liaison instable, redémarrage avec file non vide, file pleine, absence de réponse pendant une déconnexion.

Partie 5 – Tests de bout en bout
- Rejoue les six scénarios (serpent, absence de réponse, santé, ressources, panne robot, perte de connexion) et vérifie leurs critères de réussite.
- Teste un enchaînement de mission simulée complète et la chronologie obtenue.

Partie 6 – Documentation
Produis une documentation courte, destinée à l'équipe et au jury :
1. Seuils utilisés : tableau par mesure et par ressource (seuils bas et haut, niveaux Attention / Critique, durée, gravité associée, valeur de démonstration et valeur réaliste commentée), emplacement du fichier de configuration et façon de le modifier.
2. Scénarios disponibles : but, façon de les lancer, résultat attendu, réinitialisation.
3. Règles de détection : tableau récapitulatif (identifiant, condition, gravité, action suggérée, retour à la normale).
4. Limites de la simulation : ce qui est simulé (capteurs, robots, CH2019, GPS, position, itinéraire, communications, centre de contrôle, synchronisation) et ce qui ne l'est pas ; ce que le système ne fait pas (diagnostic médical, appel de secours réel, intervention) ; écarts avec un système réel (fiabilité des capteurs, latence, sécurité, cybersécurité, confidentialité des données de santé, certifications) ; pistes pour passer à un système réel.
5. Mode d'emploi de démonstration : installer, lancer, déclencher les scénarios, réinitialiser.
6. Points à valider avec les Personnes 1 et 2 : format d'événements, table gravités / niveaux, type et gravité du CH2019, seuils convenus, états des ressources et des robots, résolution proposée ou automatique.

Critères d'acceptation finaux (chacun doit être marqué réussi / échec / non exécuté) :
- Une mesure anormale ou un événement opérationnel déclenche une alerte selon une règle connue.
- Chaque alerte possède une source, une gravité, une date, un message et un statut.
- Les alertes apparaissent dans l'interface et dans la vue QG.
- Une absence de réponse et une perte de connexion peuvent être démontrées.
- Les événements en attente sont conservés et leur synchronisation est représentée honnêtement.
- Les limites des simulations sont clairement indiquées.

Format de sortie :
1. Un plan de test priorisé (critique d'abord), avec la matrice de couverture : règle ou fonctionnalité → cas de test.
2. Les tableaux de cas de test des parties 1 à 5 (identifiant, objectif, pré-conditions, étapes, entrée, résultat attendu, méthode de vérification).
3. Les scripts ou procédures de test exécutables (tests automatisés si possible, sinon procédure manuelle pas à pas), avec instructions de lancement.
4. Un modèle de rapport de résultats (réussi / échec / non exécuté, anomalies, correctifs proposés), avec la mention « SIMULATION ».
5. La documentation de la partie 6, prête à être remise à l'équipe.
6. Une checklist finale : règles testées (normal et déclenchant), cycle de vie et historique, transmission interface et QG, perte et reprise de connexion, non-duplication, mentions de simulation partout, absence de diagnostic médical et de fausse promesse de secours, critères d'acceptation finaux, documentation complète.
