# Sauvegarde et documentation

8 ; CONTEXTE
Je termine le module "logique opérationnelle" (pôle 2) d'une application web PHP 8 de gestion d'expédition (sans framework, sans Composer). Les parties 1 à 7 existent déjà : Expedition, Sortie, ChecklistService, RessourceService, EquipementService, RobotService, EnvironnementService, EvenementService, et leurs repositories JSON dans /pole2/data, pages dans /pole2/public, API JSON (api_*.php). Chaque repository écrit déjà avec file_put_contents + LOCK_EX et gère les JSON corrompus. Délai total de 12 h : version simple et fonctionnelle, présentable. Tout capteur, robot, GPS ou source météo est SIMULÉ et doit rester étiqueté comme tel.
Reste cohérent avec le style des parties précédentes (declare(strict_types=1), commentaires en français, snake_case sans accents dans les JSON partagés, dates ISO 8601).

OBJECTIF DE CETTE PARTIE
1) Consolider le mécanisme de sauvegarde (fichiers JSON côté serveur, choix documenté). 2) Garantir que missions, checklists, ressources, équipements, robots et environnement persistent après un rafraîchissement ou un redémarrage du serveur. 3) Fournir des jeux de données de démonstration cohérents entre tous les modules. 4) Produire la documentation des structures, fonctions, unités, valeurs possibles et événements. 5) Mettre en place un mécanisme simple pour prévenir les personnes 1 et 3 quand une structure change.

TRAVAIL DEMANDÉ

