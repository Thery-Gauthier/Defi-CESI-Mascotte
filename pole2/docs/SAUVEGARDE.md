# Sauvegarde

Les données sont des fichiers JSON sur le serveur, dans `pole2/data` et `pole3/data`. Le navigateur ne les conserve pas : les autres modules et un redémarrage doivent retrouver le même état.

Chaque écriture passe par un verrou, un fichier temporaire, puis un remplacement. Un JSON illisible est copié en `.bak` et n'est pas utilisé. Il n'y a pas de base de données ni de traitement prévu pour de gros volumes.

`schema_version` vaut 1. L'export produit un ZIP avec un manifeste, ou un JSON agrégé si l'extension ZIP manque. L'import et la restauration créent d'abord une sauvegarde. La rétention par défaut est de 10 fichiers dans `data/sauvegardes/`.

Le mot de passe d'administration de démonstration est dans `config_admin.exemple.json`, copié vers `config_admin.json`, ignoré par Git. Ce n'est pas une protection réelle.
