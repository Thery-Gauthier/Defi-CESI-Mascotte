# INTÉGRATION DE L'IA GEMINI 3.8 FLASH — ORION

Tu dois intégrer une véritable intelligence artificielle dans notre application d'assistance numérique destinée à un explorateur évoluant dans des conditions extrêmes, dans le désert du Namib.

L'assistant IA s'appelle **ORION (Operational Response & Intelligent Observation Network)**.

## 1. OBJECTIF PRINCIPAL

Intégrer Gemini 3.8 Flash dans le projet existant afin de créer un assistant intelligent directement utilisable depuis l'application.

ORION doit être un véritable assistant pour l'explorateur. Il ne doit pas être un simple chatbot générique.

Il doit pouvoir :
- Répondre aux questions de l'explorateur.
- Comprendre la situation actuelle de l'expédition.
- Analyser les données disponibles dans l'application.
- Informer l'explorateur des risques potentiels.
- Expliquer les alertes.
- Aider à organiser les prochaines actions.
- Donner des conseils adaptés à l'environnement et aux ressources disponibles.

## 2. CONFIGURATION GEMINI

Utiliser l'API officielle Google Gemini.

Les paramètres doivent être récupérés depuis les variables d'environnement :

```env
GEMINI_API_KEY=
GEMINI_MODEL=gemini-3.8-flash
GEMINI_TEMPERATURE=0.7
GEMINI_MAX_OUTPUT_TOKENS=2048
```

La clé API se renseigne uniquement dans `.env`, jamais dans ce prompt ni dans le code source.

Ne jamais inscrire directement la clé API dans le code source.

Ne jamais transmettre la clé API au navigateur.

Créer un système d'appel à l'API depuis le backend uniquement.

Si le modèle indiqué n'est pas disponible pour la clé API, afficher une erreur explicite et permettre de modifier le modèle dans le `.env`, sans casser l'application.

## 3. COMPORTEMENT D'ORION

ORION doit parler comme un assistant professionnel d'expédition.

Son comportement doit être :
- Sérieux et professionnel.
- Intelligent et pertinent.
- Clair et compréhensible.
- Réactif.
- Concis lorsque la situation est urgente.
- Plus détaillé lorsque l'utilisateur demande une explication.

Il doit communiquer en français par défaut et répondre dans la langue utilisée par l'utilisateur.

Il doit éviter les réponses génériques et exploiter les informations réelles disponibles dans l'application.

## 4. CONNEXION AUX DONNÉES DE L'APPLICATION

C'est une partie essentielle de l'intégration.

ORION doit pouvoir consulter les données réellement disponibles dans le projet, notamment :

### Informations sur l'explorateur
- État de santé disponible.
- Fréquence cardiaque, si cette donnée existe.
- Niveau de fatigue, si cette donnée existe.
- Dernières informations enregistrées.

### Ressources
- Quantité d'eau disponible.
- Quantité de nourriture.
- Niveau d'énergie.
- Autonomie restante.
- État des équipements.

### Robots
- État du robot QrX16.
- État du robot CH2019.
- Niveau de batterie.
- Disponibilité.
- Dernier état connu.

### Expédition
- Position ou zone actuelle si disponible.
- Météo enregistrée.
- Conditions environnementales.
- Missions en cours.
- Missions terminées.
- Checklist.
- Alertes actives.

IMPORTANT : ne crée pas de fausses données pour faire croire que l'IA dispose d'informations réelles.

Analyse d'abord l'architecture du projet et identifie les sources de données existantes. Connecte ORION aux données réellement présentes.

Si une donnée n'existe pas, ORION doit indiquer qu'elle est indisponible.

Si une donnée est ancienne, ORION doit préciser qu'elle n'est pas forcément à jour.

## 5. FONCTIONNALITÉS INTELLIGENTES

ORION doit comprendre les demandes suivantes :

Exemples :

- « Combien d'eau me reste-t-il ? »
- « Est-ce que mes ressources sont suffisantes pour continuer ? »
- « Quel est l'état du robot QrX16 ? »
- « Quels sont les risques actuellement ? »
- « Résume-moi la situation de l'expédition. »
- « Quelles sont les prochaines missions ? »
- « Pourquoi cette alerte est-elle apparue ? »
- « Que dois-je vérifier avant de repartir ? »

L'assistant doit utiliser les données de l'application pour répondre.

Il doit également être capable de réaliser un résumé global de la situation de l'explorateur.

## 6. SÉCURITÉ ET GESTION DES ALERTES

L'IA ne doit jamais remplacer le système de sécurité de l'application.

Les règles suivantes sont obligatoires :

