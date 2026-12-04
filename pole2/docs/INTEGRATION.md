# Intégration

Le module santé lit les événements non traités, il ne duplique pas les quantités ni les seuils. Une batterie de robot se lit dans la ressource liée. Le champ `simulation` vaut vrai sur les données de démonstration. Un champ `null` signifie que la valeur n'est pas connue : elle ne doit pas être remplacée par une estimation.

```javascript
const reponse = await fetch('/pole2/api_evenements.php?non_traites=1');
const donnees = await reponse.json();
```

```php
$json = file_get_contents('http://localhost:8000/pole2/api_environnement.php');
```

Toutes les réponses portent `version_contrat`. Un ajout de champ est compatible. Un champ renommé, supprimé ou une unité changée demande une version majeure.
