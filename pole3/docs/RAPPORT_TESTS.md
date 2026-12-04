# Rapport de tests

`php bin/tests_pole2.php` : 30 réussites, 0 échec.

`php bin/tests_pole3.php` : 21 réussites, 0 échec. Couvre le rejet d'un événement incomplet, le dédoublonnage, le cycle jusqu'à la clôture, le refus de réouverture, une mesure ancienne sans alerte de seuil, une mesure indisponible, le serpent en gravité Critique, l'eau basse puis critique sur une seule alerte, la file pendant une coupure et l'accusé avant l'état synchronisé.

`php bin/essai_scenarios.php` a aussi validé l'absence de réponse, la santé, la panne robot et la perte de connexion. Ce script d'essai a ensuite été retiré. Les six scénarios restent lançables depuis l'interface.

`php bin/verifier_contrat.php` affiche OK sur la référence figée.
