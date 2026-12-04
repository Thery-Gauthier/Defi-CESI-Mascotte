# Limites de la simulation

Simulé : rythme, température corporelle, activité, hydratation, fatigue, GPS, itinéraire, robots QrX16 et CH2019, détections, météo, liaison avec le centre de contrôle, file hors connexion et accusés.

Le système ne fait pas de diagnostic, n'appelle pas les secours et ne déclenche aucune intervention. Une alerte critique est produite par une règle déterministe. ORION peut l'expliquer, il ne la crée pas et ne l'efface pas.

Écarts avec un système réel : pas de capteur certifié, pas de latence réseau réelle, pas de chiffrement de bout en bout, pas de contrôle d'accès au-delà du mot de passe de démonstration, pas de conservation conforme de données de santé. Les valeurs affichées sont fictives.

Pour un branchement réel, il faudrait remplacer les générateurs par des adaptateurs qui écrivent les mêmes événements, sans changer la fonction centrale d'alertes.