A. MÉCANISME DE SAUVEGARDE
1. Documenter le choix dans docs/SAUVEGARDE.md : stockage serveur en fichiers JSON dans pole2/data/ (le localStorage du navigateur n'est pas retenu car il n'est pas partagé avec les autres pôles et disparaît avec le navigateur). Expliquer en 10 lignes maximum : emplacement des fichiers, une écriture atomique avec verrou, limites connues (pas de base de données, pas de gestion de gros volumes).
2. Créer une classe StorageManager centralisant ce qui est commun aux repositories : chemin du dossier data, lecture JSON sécurisée, écriture atomique (écrire dans un fichier temporaire puis rename), verrou LOCK_EX, création automatique des dossiers, sauvegarde du fichier fautif en .bak en cas de JSON corrompu. Refactorer les repositories existants pour l'utiliser SANS changer leurs méthodes publiques ni le format des fichiers (indiquer précisément les fichiers modifiés).
3. Ajouter un champ "schema_version" (entier) en tête de chaque fichier JSON principal, avec une constante centralisée. Prévoir une méthode de migration simple : si le fichier lu a une version plus ancienne, appliquer des migrations nommées (même vides pour l'instant) et sauvegarder une copie .bak avant migration.
4. Page admin_donnees.php (protégée par un simple mot de passe de configuration lu dans data/config_admin.json, non versionné, avec valeur par défaut documentée) avec les actions suivantes (POST, protection XSS et confirmation avant action destructive) :
   - Exporter toutes les données en une archive ZIP (fichiers JSON de data/ + un manifeste JSON contenant date, schema_version, liste des fichiers et leur taille). Si l'extension ZipArchive est absente, exporter un unique fichier JSON agrégé.
   - Importer une archive exportée précédemment (validation de la structure, sauvegarde automatique de l'état actuel avant import).
   - Créer une sauvegarde manuelle horodatée dans data/sauvegardes/ (rétention configurable, par défaut 10 sauvegardes, suppression des plus anciennes).
   - Restaurer une sauvegarde de la liste.
   - Réinitialiser les données de démonstration (voir B).
   - Afficher l'état des fichiers : nom, taille, date de dernière modification, schema_version, validité du JSON.
5. Vérification d'intégrité : une méthode verifierCoherence() contrôlant les liens entre modules et retournant une liste d'anomalies lisibles :
   - chaque sortie référence une expédition existante,
   - chaque checklist, ressource, équipement et robot référence une sortie existante,
   - les robots et équipements liés à une ressource batterie la trouvent,
   - les quantités de ressources ne dépassent pas la capacité, les niveaux de batterie sont entre 0 et 100,
   - les horodatages des mouvements et relevés sont dans l'ordre,
   - les statuts sont des valeurs valides des enums.
   Affichée dans admin_donnees.php avec "Aucune anomalie" ou la liste.

B. JEUX DE DONNÉES DE DÉMONSTRATION
6. Créer une classe DonneesDemo (fichier src/DonneesDemo.php) avec une méthode reinitialiser(string $scenario) qui vide puis recrée toutes les données de façon COHÉRENTE entre modules (mêmes identifiants, mêmes horodatages, mêmes noms). Tous les éléments sont marqués "simulation" ou "saisie_manuelle" selon le cas. Trois scénarios sélectionnables dans admin_donnees.php :
   - "preparation" : expédition en préparation, sortie planifiée, checklist partiellement cochée (des obligatoires manquants), ressources normales, un équipement "a_verifier", robots en veille, environnement normal. Sert à montrer le blocage au départ.
   - "en_cours" : expédition en cours, sortie en cours avec checklist figée, ressources dont une au niveau bas (batterie CH2019), un équipement en maintenance avec note, robots actifs, environnement avec un épisode de vent "attention", quelques événements déjà émis (traités et non traités).
   - "historique" : une expédition terminée et une interrompue, avec sorties passées, checklists figées, journal d'événements, snapshots d'équipements et de robots, résumé environnemental.
   Les anciens jeux de données de démonstration des parties 1 à 7 doivent être regroupés ici (plus de génération dispersée), tout en gardant leur contenu.
7. Chaque scénario doit pouvoir être joué de bout en bout : le scénario de test de chaque partie (blocage au départ, seuils de ressources, panne de radio, danger du CH2019, vent fort, réseau indisponible) doit fonctionner à partir de ces données. Vérifier avec verifierCoherence() après chaque réinitialisation.
8. Page demo.php : sélection du scénario, bouton de réinitialisation, liste de ce que contient chaque scénario et des étapes de démonstration suggérées (6 à 10 étapes courtes pour présenter le projet). Bandeau "MODE SIMULATION" conservé.

C. DOCUMENTATION
9. Générer les fichiers suivants dans pole2/docs/ (en français, tableaux Markdown, concis) :
   - README.md : présentation du module, prérequis (PHP 8.1+), lancement (php -S localhost:8000 -t pole2/public), arborescence, liste des pages, avertissement sur la simulation.
   - DONNEES.md : pour chaque structure (Expedition, Sortie, Etape, ElementChecklist, Ressource, MouvementRessource, Equipement, SignalementEquipement, Robot/QrX16/CH2019, Capteur, Observation, ReleveEnvironnement, Evenement) un tableau avec : champ, type, obligatoire oui/non, unité, valeurs possibles, exemple, commentaire. Les unités doivent être explicites (L, kg, rations, Wh, %, °C, km/h, heures, mètres).
   - ENUMS.md : toutes les valeurs possibles de chaque enum (statuts d'expédition, de sortie, d'élément de checklist, catégories, types de ressources, états d'équipements, statuts de robots, types de dangers, niveaux d'alerte, gravités, etc.) avec leur libellé français.
   - FONCTIONS.md : pour chaque service (ExpeditionService, SortieService, ChecklistService, RessourceService, EquipementService, RobotService, EnvironnementService, EvenementService, StorageManager) : méthodes publiques, paramètres, valeur retournée, erreurs possibles, une ligne d'exemple.
   - API.md : chaque endpoint (api_*.php) avec méthode HTTP, paramètres, codes de réponse, exemple de réponse JSON réel tiré des données de démonstration.
   - EVENEMENTS.md : table de TOUS les événements émis vers la personne 3 (type, module d'origine, déclencheur, condition anti-doublon, gravité, champs, exemple JSON), plus la manière de les récupérer (api_evenements.php?non_traites=1) et de les marquer comme traités.
   - SAUVEGARDE.md : voir A.1, plus la procédure d'export, d'import et de restauration.
   - INTEGRATION.md : guide court pour les personnes 1 et 3 : quelles URLs appeler, quel format attendre, comment gérer "simulation": true, que faire si un champ est null, exemples en JavaScript (fetch) et en PHP (file_get_contents ou include).
10. Générer ces documents À PARTIR DU CODE autant que possible : un script bin/generer_docs.php (exécutable en ligne de commande) qui lit les enums (cases et libelle()), les toArray() et les constantes, et produit ENUMS.md et une partie de DONNEES.md automatiquement, pour que la documentation ne diverge pas du code. Les parties rédigées à la main (README, INTEGRATION, descriptions de champs) restent dans des fichiers modèles docs/modeles/.
11. Une page documentation.php affichant ces fichiers Markdown de manière lisible (conversion Markdown simple côté serveur ou affichage préformaté, avec table des matières).

D. PRÉVENIR LES AUTRES PÔLES EN CAS DE CHANGEMENT
12. Ajouter une constante CONTRAT_VERSION (format "MAJEUR.MINEUR", ex. "1.0") renvoyée dans TOUTES les réponses API (champ "version_contrat") et dans les événements. Règle : MINEUR s'incrémente pour un ajout compatible (nouveau champ), MAJEUR pour un changement cassant (champ renommé, supprimé, unité ou valeur d'enum modifiée).
13. Créer docs/CHANGELOG_CONTRAT.md avec un modèle d'entrée (date, version, auteur, structure ou événement concerné, changement, cassant oui/non, action demandée aux pôles 1 et 3) et une première entrée v1.0 listant l'ensemble des contrats actuels.
14. Créer un test de contrat bin/verifier_contrat.php : il appelle chaque toArray() et chaque API sur les données de démonstration et compare la liste de champs et leurs types avec un fichier de référence docs/contrat_reference.json (généré par bin/generer_docs.php --figer-contrat). Il affiche "OK" ou la liste des écarts (champ ajouté, supprimé, type modifié) et échoue avec un code de sortie non nul en cas de changement cassant. Procédure documentée : avant de modifier une structure, lancer le test, mettre à jour CHANGELOG_CONTRAT.md, incrémenter CONTRAT_VERSION, prévenir les pôles 1 et 3 avec le message type fourni.
15. Fournir dans docs/MODELE_MESSAGE_CHANGEMENT.md un message prêt à envoyer aux personnes 1 et 3 (version, ce qui change, avant/après, exemple JSON, date d'application, personne à contacter).
16. Dans admin_donnees.php, afficher la version du contrat, la date de dernière modification du contrat et un lien vers le CHANGELOG.

CONTRAINTES
- Code simple, lisible, commenté en français, classes et fonctions courtes.
- Ne pas casser les parties 1 à 7 ; les méthodes publiques et les formats JSON existants restent identiques. Indiquer précisément les fichiers modifiés et ceux créés.
- Ne jamais inventer de mesure réelle : toutes les données de démonstration restent étiquetées simulation ou saisie manuelle.
- Les opérations destructives (réinitialisation, import, restauration) exigent confirmation et créent d'abord une sauvegarde automatique.
- Ne pas stocker de secret dans le dépôt : le mot de passe d'admin est dans un fichier de configuration exclu du suivi (ajouter data/config_admin.json et data/sauvegardes/ à .gitignore et fournir un config_admin.exemple.json).
- Fonctionne avec : php -S localhost:8000 -t pole2/public

LIVRABLE
Le code complet des fichiers nouveaux ou modifiés (en indiquant clairement lesquels), l'arborescence finale du projet, le contenu des documents Markdown (ou le script qui les génère), un exemple de sortie de bin/verifier_contrat.php en cas de succès et en cas de changement cassant, et un court scénario de test :
1) réinitialiser le scénario "en_cours", modifier une checklist, une ressource et un équipement, rafraîchir la page : les modifications persistent ;
2) créer une sauvegarde, réinitialiser le scénario "preparation", restaurer la sauvegarde : l'état précédent revient ;
3) exporter, vider, importer : l'état revient identique, verifierCoherence() ne signale rien ;
4) corrompre volontairement un fichier JSON : l'application ne plante pas, un .bak est créé, un message clair s'affiche ;
5) renommer un champ dans un toArray() : bin/verifier_contrat.php détecte le changement cassant.
