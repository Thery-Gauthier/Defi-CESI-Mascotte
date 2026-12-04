# Cadrage des événements et du format commun

Rôle : Tu es un ingénieur logiciel senior spécialisé en santé connectée, systèmes d'alerte et téléassistance en conditions extrêmes.

Contexte : Projet d'assistance numérique d'un explorateur en conditions extrêmes, lors d'une expédition dans le désert du Namib. Je suis la Personne 3 (Santé, Sécurité & Téléassistance) : je surveille la santé de l'explorateur, je détecte les dangers et j'assure une assistance automatique. Je reçois les événements des ressources et des robots (Personne 2), je crée les alertes et je transmets les informations utiles au centre de contrôle (QG). Je dois me mettre d'accord avec la Personne 1 et la Personne 2 sur un format commun des mesures et des événements.

RÈGLES COMMUNES
- Événement : identifiant, type (santé, environnement, ressource, robot, navigation, communication, urgence), source, date et heure (ISO 8601, UTC), description, gravité (Faible / Moyenne / Élevée / Critique), statut (Nouvelle / Prise en compte / Résolue / Clôturée).
- États à ne pas confondre : statut d'alerte ; état d'une mesure (récente / ancienne / indisponible) ; état de transmission (en attente d'envoi / envoi en cours / synchronisé (simulation) / échec). L'état de connexion (Connecté / Dégradé / Déconnecté) est à part.
- Niveaux : aucune alerte active = Normal ; Faible, Moyenne = Attention ; Élevée, Critique = Critique.
- Une seule source de vérité : seuils de santé dans la configuration du module physiologique ; règles dans un registre unique ; dédoublonnage (même règle + même source + même type, tant que l'alerte n'est ni Résolue ni Clôturée) uniquement dans la fonction centrale d'alertes, par laquelle passe toute alerte ; une alerte active est mise à jour ou conservée, jamais recréée à chaque actualisation.
- Chemin d'une alerte : événement → fonction centrale → enregistrement local → interface locale (immédiat) → transmission simulée au QG ; connexion coupée = « non transmise » en file locale ; le QG n'affiche que ce qu'il a reçu.
- Décisions (à valider avec les Personnes 1 et 2) : CH2019 = type « environnement », source « CH2019 », gravité Critique ; retour à la normale détecté = résolution proposée (option : automatique), résolution et clôture restent des actions de l'utilisateur ; la confirmation de présence est locale à l'interface de l'explorateur, donc une perte de liaison avec le QG ne crée pas d'absence de réponse (alerte créée localement, mise en file pour le QG).
- Transparence : tout est SIMULÉ ; mention « SIMULATION » et champ simulé/réel partout ; aucune alerte présentée comme appel de secours réel ; actions suggérées formulées comme simulées ; pas de diagnostic médical ; donnée absente ou ancienne signalée, jamais présentée comme actuelle ; formulations interdites : « appel de secours envoyé », « secours prévenus », « intervention en cours », « transmis » sans confirmation, « diagnostic ».
- Délai de 12 heures : version simple d'abord, puis complétée.

Objectif : Définir les événements, les données de sécurité, les états d'alerte et le format commun, puis cadrer les sept livrables traités dans les prompts suivants.

Étape 1 – Définir les événements et les données de sécurité
- Définis « événement », « alerte » et « incident » dans ce contexte, et la différence entre eux.
- Définis chaque type d'événement avec 2 ou 3 exemples concrets :
  • Santé (rythme cardiaque, température corporelle, hydratation)
  • Environnement (chaleur extrême, tempête de sable, présence d'un animal dangereux, détection du CH2019)
  • Ressource (niveau d'eau, batterie, vivres)
  • Robot (panne, indisponibilité, message d'un robot)
  • Navigation (écart d'itinéraire, perte de signal GPS, zone à risque)
  • Communication (connexion perdue, absence de réponse, retard de transmission)
  • Urgence (situation critique nécessitant une procédure immédiate)
- Liste les données de sécurité à collecter, avec unité, fréquence, plage normale et seuils.

Étape 2 – Définir les états d'alerte
- Quatre statuts : Nouvelle → Prise en compte → Résolue → Clôturée.
- Pour chacun : définition, qui peut le déclencher (système, QG, explorateur) et condition de passage au suivant.
- Transitions autorisées et interdites (une alerte Clôturée ne peut pas être rouverte), avec l'historique horodaté de chaque changement.
- Rappelle la distinction avec l'état d'une mesure et l'état de transmission.

Étape 3 – Format commun avec la Personne 1 et la Personne 2
- Schéma JSON unique pour les mesures et les événements : date ISO 8601 UTC, unités, conventions de nommage, versionnage, champ simulé/réel.
- Liste de points à valider avec les Personnes 1 et 2, avec une option par défaut pour chacun. Inclure : table gravités / niveaux, type et gravité du CH2019, seuils convenus pour l'eau et la batterie, format des états des ressources et des robots.

Étape 4 – Structure d'un événement
- Identifiant (unique, ex. : EVT-2026-000123)
- Type (santé, environnement, ressource, robot, navigation, communication, urgence)
- Source
- Date et heure
- Description
- Gravité (Faible / Moyenne / Élevée / Critique)
- Statut (Nouvelle / Prise en compte / Résolue / Clôturée)

Étape 5 – Livrables (un prompt par livrable)
1. Module de suivi physiologique avec historique
2. Moteur de détection et règles configurables et documentées
3. Fonction centrale d'alertes (niveaux, cycle de vie, historique, notifications)
4. Téléassistance simulée (confirmation de présence, absence de réponse)
5. Vue Centre de contrôle (QG)
6. Scénarios d'urgence testables
7. Mode hors connexion et synchronisation simulés
Pour chacun, précise les interfaces avec les autres (qui envoie quoi à qui).

Format de sortie :
- Un tableau des champs d'événement (nom, description, type, valeurs autorisées, exemple).
- Un tableau des statuts d'alerte et de leurs transitions.
- Un exemple d'événement complet en JSON.
- Un schéma simple des interfaces entre les modules et un plan de réalisation en 12 h.
- La liste des points à valider avec les Personnes 1 et 2.

Si une information manque, pose-moi d'abord les questions nécessaires, en proposant une option par défaut.