- L'IA ne doit jamais supprimer ou désactiver une alerte.
- L'IA ne doit jamais inventer une mesure médicale.
- L'IA ne doit jamais prétendre avoir contacté les secours.
- L'IA ne doit jamais garantir qu'une situation est sans danger.
- Les alertes critiques doivent être déclenchées par le système de règles de l'application, et non uniquement par Gemini.
- En cas de danger potentiel, l'IA doit clairement recommander de suivre les procédures de sécurité et de contacter les secours si nécessaire.

Ne pas transmettre de véritables données médicales ou sensibles à l'API pour la démonstration. Utiliser uniquement les données fictives du projet.

## 7. INTERFACE UTILISATEUR

Intégrer ORION directement dans l'interface existante.

Avant de modifier l'interface :
- Examiner les pages déjà présentes.
- Identifier l'endroit le plus logique pour intégrer l'assistant.
- Respecter le fonctionnement actuel du projet.
- Ne pas supprimer de fonctionnalités existantes.

L'interface doit permettre :
- D'ouvrir et fermer l'assistant.
- D'envoyer un message.
- De recevoir une réponse.
- De conserver l'historique de la conversation pendant la session.
- D'afficher un indicateur de chargement.
- D'afficher les erreurs de connexion.
- De distinguer visuellement les messages de l'utilisateur et ceux d'ORION.

Ajouter quelques suggestions de questions pour faciliter la première utilisation.

Ne pas créer une interface isolée qui ne communique pas avec le reste de l'application.

## 8. ARCHITECTURE TECHNIQUE

Mettre en place une architecture propre :

Frontend :
- Interface de discussion.
- Envoi des messages au backend.
- Affichage des réponses.
- Gestion du chargement et des erreurs.

Backend :
- Route API dédiée à ORION.
- Vérification des requêtes.
- Récupération des données utiles de l'application.
- Construction du contexte transmis à Gemini.
- Appel à l'API Gemini.
- Retour de la réponse au frontend.

La clé API doit rester exclusivement côté serveur.

Ne pas réécrire toute l'architecture du projet. Adapter l'intégration au langage, au framework et aux conventions déjà utilisés.

## 9. GESTION DES ERREURS

Prévoir les situations suivantes :
- Clé API absente ou invalide.
- Modèle indisponible.
- Limite de requêtes atteinte.
- Absence de connexion Internet.
- Délai d'attente dépassé.
- Réponse vide de Gemini.
- Erreur serveur.

Afficher des messages compréhensibles à l'utilisateur.

Ne jamais afficher la clé API ou des informations confidentielles dans les logs.

## 10. EXPÉRIENCE UTILISATEUR

ORION doit donner l'impression d'être un véritable assistant embarqué dans le système de l'expédition.

Exemple de message d'accueil :

« Bonjour explorateur. Je suis ORION, votre assistant opérationnel. Je suis prêt à analyser les données de votre expédition et à vous accompagner dans vos missions. Que souhaitez-vous savoir ? »

Exemple de réponse :

Utilisateur :
« Fais-moi un bilan de la situation. »

ORION :
« Voici le bilan actuel de votre expédition :

- Ressources : état des réserves selon les dernières données enregistrées.
- Équipement : vérification de l'état des appareils disponibles.
- Robots : état des unités QrX16 et CH2019 si leurs données sont disponibles.
- Missions : résumé des tâches en cours.
- Sécurité : état des alertes enregistrées.

Certaines données peuvent être indisponibles ou ne pas être à jour. »

Cet exemple est uniquement une illustration : les réponses finales doivent utiliser les vraies données du projet.

## 11. TESTS ET VALIDATION

Après l'intégration :

1. Vérifier que le backend démarre correctement.
2. Vérifier que la connexion à Gemini fonctionne.
3. Envoyer plusieurs questions à ORION.
4. Vérifier que les réponses utilisent les données réelles de l'application.
5. Tester une clé API invalide.
6. Tester une absence de connexion.
7. Vérifier que la clé API n'est jamais visible dans le navigateur.
8. Vérifier que les fonctionnalités déjà présentes fonctionnent toujours.

## 12. CONSIGNE FINALE

Avant de commencer, analyse l'intégralité du projet et identifie sa structure technique.

Ne pars pas du principe qu'un framework ou un backend particulier est utilisé.

Adapte chaque fichier et chaque route à l'architecture existante.

Ne supprime aucune fonctionnalité existante.

Ne crée pas de fausses connexions ou de fausses réponses IA.

L'objectif final est d'obtenir un assistant ORION réellement fonctionnel, connecté à Gemini 3.8 Flash et capable d'exploiter les données de notre application d'expédition.
