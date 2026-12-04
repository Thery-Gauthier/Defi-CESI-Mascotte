# API

Toutes les réponses JSON contiennent `version_contrat`. Les erreurs métier répondent 404 ou 400, une erreur inattendue répond 500 avec le message, sans secret.

| Endpoint | Méthode | Rôle |
| --- | --- | --- |
| `api_expedition.php` | GET | Mission en cours, ou `?id=` |
| `api_sortie.php` | GET | Sortie `?id=` |
| `api_checklist.php` | GET | Checklist de la sortie `?sortie_id=` |
| `api_ressources.php` | GET | Ressources `?sortie_id=` |
| `api_evenements.php` | GET, POST | `?non_traites=1` pour la file. POST `id` pour marquer traité |
| `api_equipements.php` | GET | Liste `?sortie_id=` |
| `api_equipement.php` | GET | Un équipement `?id=` |
| `api_robots.php` | GET | Robots `?sortie_id=` |
| `api_robot.php` | GET | Un robot `?id=` |
| `api_environnement.php` | GET | Dernière synthèse |
| `api_environnement_historique.php` | GET | Série du jour |
| `api_orion.php` | POST | Message JSON `{ "message": "..." }`. La clé Gemini reste sur le serveur |

Exemple de champ commun : `"simulation": true`, `"version_contrat": "1.0"`.
