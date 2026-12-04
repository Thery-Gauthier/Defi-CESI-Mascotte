# Checklist de préparation

3 ; CONTEXTE
Je continue le module "logique opérationnelle" (pôle 2) d'une application web PHP 8 de gestion d'expédition (sans framework, sans Composer, sauvegarde en fichiers JSON). Les parties 1 et 2 existent déjà : Expedition, StatutExpedition, Sortie, StatutSortie, SortieService, repositories JSON, pages dans /pole2/public, et une interface ChecklistProviderInterface avec une implémentation temporaire ChecklistProviderSimulee. Délai total de 12 h : version simple et fonctionnelle d'abord. Reste cohérent avec le style des parties précédentes (declare(strict_types=1), commentaires en français, snake_case sans accents dans les JSON partagés, dates ISO 8601).

OBJECTIF DE CETTE PARTIE
Développer la checklist de préparation d'une sortie : contrôles par catégories, cases à cocher, pourcentage de préparation, détection des éléments obligatoires manquants, blocage ou avertissement au départ, et conservation de l'état de la checklist pour chaque sortie.

TRAVAIL DEMANDÉ
1. Enum CategorieChecklist (une seule définition réutilisée partout) :
   sante_secours, eau, nourriture, energie, communication, navigation, robots, camp_survie
   Prévoir une méthode libelle() qui renvoie le nom lisible en français (ex. "Santé et secours", "Camp et matériel de survie").

2. Classe ElementChecklist avec :
   - id (ex. "CHK-001")
   - nom (string)
   - categorie (CategorieChecklist)
   - obligatoire (bool)
   - verifie (bool)
   - note (string, nullable)
   - date_verification (ISO 8601, nullable, renseignée quand on coche et vidée quand on décoche)

3. Modèle de checklist par défaut (data/checklist_modele.json, créé automatiquement s'il n'existe pas) avec au moins 3 éléments par catégorie, dont des obligatoires et des facultatifs. Exemples :
   - santé et secours : trousse de premiers secours (obligatoire), couverture de survie (obligatoire), médicaments personnels (facultatif)
   - eau : réserve d'eau suffisante (obligatoire), purificateur d'eau (obligatoire), gourde de secours (facultatif)
   - nourriture : rations pour la durée prévue (obligatoire), ration de réserve (obligatoire), snacks énergétiques (facultatif)
   - énergie : batteries chargées (obligatoire), batterie de secours (obligatoire), panneau solaire portable (facultatif)
   - communication : radio testée (obligatoire), canal de contact avec la base défini (obligatoire), balise de détresse (facultatif)
   - navigation : itinéraire chargé (obligatoire), point de retour confirmé (obligatoire), boussole (facultatif)
   - robots : QrX16 vérifié (obligatoire), CH2019 vérifié (obligatoire), batteries des robots chargées (obligatoire)
   - camp et survie : tente ou abri (obligatoire), couteau multifonction (obligatoire), lampe frontale (obligatoire), cordage (facultatif)
   Ces éléments sont des exemples fictifs de simulation.

4. Classe ChecklistSortie (une checklist par sortie) :
   - sortie_id, liste d'ElementChecklist, date_creation, gelee (bool)
   - Elle est créée automatiquement par copie du modèle lors de la création d'une sortie (modifier SortieService::creerSortie pour cela). Chaque sortie a donc sa propre copie indépendante : modifier le modèle plus tard ne change pas les checklists existantes.
   - Possibilité d'ajouter un élément personnalisé à la checklist d'une sortie (nom, catégorie, obligatoire).

5. ChecklistService :
   - getChecklist($sortieId)
   - cocher($sortieId, $elementId, ?string $note = null) et decocher($sortieId, $elementId) : refusés si la checklist est gelée (message clair)
   - modifierNote($sortieId, $elementId, $note)
   - ajouterElement(...)
   - calculerProgression($sortieId) : retourne
       pourcentage_global (éléments vérifiés / total),
       pourcentage_obligatoires (obligatoires vérifiés / total obligatoires),
       par_categorie : pour chaque catégorie {verifies, total, pourcentage, obligatoires_manquants}
   - getObligatoiresManquants($sortieId) : liste des éléments obligatoires non vérifiés, avec leur catégorie
   - getFacultatifsManquants($sortieId)
   - evaluerDepart($sortieId) : retourne {
         autorise: bool,                       (false s'il reste au moins un obligatoire non vérifié),
         bloquants: [...],                      (obligatoires manquants),
         avertissements: [...]                  (facultatifs manquants, par exemple),
         pourcentage_global, pourcentage_obligatoires }
   - figer($sortieId) : passe la checklist en gelee = true et enregistre date_gel. Elle est appelée automatiquement au démarrage de la sortie. Une checklist gelée reste consultable en lecture seule, ce qui garde l'historique compréhensible.

6. Intégration avec la partie 2 :
   - Créer ChecklistProvider (implémente ChecklistProviderInterface) basé sur ChecklistService, et remplacer ChecklistProviderSimulee par lui dans SortieService. controlesObligatoiresValides($sortieId) retourne {valides: bool, manquants: [...]} à partir de evaluerDepart.
   - SortieService::demarrerSortie refuse le départ tant qu'un obligatoire manque (avec la liste des raisons), puis appelle figer() quand le départ est accepté.
   - Ajouter un cas de "départ forcé" : demarrerSortieForce($id, $justification) autorisé uniquement avec une justification non vide, qui enregistre dans le journal d'événements la liste des contrôles ignorés. Par défaut, l'interface web n'expose que le départ normal ; le départ forcé est un bouton séparé, rouge, avec confirmation et champ de justification.
   - Chaque cochage ou décochage ajoute un événement au journal (type "checklist_modifiee", avec élément, nouvel état et horodatage).

7. Persistance : ChecklistRepository (data/checklists.json, une entrée par sortie) avec file_put_contents + LOCK_EX, création automatique du fichier, gestion d'un JSON corrompu. Données de démonstration : checklist partiellement cochée pour la sortie planifiée, checklist complète et gelée pour la sortie terminée, checklist gelée avec un obligatoire manquant et une note pour la sortie interrompue.

8. Pages web (même style que les parties précédentes) :
   - checklist.php?sortie_id=... : éléments regroupés par catégorie, avec case à cocher, badge "obligatoire", champ note, barre de progression globale et par catégorie, et un encadré en haut listant les obligatoires non vérifiés (en rouge). Si la checklist est gelée : lecture seule, avec la mention "Checklist figée le ...". Soumission par formulaire POST avec protection XSS (htmlspecialchars) et validation serveur.
   - Dans sortie.php : résumé de la checklist (pourcentage global, pourcentage obligatoires, nombre d'obligatoires manquants) avec lien vers checklist.php ; le bouton Démarrer reste désactivé tant que le départ n'est pas autorisé et affiche les bloquants.
   - Dans historique.php : pour chaque sortie passée, le pourcentage de préparation au moment du départ et un lien vers sa checklist figée.
   - Bandeau "MODE SIMULATION" conservé, et mention "contrôles saisis manuellement, aucun capteur réel" sur la page checklist.

9. API pour les autres pôles : public/api_checklist.php?sortie_id=... renvoie la checklist et sa progression en JSON (Content-Type: application/json), 404 si la sortie est inconnue.

FORMAT JSON PARTAGÉ (contrat de données)
{
  "sortie_id": "SRT-001",
  "gelee": false,
  "pourcentage_global": 62.5,
  "pourcentage_obligatoires": 70.0,
  "depart_autorise": false,
  "obligatoires_manquants": [
    {"id": "CHK-004", "nom": "...", "categorie": "eau"}
  ],
  "elements": [
    {"id": "CHK-001", "nom": "...", "categorie": "sante_secours", "obligatoire": true,
     "verifie": true, "note": null, "date_verification": "2026-12-10T07:30:00"}
  ],
  "simulation": true
}
Ce format doit être produit par une seule méthode toArray(), centralisée, pour être facile à modifier si les pôles 1 et 3 demandent un changement. Si un contrôle obligatoire manque au moment du départ, un événement "controle_obligatoire_manquant" doit pouvoir être transmis à la personne 3, avec {horodatage, sortie_id, elements_manquants, gravite}.

CONTRAINTES
- Code simple, lisible, commenté en français, classes et fonctions courtes.
- Réutiliser les classes des parties 1 et 2 sans les casser ; indiquer précisément les fichiers modifiés.
- Gérer les erreurs (id inconnu, checklist gelée, élément inexistant, valeur invalide).
- Fonctionne avec : php -S localhost:8000 -t pole2/public

LIVRABLE
Le code complet des fichiers nouveaux ou modifiés (en indiquant clairement lesquels), la liste des pages et routes, un exemple de réponse JSON de api_checklist.php, et un court scénario de test : cocher tous les obligatoires sauf un, constater le blocage, tout cocher, démarrer, vérifier que la checklist est gelée.
